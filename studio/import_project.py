"""Import an extracted Studio sample or own export with its sibling media/ folder."""
from pathlib import Path
import json, os, sys, hashlib
import httpx
from getpass import getpass
from server import Project

def load(path,api):
    if path.stat().st_size>262144:raise ValueError('Oversized project document')
    d=json.loads(path.read_text(encoding='utf8'))
    d.pop('size',None)
    d['channel']=0
    doc=Project.model_validate(d)
    folder=path.parent/'media'
    for s in doc.scenes:
        for attr in ('image','audio'):
            key=getattr(s,attr)
            if not key:continue
            f=folder/key
            if f.is_symlink() or f.stat().st_size>12*1024**2:raise ValueError('Invalid asset')
            b=f.read_bytes()
            if hashlib.sha256(b).hexdigest()!=key.split('.')[0]:raise ValueError('Asset checksum mismatch')
            result=api.post('media',params={'name':s.id+f.suffix},content=b)
            result.raise_for_status()
            setattr(s,attr,result.json())
    saved=api.post('save',json=doc.model_dump())
    saved.raise_for_status()
    return saved.json()['id']

if __name__=='__main__':
    origin=os.environ.get('STUDIO_ORIGIN','http://127.0.0.1:8712')
    with httpx.Client(base_url='http://127.0.0.1:8712/studio/',headers={'Origin':origin},trust_env=False) as api:
        if origin!='http://127.0.0.1:8712':sys.exit('Use this importer with the local-only configuration')
        api.post('login',json={'password':getpass('Studio password: ')}).raise_for_status()
        api.headers['X-CSRF']=api.get('state').json()['csrf']
        try:print('Imported project',load(Path(sys.argv[1]),api))
        finally:api.post('logout')
