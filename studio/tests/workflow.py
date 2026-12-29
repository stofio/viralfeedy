"""Run from studio with python tests/workflow.py. Never accesses a live Studio."""
import os, hashlib, secrets, shutil, socket, subprocess as sp, sys, tempfile
import io, time, math, struct, wave, json, signal
from pathlib import Path
import httpx
from PIL import Image

source=Path(__file__).resolve().parents[1]
voice_path=Path(os.getenv('STUDIO_HOME','/nonexistent'))/'voice'
def test():
    with socket.socket() as s:
        s.bind(('127.0.0.1',0))
        port=s.getsockname()[1]
    origin=f'http://127.0.0.1:{port}'
    with tempfile.TemporaryDirectory() as tmp:
        root=Path(tmp)
        env=dict(os.environ,STUDIO_HOME=tmp,STUDIO_ORIGIN=origin,STUDIO_LIMIT_MIB='850')
        if voice_path.is_dir():shutil.copytree(voice_path,root/'voice')
        auth=secrets.token_hex(15)
        salt=secrets.token_bytes(16)
        (root/'auth').write_bytes(salt+hashlib.scrypt(auth.encode(),salt=salt,n=32768,r=8,p=1,maxmem=64<<20))
        web=sp.Popen([sys.executable,'-m','uvicorn','server:app','--host','127.0.0.1','--port',str(port),'--no-access-log'],env=env,cwd=source)
        worker=sp.Popen([sys.executable,'worker.py'],env=env,cwd=source)
        def client():return httpx.Client(base_url=origin+'/studio/',headers={'Origin':origin},trust_env=False)
        api=client()
        def get(path):
            res=api.get(path)
            res.raise_for_status()
            return res.json()
        def post(path,data=None,raw=None):
            res=api.post(path,json=data,content=raw)
            assert res.status_code==200,(path,res.status_code,res.text[:150])
            return res.json()
        def sign():
            post('login',dict(password=auth))
            api.headers['X-CSRF']=get('state')['csrf']
        def wait(i,expected='completed'):
            for _ in range(500):
                j=next(j for j in get('state')['jobs'] if j['id']==i)
                if j['state'] not in ('queued','processing'):
                    print(i,j['scope'],j['state'],j['hits'],j.get('result'),flush=True)
                    if j['state']!=expected:
                        print((root/'worker.log').read_text()[-850:])
                        raise AssertionError(j['error'])
                    return j
                time.sleep(.18)
            raise TimeoutError()
        try:
            for _ in range(80):
                try:
                    if api.get('').status_code==200:break
                except httpx.ConnectError:time.sleep(.1)
            assert api.get('state').status_code==401
            assert api.post('login',json=dict(password=auth),headers={'Origin':'https://example.org'}).status_code==403
            assert api.post('login',json=dict(password='incorrect')).status_code==401
            sign()
            assert api.post('save',json={'name':'test'},headers={'X-CSRF':'bad'}).status_code==403
            assert api.post('media?name=bad.png',content=b'example').status_code==415
            assert api.get('app.js').status_code==api.get('style.css').status_code==200
            cid=post('channels',{'name':'Storie','ratio':'9:16','style':'B9'})
            assert get('state')['channels'][0]['id']==cid
            buf=io.BytesIO()
            with wave.open(buf,'wb') as f:
                f.setparams((1,2,48000,0,'NONE','NONE'))
                f.writeframes(b''.join(struct.pack('<h',int(3000*math.sin(i*.06))) for i in range(48000)))
            snd=post('media?name=test.wav',raw=buf.getvalue())
            assert snd==post('media?name=copy.wav',raw=buf.getvalue())
            img=io.BytesIO()
            Image.new('RGB',(240,160),'teal').save(img,'PNG')
            pic=post('media?name=shape.png',raw=img.getvalue())
            speech=get('state')['voice']
            data=dict(name='Piccole storie',channel=cid,script='Una prova.\nPassa il tempo.',scenes=[
                dict(id='first',style='B1',label='Prova',text='Una prova.',shot='coffee',audio=snd),
                dict(id='second',style='B9',text='Passa il tempo.',shot='read',audio='' if speech else snd),
                dict(id='third',style='B2',text='Una foto.',shot='doubt',image=pic,audio=snd)])
            assert api.post('save',json=dict(data,scenes=[dict(data['scenes'][0],audio='../file.wav')])).status_code==422
            pid=post('save',data)['id']
            assert get(f'project/{pid}')['data']['script']==data['script']
            assert api.post(f'save?pid={pid}&rev=0',json=data).status_code==409
            render=f'render/{pid}?rev=1&quality=draft'
            a=post(render+'&scope=first')
            wait(a)
            assert api.get(f'out/{a}/video.mp4',headers={'Range':'bytes=0-127'}).status_code==206
            all_job=post(render)
            api.close()
            time.sleep(1)
            api=client()
            assert api.get(f'out/{a}/video.mp4').status_code==401
            sign()
            assert wait(all_job)['hits']==1
            assert 'Passa il tempo.' in api.get(f'out/{all_job}/captions.srt').text
            assert api.get(f'out/{all_job}/captions.vtt').text.startswith('WEBVTT')
            data['scenes'][1].update(note='Orologio',label='Di sera')
            post(f'save?pid={pid}&rev=1',data)
            assert not get(f'project/{pid}?version=1')['data']['scenes'][1]['label']
            assert wait(post(f'render/{pid}?rev=2&quality=draft'))['hits']==2
            path=root/'media'/snd
            path.rename(root/'hold')
            failed=post(f'render/{pid}?rev=2&scope=first')
            wait(failed,'failed')
            (root/'hold').rename(path)
            wait(post(f'jobs/{failed}/retry'))
            for ratio in ('16:9','9:16'):
                single=post('save',dict(data,ratio=ratio,burn=False,scenes=data['scenes'][:1]))['id']
                hd=post(f'render/{single}?rev=1&quality=full')
                result=wait(hd)['result']
                path=root/'exports'/result['key']/'video.mp4'
                size=sp.check_output(['ffprobe','-v','error','-select_streams','v','-show_entries','stream=width,height','-of','csv=p=0',path]).strip()
                assert size==(b'1920,1080' if ratio=='16:9' else b'1080,1920')
                sp.run(['ffmpeg','-v','error','-xerror','-i',path,'-f','null','-'],check=True)
            c=post(f'render/{pid}?rev=2&quality=full')
            post(f'jobs/{c}/cancel');wait(c,'cancelled')
            if len(sys.argv)>1:
                sys.path.insert(0,str(source))
                os.environ['STUDIO_HOME']=tmp
                from import_project import load
                example=load(Path(sys.argv[1]),api)
                job=post(f'render/{example}?rev=1&quality=hd')
                result=wait(job)['result']
                assert result['frames']==699
                video=api.get(f'out/{job}/video.mp4').content
                reference=Path(sys.argv[1]).parents[1]/'B1-wide.mp4'
                assert api.get(f'out/{job}/captions.srt').content==reference.with_suffix('.srt').read_bytes()
                print('Sample recreation, byte-identical MP4:',video==reference.read_bytes())
            post('logout')
            assert api.get('state').status_code==401
            print('PASS HTTP, offline worker, assets, cache, recovery and full HD. Italian synthesis:',speech)
        finally:
            worker.terminate();web.terminate();worker.wait();web.wait()
if __name__=='__main__':test()
