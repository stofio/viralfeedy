import hashlib,hmac,secrets,json,io,wave,os,re,tempfile,shutil
from typing import Literal
from pathlib import Path
from fastapi import FastAPI, Request, HTTPException, Response, Query
from fastapi.responses import FileResponse,JSONResponse
from pydantic import BaseModel,ConfigDict,Field,model_validator
from PIL import Image
from store import BASE,ROOT,db,initialize,now,enqueue
from voice import available
from render import subtitles

app=FastAPI(docs_url=None,redoc_url=None,openapi_url=None)
initialize()
prefix='/studio'
origin=os.environ.get('STUDIO_ORIGIN','http://127.0.0.1:8712')
secure=origin.startswith('https://')
if not secure and not re.fullmatch(r'http://127\.0\.0\.1:\d+',origin): raise RuntimeError('HTTPS required')
cookie='vs_session'
assets={'':'index.html','app.js':'app.js','style.css':'style.css'}
Style=Literal['B1','B2','B9']

class Model(BaseModel):
    model_config=ConfigDict(extra='forbid',str_strip_whitespace=True)

class Defaults(Model):
    name:str=Field(min_length=1,max_length=90)
    lang:str=Field(default='it',pattern='^[a-z]{2,3}$')
    ratio:Literal['16:9','9:16','1:1']='16:9'
    style:Style='B1'

class Scene(Model):
    id:str=Field(pattern='^[a-zA-Z0-9-]{1,48}$')
    text:str=Field(max_length=180)
    cues:list[tuple[int,int,str]]=Field(default_factory=list,max_length=24)
    note:str=Field(default='',max_length=500)
    label:str=Field(default='',max_length=18)
    style:Style
    shot:Literal['coffee','read','rewind','doubt','fact','reply']
    image:str=Field(default='',pattern=r'^([a-f0-9]{64}\.png)?$')
    audio:str=Field(default='',pattern=r'^([a-f0-9]{64}\.wav)?$')
    @model_validator(mode='after')
    def valid(self):
        if self.id=='all':raise ValueError('Reserved scene id')
        if self.cues:
            if not self.audio or ' '.join(line for _,_,line in self.cues)!=self.text:
                raise ValueError('Timed captions must match the recorded scene')
            prev=0
            for start,end,line in self.cues:
                if not line or not prev<=start<end<=60000:raise ValueError('Check cue order')
                prev=end
        if self.image and self.style=='B9':raise ValueError('Use line or color for uploaded art')
        if any(x in self.text for x in '{}<>\\\x00\r\n'): raise ValueError('Use plain single-line captions')
        return self

class Project(Defaults):
    version:Literal[1]=1
    channel:int=0
    fps:Literal[24,25,30]=24
    burn:bool=True
    script:str=Field(default='',max_length=18000)
    scenes:list[Scene]=Field(default_factory=list,max_length=120)
    @model_validator(mode='after')
    def unique(self):
        if len(set(s.id for s in self.scenes))!=len(self.scenes):raise ValueError('Duplicate scene')
        return self

class Password(BaseModel):
    password:str=Field(max_length=256)

def lookup(c,table,key):
    r=c.execute(f'select * from {table} where id=?',(key,)).fetchone()
    if not r:raise HTTPException(404,'Item unavailable')
    return r

@app.middleware('http')
async def gate(req:Request,next_handler):
    path=req.url.path
    if req.method not in ('GET','HEAD'):
        limit=(12<<20) if path=='/studio/media' else (256<<10)
        length=req.headers.get('content-length','')
        if not length.isdigit() or int(length)>limit or req.headers.get('transfer-encoding'):return Response(status_code=413)
        if req.headers.get('origin')!=origin:return Response(status_code=403)
    if path not in [prefix+'/'+k for k in assets]+[prefix+'/login']:
        token=hashlib.sha256(req.cookies.get(cookie,'').encode()).hexdigest()
        with db() as c:row=c.execute('select * from sessions where token=? and until>?',(token,now())).fetchone()
        if not row:return Response(status_code=401)
        if req.method not in ['GET','HEAD'] and not hmac.compare_digest(row['csrf'],req.headers.get('x-csrf','')):
            return Response(status_code=403)
        req.state.session=row
    r=await next_handler(req)
    r.headers.update({'Cache-Control':'private, no-store','X-Content-Type-Options':'nosniff',
       'Content-Security-Policy':"default-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'",
       'Referrer-Policy':'no-referrer'})
    return r

@app.exception_handler(__import__('fastapi').exceptions.RequestValidationError)
async def invalid(req,exc):
    return JSONResponse({'detail':'Check '+'.'.join(map(str,exc.errors()[0]['loc']))+' — '+exc.errors()[0]['msg']},422)

@app.get('/studio/')
def home():return FileResponse(BASE/'index.html')
@app.get('/studio/app.js')
def script():return FileResponse(BASE/'app.js')
@app.get('/studio/style.css')
def css():return FileResponse(BASE/'style.css')

@app.post('/studio/login')
def login(data:Password,resp:Response):
    with db() as c:
        c.execute('delete from attempts where created<?',(now()-300,))
        if c.execute('select count(*) from attempts').fetchone()[0]>=6: raise HTTPException(429,'Wait five minutes before retrying')
        c.execute('insert into attempts values(?)',(now(),))
    auth=(ROOT/'auth').read_bytes()
    if not hmac.compare_digest(auth[16:],hashlib.scrypt(data.password.encode(),salt=auth[:16],n=32768,r=8,p=1,maxmem=64<<20)):
        raise HTTPException(401,'Invalid password')
    secret=secrets.token_urlsafe(32)
    with db() as c:
        c.execute('delete from attempts')
        c.execute('delete from sessions where until<?',(now(),))
        c.execute('insert into sessions values(?,?,?)',(hashlib.sha256(secret.encode()).hexdigest(),secrets.token_hex(24),now()+28800))
    resp.set_cookie(cookie,secret,max_age=28800,path='/studio/',secure=secure,httponly=True,samesite='strict')
    return True

@app.post('/studio/logout')
def logout(req:Request,resp:Response):
    with db() as c:c.execute('delete from sessions where token=?',(req.state.session['token'],))
    resp.delete_cookie(cookie,path='/studio/')
    return True

def tasks(c):
    rows=c.execute("""select id,project,revision,scope,quality,created,started,finished,state,done,hits,total,result,error
        from jobs order by id desc limit 100""")
    return [dict(dict(r),result=json.loads(r['result'] or 'null')) for r in rows]

@app.get('/studio/state')
def state(req:Request):
    with db() as c:
        projects=[]
        for row in c.execute('select * from projects order by modified desc,id desc'):
            d=json.loads(row['data'])
            projects.append({k:row[k] for k in ['id','revision','modified']}|{k:d[k] for k in ['name','channel','ratio','lang','style']}|{'count':len(d['scenes'])})
        return dict(csrf=req.state.session['csrf'],voice=available(ROOT),projects=projects,jobs=tasks(c),free=shutil.disk_usage(ROOT).free,
            channels=[dict(json.loads(r['data']),id=r['id']) for r in c.execute('select * from channels')],
            media=[dict(r) for r in c.execute('select * from media order by created desc')])

@app.post('/studio/channels')
def channel(item:Defaults):
    with db() as c:return c.execute('insert into channels(data) values(?)',(item.model_dump_json(),)).lastrowid

@app.post('/studio/save')
def save(item:Project,pid:int=0,rev:int=0):
    data=item.model_dump_json()
    with db() as c:
        if item.channel:lookup(c,'channels',item.channel)
        for s in item.scenes:
            for key in [s.audio,s.image]:
                if key:
                    media=lookup(c,'media',key)
                    if key==s.audio and s.cues and s.cues[-1][1]>round(1000*media['seconds']):
                        raise HTTPException(422,'Cues extend beyond recording')
        if pid:
            if not c.execute('update projects set data=?,revision=revision+1,modified=? where id=? and revision=?',(data,now(),pid,rev)).rowcount:
                raise HTTPException(409,'A newer draft exists. Reload or save a copy.')
        else:
            pid=c.execute('insert into projects(data,revision,modified) values(?,1,?)',(data,now())).lastrowid
            rev=0
        c.execute('insert into versions values(?,?,?,?)',(pid,rev+1,data,now()))
        return dict(id=pid,revision=rev+1)

@app.get('/studio/project/{pid}')
def project(pid:int,version:int=0):
    with db() as c:
        row=lookup(c,'projects',pid)
        old=c.execute('select data from versions where project=? and revision=?',(pid,version)).fetchone()
        if version and not old:raise HTTPException(404)
        return dict(id=pid,revision=row['revision'],data=json.loads((old or row)['data']))

@app.post('/studio/media')
async def upload(req:Request,name:str=Query(min_length=1,max_length=120)):
    raw=await req.body()
    if not raw or shutil.disk_usage(ROOT).free<2*1024**3:raise HTTPException(400,'Empty file or low disk space')
    seconds=0
    try:
        if raw.startswith(b'RIFF'):
            with wave.open(io.BytesIO(raw)) as f:
                if (f.getnchannels(),f.getframerate(),f.getsampwidth())!=(1,48000,2):raise ValueError()
                seconds=f.getnframes()/48000
                if not .5<=seconds<=60:raise ValueError()
                pcm=f.readframes(f.getnframes())
                if len(pcm)!=2*f.getnframes():raise ValueError()
            buf=io.BytesIO()
            with wave.open(buf,'wb') as f:
                f.setparams((1,2,48000,0,'NONE','NONE'));f.writeframes(pcm)
            ext='.wav'
        else:
            with Image.open(io.BytesIO(raw),formats=['PNG','JPEG']) as im:
                if im.width*im.height>5000000 or max(im.size)>4096:raise ValueError()
                buf=io.BytesIO()
                safe=im.convert('RGBA')
                safe.info.clear()
                safe.save(buf,format='PNG')
            ext='.png'
        raw=buf.getvalue()
    except Exception:raise HTTPException(415,'Choose PNG/JPEG under 5 MP or 0.5–60 s PCM WAV (mono, 48 kHz, 16 bit)')
    key=hashlib.sha256(raw).hexdigest()+ext
    with tempfile.NamedTemporaryFile(dir=ROOT,delete=False) as f:f.write(raw)
    Path(f.name).replace(ROOT/'media'/key)
    with db() as c:c.execute('insert or ignore into media values(?,?,?,?,?)',(key,name,len(raw),seconds,now()))
    return key

@app.get('/studio/media/{key}')
def getmedia(key:str):
    with db() as c:lookup(c,'media',key)
    return FileResponse(ROOT/'media'/key)

@app.post('/studio/render/{pid}')
def queue(pid:int,rev:int,scope:str='all',quality:Literal['draft','hd','full']='hd'):
    with db() as c:
        c.execute('begin immediate')
        row=lookup(c,'projects',pid)
        if row['revision']!=rev:raise HTTPException(409,'Reload the newer project first')
        d=json.loads(row['data'])
        if scope!='all':d['scenes']=[s for s in d['scenes'] if s['id']==scope]
        if not d['scenes'] or any(not s['text'] for s in d['scenes']):raise HTTPException(400,'Add a narration line to each scene')
        if any(not s['audio'] for s in d['scenes']) and (d['lang']!='it' or not available(ROOT)):
            raise HTTPException(400,'Attach narration for every scene or install the Italian draft voice')
        h={'draft':360,'hd':720,'full':1080}[quality]
        d['size']={'16:9':[h*16//9,h],'9:16':[h,h*16//9],'1:1':[h,h]}[d['ratio']]
        job=enqueue(c,pid,rev,scope,quality,d)
        if not job:raise HTTPException(429,'Queue full')
        return job

@app.post('/studio/jobs/{jid}/{action}')
def action(jid:int,action:Literal['cancel','retry']):
    with db() as c:
        c.execute('begin immediate')
        r=lookup(c,'jobs',jid)
        if action=='cancel' and r['state'] in ('processing','queued'):
            c.execute("update jobs set state='cancelled',finished=? where id=?",(now(),jid));return jid
        if action=='retry' and r['state'] in ('failed','cancelled'):
            job=enqueue(c,r['project'],r['revision'],r['scope'],r['quality'],json.loads(r['payload']))
            if job:return job
        raise HTTPException(409,'Job state changed or queue full')

@app.get('/studio/out/{jid}/{file}')
def output(jid:int,file:Literal['video.mp4','poster.jpg','captions.srt','captions.vtt','project.json']):
    with db() as c:r=lookup(c,'jobs',jid)
    if r['state']!='completed':raise HTTPException(404)
    return FileResponse(ROOT/'exports'/json.loads(r['result'])['key']/file)
