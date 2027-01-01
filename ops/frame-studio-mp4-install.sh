#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
APP=/opt/gamblster-studio
SERVICE=gamblster-studio.service
DATA=/var/lib/gamblster-studio
[[ "$(id -u)" == 0 && -f "$APP/server.py" && -f "$APP/index.html" && -f "$APP/video_import.py" ]] || { echo "Expected installed Frame Studio missing. No changes."; exit 1; }
systemctl is-active --quiet "$SERVICE"
command -v ffmpeg >/dev/null; command -v ffprobe >/dev/null
if grep -q 'from video_export import Exporter' "$APP/server.py" && grep -q 'id="downloadMp4"' "$APP/index.html" && [[ -f "$APP/video_export.py" ]]; then
 echo "MP4 EXPORT ALREADY INSTALLED"; exit 0
fi
[[ ! -e "$APP/video_export.py" ]] || { echo "Existing export file; no changes.";exit 1; }
python3 - "$DATA" <<'PY_BUSY'
import sys,json,pathlib
p=pathlib.Path(sys.argv[1])/'video-imports'
for f in p.glob('*/status.json'):
 try:j=json.loads(f.read_text())
 except (ValueError,OSError):continue
 if j.get('status') in ('uploading','analyzing','extracting','transcribing','saving'):raise SystemExit('An import is active. Wait for it to finish before installing.')
PY_BUSY
nginx -t
curl -fsS --max-time 5 http://127.0.0.1:8713/api/health >/dev/null
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
cp -a "$APP/server.py" "$APP/index.html" "$TMP/"
cat > "$TMP/video_export.py" <<'PY_EXPORT'
"""Local, authenticated, bounded MP4 exports for Frame Studio."""
import json, math, os, re, shutil, subprocess, threading, time, uuid
from pathlib import Path

FPS=25
ASPECTS={'16:9':(1920,1080),'9:16':(1080,1920),'1:1':(1080,1080)}
ID_RE=re.compile(r'^[a-f0-9]{32}$')
IMAGE_RE=re.compile(r'^[a-f0-9]{32}\.(png|jpg)$')
AUDIO_RE=re.compile(r'^[a-f0-9]{32}\.(mp3|wav|m4a|ogg)$')
MAX_SECONDS=7200
TTL=86400
MAX_EXPORTS=6
MOTIONS={'none','zoom-in','zoom-out','pan-left','pan-right','shake'}

def ff(cmd,cwd,timeout=1200):
    if shutil.which('nice'):cmd=['nice','-n','10']+cmd
    p=subprocess.run(cmd,cwd=cwd,stdout=subprocess.PIPE,stderr=subprocess.PIPE,timeout=timeout,check=False)
    if p.returncode:
        # Do not return arbitrary filesystem paths, credentials, or media details to the UI.
        raise RuntimeError('FFmpeg could not render the selected media. Check the image/audio files and server resources.')
    return p.stdout

def inspect_image(p):
    q=json.loads(ff(['ffprobe','-v','error','-protocol_whitelist','file,pipe','-select_streams','v:0',
        '-show_entries','stream=width,height','-of','json',str(p)],p.parent,30))
    if not q.get('streams'):raise ValueError('A scene image cannot be decoded.')
    w,h=(int(q['streams'][0].get(x,0)) for x in ('width','height'))
    if not 0<w<=4096 or not 0<h<=4096 or w*h>3840*2160:
        raise ValueError('A scene image is larger than the supported 4K limit.')

def frame_plan(scenes):
    total=0.0;prev=0;out=[]
    for s in scenes:
        d=s.get('duration')
        if type(d) not in (int,float) or not math.isfinite(d) or not .2<=d<=600:raise ValueError('Invalid scene duration.')
        total+=d;end=round(total*FPS)
        if end<=prev:raise ValueError('A scene is too short.')
        out.append((s,end-prev));prev=end
    if not .2<=total<=MAX_SECONDS:raise ValueError('Video duration must be between 0.2 seconds and two hours.')
    return out,prev

def motion_filter(w,h,n,motion):
    # Match the browser's contained image and center-origin camera motion.
    # Convert before zoompan to limit peak memory on the small VPS.
    f=f'on/{max(1,n-1)}'
    z='1';x='iw/2-iw/zoom/2';y='ih/2-ih/zoom/2'
    if motion=='zoom-in':z=f'1+0.13*({f})'
    elif motion=='zoom-out':z=f'1.13-0.13*({f})'
    elif motion=='pan-left':
        z='1.12';x=f'(iw-iw/zoom)*(0.12+0.76*({f}))'
    elif motion=='pan-right':
        z='1.12';x=f'(iw-iw/zoom)*(0.88-0.76*({f}))'
    elif motion=='shake':
        z='1.015';x=f'iw/2-iw/zoom/2-2*sin(({f})*45)*(1-({f}))'
        y=f'ih/2-ih/zoom/2-2*cos(({f})*53)*(1-({f}))'
    return (f'scale={w}:{h}:force_original_aspect_ratio=decrease:force_divisible_by=2,'
            f'pad={w}:{h}:(ow-iw)/2:(oh-ih)/2:color=0x08090a,setsar=1,format=yuv420p,'
            f"zoompan=z='{z}':x='{x}':y='{y}':d={n}:s={w}x{h}:fps={FPS},format=yuv420p")

def encode_scene(source,dest,w,h,n,motion):
    ff(['ffmpeg','-hide_banner','-loglevel','error','-nostdin','-threads','1','-filter_threads','1',
        '-protocol_whitelist','file,pipe','-i',str(source),'-map','0:v:0','-vf',motion_filter(w,h,n,motion),
        '-frames:v',str(n),'-an','-sn','-dn','-c:v','libx264','-threads','1','-preset','veryfast',
        '-tune','zerolatency','-crf','19','-pix_fmt','yuv420p','-g','75','-profile:v','high',
        '-y',str(dest)],dest.parent, max(90, int(n/FPS*20)+60))

def audio_duration(p):
    q=json.loads(ff(['ffprobe','-v','error','-protocol_whitelist','file,pipe','-select_streams','a:0',
        '-show_entries','stream=duration:format=duration','-of','json',str(p)],p.parent,30))
    if not q.get('streams'):raise ValueError('The selected voiceover has no audio stream.')
    try:return float(q['streams'][0].get('duration',q.get('format',{}).get('duration')))
    except (TypeError,ValueError):return None

def mux(folder,clips,audio,frames):
    duration=frames/FPS
    listing=folder/'concat.txt'
    listing.write_text(''.join(f"file '{p.name}'\n" for p in clips))
    out=folder/'video.mp4'
    cmd=['ffmpeg','-hide_banner','-loglevel','error','-nostdin','-threads','1','-filter_threads','1',
         '-protocol_whitelist','file,pipe','-f','concat','-safe','1','-i',str(listing)]
    if audio:
        cmd+=['-threads','1','-protocol_whitelist','file,pipe','-i',str(audio),'-map','0:v:0','-map','1:a:0',
              '-c:v','copy','-c:a','aac','-b:a','192k','-threads','1','-af','apad']
    else:cmd+=['-map','0:v:0','-c:v','copy','-an']
    cmd+=['-t',f'{duration:.6f}','-movflags','+faststart','-y',str(out)]
    ff(cmd,folder,max(180,int(duration*4)+60))
    p=json.loads(ff(['ffprobe','-v','error','-show_entries','stream=codec_type,codec_name,width,height,nb_frames,duration:format=duration','-of','json',str(out)],folder,60))
    v=next((s for s in p.get('streams',[]) if s.get('codec_type')=='video'),None)
    if not v or v.get('codec_name')!='h264' or int(v.get('nb_frames',0))!=frames or abs(float(p['format']['duration'])-duration)>.15:
        raise RuntimeError('The MP4 did not pass duration/frame-count validation.')
    if audio and not any(s.get('codec_type')=='audio' and s.get('codec_name')=='aac' for s in p['streams']):
        raise RuntimeError('The MP4 audio track could not be verified.')
    return out,v

class Exporter:
    def __init__(self,data,media,db,lock):
        self.root=Path(data)/'video-exports';self.root.mkdir(parents=True,exist_ok=True)
        self.media=Path(media);self.db=db;self.lock=lock
        for f in self.root.glob('*/status.json'):
            try:
                j=json.loads(f.read_text())
                if j.get('status') in ('queued','rendering','muxing'):
                    j.update(status='failed',message='Server restarted during render. Start a new export.',finished=time.time())
                    self.status(f.parent,j);self.cleanup_work(f.parent,True)
            except (OSError,ValueError,KeyError):pass
        self.prune()
    def status(self,folder,j):
        tmp=folder/'status.tmp';tmp.write_text(json.dumps(j,ensure_ascii=False));os.replace(tmp,folder/'status.json')
    def get(self,ident):
        if not ID_RE.fullmatch(ident):return None
        try:return json.loads((self.root/ident/'status.json').read_text())
        except (OSError,ValueError):return None
    def prune(self):
        done=[]
        for p in self.root.iterdir():
            if not p.is_dir() or not ID_RE.fullmatch(p.name):continue
            j=self.get(p.name)
            if not j or j.get('status') in ('queued','rendering','muxing'):continue
            when=j.get('finished',j.get('created',0))
            if time.time()-when>TTL:shutil.rmtree(p,ignore_errors=True)
            else:done.append((when,p))
        for _,p in sorted(done)[:-MAX_EXPORTS+1]:shutil.rmtree(p,ignore_errors=True)
    def cleanup_work(self,folder,failed=False):
        for f in folder.glob('clip-*.mp4'):f.unlink(missing_ok=True)
        (folder/'concat.txt').unlink(missing_ok=True)
        if failed:(folder/'video.mp4').unlink(missing_ok=True)
    def submit(self,h):
        if not h.same_origin():h.error_json(403,'Cross-origin write rejected');return
        if not self.lock.acquire(blocking=False):
            h.close_connection=True;h.error_json(409,'Another video import or MP4 export is running. Wait until it finishes.');return
        folder=None;started=False
        try:
            if not shutil.which('ffmpeg') or not shutil.which('ffprobe'):raise ValueError('Server FFmpeg is not installed.')
            payload=json.loads(h.rfile.read(h.request_len(4096)))
            if not isinstance(payload,dict):raise ValueError('Invalid export request.')
            pid=payload.get('project_id');rev=payload.get('revision')
            if not isinstance(pid,str) or not 1<=len(pid)<=100 or type(rev)!=int:raise ValueError('Invalid project selection.')
            with self.db() as con:latest,raw=con.execute('SELECT revision,value FROM workspace WHERE id=1').fetchone()
            if latest!=rev:
                h.error_json(409,'The storyboard changed. Save or reload before exporting.');return
            state=json.loads(raw) if raw else {}
            project=next((p for p in state.get('projects',[]) if p.get('id')==pid),None)
            if not project:raise ValueError('Project not found.')
            scenes=[s for p in project['phases'] for s in p['scenes']]
            if not 1<=len(scenes)<=2000:raise ValueError('Add at least one scene before exporting.')
            missing=[i for i,s in enumerate(scenes,1) if not s.get('image')]
            if missing:raise ValueError(f'{len(missing)} scenes are missing images. First missing scene: {missing[0]}.')
            for s in scenes:
                if not IMAGE_RE.fullmatch(s['image']) or not (self.media/s['image']).is_file() or s['motion'] not in MOTIONS:raise ValueError('Invalid scene image or motion.')
            audio=None
            if project.get('audio'):
                aid=project['audio']['id']
                if not AUDIO_RE.fullmatch(aid) or not (self.media/aid).is_file():raise ValueError('The linked voiceover is missing.')
                audio=self.media/aid
            plan,frames=frame_plan(scenes)
            w,hgt=ASPECTS[project['aspect']]
            self.prune()
            # Reserve room for intermediate clips, final video and host safety.
            if shutil.disk_usage(self.root).free<max(512*1024*1024,int(frames/FPS*1_000_000)):raise ValueError('Insufficient free disk space.')
            ident=uuid.uuid4().hex;folder=self.root/ident;folder.mkdir(mode=0o700)
            filename=re.sub(r'[^\w .-]+','_',project['name'],flags=re.ASCII).strip(' .-')[:90] or 'Frame-Studio'
            j={'id':ident,'status':'queued','project_id':pid,'name':project['name'],'filename':filename+'.mp4','created':time.time(),'total':len(scenes),'done':0,'percent':0,'duration':frames/FPS,'width':w,'height':hgt,'audio':bool(audio),'message':'Preparing MP4…'}
            self.status(folder,j)
            threading.Thread(target=self.worker,args=(folder,j,plan,frames,w,hgt,audio),daemon=True).start()
            started=True;h.json(202,{'id':ident})
        except (ValueError,TypeError,KeyError,OSError) as e:
            h.close_connection=True
            if folder and not started:shutil.rmtree(folder,ignore_errors=True)
            h.error_json(400,str(e))
        finally:
            if not started:self.lock.release()
    def worker(self,folder,j,plan,frames,w,h,audio):
        failed=True
        try:
            checked=set();clips=[]
            ad=audio_duration(audio) if audio else None
            warning=None
            if ad is not None and abs(ad-frames/FPS)>.3:
                warning='Voiceover is longer than the storyboard and will be trimmed.' if ad>frames/FPS else 'Voiceover is shorter than the storyboard; the remaining video will be silent.'
            j.update(status='rendering',message='Rendering scenes…',warning=warning);self.status(folder,j)
            for i,(s,n) in enumerate(plan,1):
                if shutil.disk_usage(self.root).free<256*1024*1024:raise RuntimeError('Not enough free disk space to finish this export.')
                source=self.media/s['image']
                if s['image'] not in checked:inspect_image(source);checked.add(s['image'])
                clip=folder/f'clip-{i:04d}.mp4'
                encode_scene(source,clip,w,h,n,s['motion']);clips.append(clip)
                j.update(done=i,percent=round(i/len(plan)*95),message=f'Rendering scene {i} of {len(plan)}');self.status(folder,j)
            j.update(status='muxing',percent=96,message='Joining video and voiceover…');self.status(folder,j)
            out,v=mux(folder,clips,audio,frames)
            if (v['width'],v['height'])!=(w,h):raise RuntimeError('Unexpected MP4 resolution.')
            j.update(status='complete',percent=100,message='MP4 ready to download.',size=out.stat().st_size,finished=time.time());self.status(folder,j);failed=False
        except Exception as e:
            j.update(status='failed',message=str(e)[:350],finished=time.time());self.status(folder,j)
        finally:self.cleanup_work(folder,failed);self.lock.release()
PY_EXPORT
cat > "$TMP/patch_files.py" <<'PY_PATCH'
from pathlib import Path
import sys
root=Path(sys.argv[1])
server=root/'server.py';ui=root/'index.html'
s=server.read_text()
def replace_one(text,needle,replacement):
    if text.count(needle)!=1:raise ValueError('Unexpected installation layout; no files written: '+needle[:65])
    return text.replace(needle,replacement,1)
if 'from video_export import Exporter' in s or 'id="downloadMp4"' in ui.read_text():
    raise ValueError('MP4 export is already installed or partially present.')
s=replace_one(s,'from video_import import Importer','from video_import import Importer\nfrom video_export import Exporter')
s=replace_one(s,'        elif path=="/api/health":','''        elif path.startswith("/api/video-export/"):
            parts=path.split("/")
            if len(parts) not in (4,5) or (len(parts)==5 and parts[4]!="mp4"):
                self.error_json(404,"Not found");return
            ident=parts[3];job=exporter.get(ident)
            if not job:self.error_json(404,"Export not found");return
            if len(parts)==4:self.json(200,job);return
            f=exporter.root/ident/"video.mp4"
            if job["status"]!="complete" or not f.is_file():self.error_json(404,"MP4 is not ready");return
            self.send_response(200);self.send_header("Content-Type","video/mp4")
            self.send_header("Content-Length",str(f.stat().st_size))
            self.send_header("Content-Disposition",'attachment; filename="'+job["filename"].replace('"','')+'"')
            self.send_header("Cache-Control","private, no-store");self.send_header("X-Content-Type-Options","nosniff");self.end_headers()
            if self.command!="HEAD":
                try:
                    import shutil
                    with f.open("rb") as inp:shutil.copyfileobj(inp,self.wfile,1024*1024)
                except (BrokenPipeError,ConnectionResetError):pass
        elif path=="/api/health":''')
s=replace_one(s,'        if self.path_only()=="/api/video-import":importer.submit(self);return','        if self.path_only()=="/api/video-import":importer.submit(self);return\n        if self.path_only()=="/api/video-export":exporter.submit(self);return')
s=replace_one(s,'init();importer=Importer(DATA,MEDIA,db,validate_state);server=ThreadingHTTPServer','init();importer=Importer(DATA,MEDIA,db,validate_state);exporter=Exporter(DATA,MEDIA,db,importer.lock);server=ThreadingHTTPServer')
t=ui.read_text()
t=replace_one(t,'<button id="export" title="Export project">Export ▾</button>','<button id="downloadMp4" class="primary" title="Render and download the selected project as an MP4">Download MP4</button><button id="export" title="Export project">Export ▾</button>')
t=replace_one(t,'</style>','''
#mp4Panel{position:fixed;z-index:50;right:18px;top:66px;width:min(390px,calc(100vw - 36px));padding:15px;border:1px solid var(--line);background:var(--raised);border-radius:10px;box-shadow:0 8px 28px #0009;display:flex;flex-direction:column;gap:10px}
#mp4Panel[hidden]{display:none}
#mp4Panel progress{width:100%;height:10px;accent-color:var(--accent)}
#mp4Panel .mp4row{display:flex;align-items:center;justify-content:space-between;gap:8px}
#mp4Panel .mp4name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--muted)}
#mp4Panel #mp4Msg{line-height:1.4;overflow-wrap:anywhere}
#mp4Panel a.primary{background:var(--accent);color:#17220d;padding:8px 12px;border-radius:6px;text-decoration:none;font-weight:700;text-align:center}
#mp4Panel a[hidden],#mp4Panel button[hidden]{display:none}
</style>''')
t=replace_one(t,'<main class="workspace">','''<aside id="mp4Panel" hidden aria-label="MP4 export">
  <div class="mp4row"><strong>MP4 export · Full HD</strong><button id="mp4Hide" class="ghost" title="Hide progress">×</button></div>
  <div id="mp4Name" class="mp4name mini"></div><progress id="mp4Progress" value="0" max="100"></progress><div id="mp4Msg" role="status" aria-live="polite" class="mini"></div>
  <a id="mp4Download" class="primary" hidden download>Download video</a>
  <button id="mp4New" hidden>Render selected project again</button>
</aside>
<main class="workspace">''')
needle="$('export').onclick=()=>menu($('export'),[['Export storyboard CSV',exportCSV],['Export project JSON',exportJSON],['Export narration TXT',exportNarration],['Import project JSON',()=>$('importInput').click()]]);"
js=r"""
let exportJobId=null,exportPollTimer=null,exportStarting=false,exportRunning=false,exportLastProject=null,exportLastStatus=null;
try{let saved=localStorage.getItem('frame-studio-mp4-export');if(/^[a-f0-9]{32}$/.test(saved||''))exportJobId=saved}catch{}
function mp4Message(text,percent=0,name=''){
 $('mp4Panel').hidden=false;$('mp4Msg').textContent=text;$('mp4Name').textContent=name;$('mp4Progress').value=percent;
 $('mp4Download').hidden=true;$('mp4New').hidden=true;
}
function rememberMP4(id){exportJobId=id;try{if(id)localStorage.setItem('frame-studio-mp4-export',id);else localStorage.removeItem('frame-studio-mp4-export')}catch{}}
async function pollMP4(id,open=true){
 clearTimeout(exportPollTimer);
 try{
  const j=await api('video-export/'+id);
  if(exportJobId!==id)return;
  exportLastProject=j.project_id;exportLastStatus=j.status;
  $('mp4Name').textContent=j.name||'';
  $('mp4Progress').value=j.percent||0;
  $('mp4Msg').textContent=(j.message||'Rendering…')+(j.warning?' '+j.warning:'');
  if(open)$('mp4Panel').hidden=false;
  exportRunning=['queued','rendering','muxing'].includes(j.status);
  $('mp4Download').hidden=j.status!=='complete';$('mp4New').hidden=exportRunning;
  if(j.status==='complete'){$('mp4Download').href='./api/video-export/'+id+'/mp4';$('mp4Download').textContent='Download video ('+(j.size/1024/1024).toFixed(1)+' MB)';$('downloadMp4').textContent='MP4 ready ↓'}
  else $('downloadMp4').textContent=exportRunning?'Rendering MP4 '+(j.percent||0)+'%':'Download MP4';
  if(exportRunning)exportPollTimer=setTimeout(()=>pollMP4(id,false),1500);
 }catch(e){
  if(exportJobId!==id)return;
  exportRunning=false;$('downloadMp4').textContent='Download MP4';
  $('mp4Msg').textContent='Could not read export status: '+e.message;$('mp4New').hidden=false;
  if(open)$('mp4Panel').hidden=false;
 }
}
async function startMP4(){
 if(isLocal){toast('Open the hosted Frame Studio to export MP4.','error');return}
 if(exportStarting||exportRunning)return;
 if(uploadBusy||saveBusy){toast('Wait for images and changes to finish saving.','error');return}
 if(dirty){clearTimeout(saveTimer);await save();if(dirty||saveBusy){toast('Save your project before exporting.','error');return}}
 if(!state||!P())return;
 let scenes=flat(),missing=scenes.filter(x=>!x.s.image).length;
 if(!scenes.length||missing){toast(missing?missing+' scenes need images before exporting.':'Add a scene before exporting.','error');return}
 const pid=P().id,version=revision,name=P().name;exportStarting=true;exportRunning=true;mp4Message('Preparing video render…',0,name);$('downloadMp4').textContent='Preparing MP4…';
 try{let r=await api('video-export',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({project_id:pid,revision:version})});rememberMP4(r.id);await pollMP4(r.id,true)}
 catch(e){exportRunning=false;$('downloadMp4').textContent='Download MP4';mp4Message(e.message,0,name);$('mp4New').hidden=false}
 finally{exportStarting=false}
}
$('downloadMp4').onclick=()=>{if(exportJobId&&(exportRunning||exportStarting||!exportLastProject||exportLastProject===P()?.id)&&exportLastStatus!=='failed')pollMP4(exportJobId,true);else{rememberMP4(null);startMP4()}};
$('mp4New').onclick=()=>{if(exportRunning||exportStarting)return;rememberMP4(null);startMP4()};
$('mp4Hide').onclick=()=>$('mp4Panel').hidden=true;
if(exportJobId&&!isLocal)pollMP4(exportJobId,false);
"""
t=replace_one(t,needle,needle+"\n"+js)
# Don't disable long-running export progress while other uploads; start handler checks uploadBusy.
compile(s,str(server),'exec')
server.write_text(s);ui.write_text(t)
print('Patched Frame Studio backend and UI.')
PY_PATCH
python3 "$TMP/patch_files.py" "$TMP"
python3 -m py_compile "$TMP/server.py" "$TMP/video_export.py"
BACKUP="$(mktemp -d /root/frame-studio-mp4-backup.XXXXXX)"
cp -a "$APP/server.py" "$APP/index.html" "$BACKUP/"
curl -fsS --max-time 10 http://127.0.0.1:8713/api/state -o "$TMP/state-before.json"
rollback(){
  trap - ERR
  echo "Validation failed; restoring original Frame Studio files."
  cp -a "$BACKUP/server.py" "$BACKUP/index.html" "$APP/"
  rm -f "$APP/video_export.py"
  systemctl restart "$SERVICE" || true
}
trap rollback ERR
for f in server.py index.html video_export.py; do install -m 0644 "$TMP/$f" "$APP/$f";done
systemctl restart "$SERVICE"
ready=0
for i in $(seq 1 20); do
 if curl -fsS --max-time 3 http://127.0.0.1:8713/api/health -o "$TMP/health.json" &&
    curl -fsS --max-time 3 http://127.0.0.1:8713/ -o "$TMP/page.html" &&
    curl -fsS --max-time 3 http://127.0.0.1:8713/api/video-import/config -o "$TMP/import-config.json" &&
    grep -Fq 'id="downloadMp4"' "$TMP/page.html" &&
    [[ "$(curl -sS --max-time 3 -o "$TMP/route.json" -w '%{http_code}' http://127.0.0.1:8713/api/video-export/00000000000000000000000000000000)" == 404 ]] &&
    grep -Fq 'Export not found' "$TMP/route.json"; then ready=1;break;fi
 sleep 1
done
[[ "$ready" == 1 ]]
curl -fsS --max-time 10 http://127.0.0.1:8713/api/state -o "$TMP/state-after.json"
if cmp -s "$TMP/state-before.json" "$TMP/state-after.json"; then echo "Existing project state verified unchanged."; else echo "Workspace state changed concurrently; no database writes by installer.";fi
echo "MP4 EXPORT READY — refresh Frame Studio. Existing importer and login preserved."
echo "Backup: $BACKUP"
trap - ERR
