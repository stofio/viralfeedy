"""Content-addressed scene renderer. Integer frame boundaries, 48 kHz mono PCM."""
import hashlib, json, math, os, shutil, subprocess as sp, sys, tempfile, wave
from pathlib import Path
from voice import synthesize

BASE=Path(__file__).resolve().parent
FF=['ffmpeg','-nostdin','-v','error','-xerror','-y','-filter_threads','1','-threads','1']
REV='studio.3'
RATE=48000

def digest(obj):
    return hashlib.sha256(json.dumps(obj,sort_keys=True,ensure_ascii=False).encode()).hexdigest()

def timestamp(ms,sep=','):
    sec,part=divmod(round(ms),1000)
    return f'{sec//3600:02d}:{sec//60%60:02d}:{sec%60:02d}{sep}{part:03d}'

def subtitles(cues,vtt=False):
    out='WEBVTT\n\n' if vtt else ''
    for i,(a,b,line) in enumerate(cues,1):
        sep='.' if vtt else ','
        out+=f'{i}\n{timestamp(a,sep)} --> {timestamp(b,sep)}\n{line}\n\n'
    return out

def command(args,folder,stdin=None):
    sp.run(args,input=stdin,check=True,cwd=folder,timeout=600,stdout=sp.DEVNULL)

def protect(folder):
    if shutil.disk_usage(folder).free<2*1024**3:
        raise ValueError('Less than 2 GiB of free workspace space')

def encode(job,out,folder,burn):
    board=job['style']=='B9'
    draw=[sys.executable,str(BASE/'board.py')] if board else ['node',str(BASE/'illustrate.mjs')]
    w,h,fps,n=[job[k] for k in ('width','height','fps','frames')]
    args=FF+['-f','rawvideo','-pix_fmt','rgb24' if board else 'rgba','-s',f'{w}x{h}','-framerate',str(fps),'-i','-']
    if burn:
        size=12 if h>w else 18
        margin=62 if h>w else 16
        fmt=f'FontName=DejaVu Sans,FontSize={size},PrimaryColour=&H00262323,OutlineColour=&H00FFFFFF,Outline=1,Shadow=0,Bold=1,MarginV={margin},MarginL=14,MarginR=14'
        args+=['-vf',f"subtitles=cue.srt:force_style='{fmt}'"]
    args+=['-an','-c:v','libx264','-preset','veryfast','-crf','17','-threads','1','-pix_fmt','yuv420p',str(out)]
    with sp.Popen(draw,cwd=folder,stdin=sp.PIPE,stdout=sp.PIPE) as proc:
        try:
            proc.stdin.write(json.dumps(job).encode())
            proc.stdin.close()
            sp.run(args,cwd=folder,stdin=proc.stdout,timeout=480,check=True)
            if proc.wait(timeout=8): raise RuntimeError('Drawing failed')
        finally:
            if proc.poll() is None: proc.kill()
    count=sp.check_output(['ffprobe','-v','error','-show_entries','stream=nb_frames','-of','csv=p=0',out],timeout=15)
    if int(count)!=n: raise ValueError('Incomplete scene encode')

def render(project,root,progress=lambda *_:None):
    root=Path(root).resolve()
    cache=root/'cache'
    cache.mkdir(parents=True,exist_ok=True)
    fps=project['fps']
    width,height=project['size']
    parts=[]; cues=[]; frames=0; hits=0
    with tempfile.TemporaryDirectory(dir=root) as tmp:
        tmp=Path(tmp)
        with (tmp/'mix.raw').open('wb') as mix:
            for index,s in enumerate(project['scenes']):
                protect(root)
                if not s.get('audio'):
                    if project.get('lang')!='it':
                        raise ValueError('Attach a WAV for non-Italian scenes')
                    s['audio']=synthesize(s['text'],root)
                a=root/'media'/s['audio']
                with wave.open(str(a)) as src:
                    if (src.getframerate(),src.getsampwidth(),src.getnchannels())!=(RATE,2,1):
                        raise ValueError('Expected mono PCM at 48 kHz')
                    samples=src.getnframes()
                    if not RATE*.5<=samples<=RATE*60: raise ValueError('Use 0.5 to 60 seconds per scene')
                    n=math.ceil(samples*fps/RATE)
                    mix.write(src.readframes(samples))
                    mix.write(bytes(2*(n*(RATE//fps)-samples)))
                local=s.get('cues') or [[0,round(samples*1000/RATE),s['text']]]
                for start,end,line in local:
                    offset=round(frames*1000/fps)
                    cues.append((offset+start,offset+end,line))
                job=dict(width=width,height=height,fps=fps,frames=n,style=s['style'],shot=s['shot'],label=s['label'],image=s.get('image',''))
                key=digest([REV,job,local if project['burn'] else None])
                part=cache/(key+'.mp4')
                if part.exists(): hits+=1
                else:
                    if job['image']:
                        if job['style']=='B9': raise ValueError('Whiteboard uses drawn paths only')
                        job['image']=str(root/'media'/job['image'])
                    (tmp/'cue.srt').write_text(subtitles(local))
                    encode(job,tmp/'v.mp4',tmp,project['burn'])
                    (tmp/'v.mp4').replace(part)
                parts.append(part.name); frames+=n
                progress(index+1,len(project['scenes']),hits)
        # All paths in this concat manifest are generated hashes.
        (tmp/'list').write_text(''.join('file ../cache/'+x+'\n' for x in parts))
        dest=root/'exports'/digest([REV,project])
        if not dest.exists():
            protect(root)
            out=tmp/'out'
            out.mkdir()
            command(FF+['-f','concat','-safe','0','-i','list','-f','s16le','-ar','48000','-ac','1','-i','mix.raw',
                '-map','0:v','-map','1:a','-c:v','copy','-c:a','aac','-b:a','128k','-movflags','+faststart','out/video.mp4'],tmp)
            for ext in ('srt','vtt'):
                (out/('captions.'+ext)).write_text(subtitles(cues,ext=='vtt'))
            (out/'project.json').write_text(json.dumps(project,ensure_ascii=False,indent=2))
            command(FF+['-i','out/video.mp4','-ss',str(min(2,frames/fps*.6)),'-frames:v','1','-vf','scale=480:-2','out/poster.jpg'],tmp)
            dest.parent.mkdir(exist_ok=True)
            out.rename(dest)
        return dict(key=dest.name,frames=frames,hits=hits,seconds=frames/fps,bytes=(dest/'video.mp4').stat().st_size,parts=parts)

if __name__=='__main__':
    def report(*values):
        print(json.dumps(list(values)),flush=True)
    print(json.dumps(render(json.load(sys.stdin),sys.argv[1],report)))
