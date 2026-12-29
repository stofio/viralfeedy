"""Optional local Italian draft voice, with explicit installation and pinned bytes."""
import hashlib, os, subprocess, sys, urllib.request, tempfile
from pathlib import Path

SOURCE='https://raw.githubusercontent.com/mikolalysenko/mespeak/5edce8f28455a74af54273fe60358c5098ed8f89/'
FILES={
 'ESpeak.js':('src/ESpeak.js','f1922dbddfcbb6e7699c1e872f9416b53f3fe5e1fca32f6f5eb7301d8a375657'),
 'index.js':('src/index.js','54b90aa81f417545f1ad3113b1989515fe08f93e2f998598fb49527ee73619eb'),
 'config.json':('src/mespeak_config.json','73f2cac192b5356d7fd8ec24b3aec52a4a33dc98fc746002785241899977d076'),
 'it.json':('voices/it.json','45c1b1d01775e109372e5f4d377cd7552f2e238421894b6c7bd568a422c377cb')}
SCRIPT=Path(__file__).with_suffix('.cjs').resolve()

def available(root):
    return all((root/'voice'/f).is_file() for f in FILES)

def synthesize(text,root):
    local=root/'voice'
    if not available(root): raise ValueError('Install Italian draft voice or attach a WAV')
    key=hashlib.sha256(('it-v1:'+text).encode()).hexdigest()
    target=root/'speech'/key
    target.parent.mkdir(exist_ok=True)
    if target.exists() and (root/'media'/target.read_text()).is_file():
        return target.read_text()
    for f,(_,sha) in FILES.items():
        if hashlib.sha256((local/f).read_bytes()).hexdigest()!=sha:
            raise ValueError('Voice engine checksum failed')
    raw=subprocess.check_output(['node','--permission','--allow-fs-read='+str(local),'--allow-fs-read='+str(SCRIPT),
        str(SCRIPT),str(local)],input=text.encode(),timeout=20)
    with tempfile.TemporaryDirectory(dir=root) as tmp:
        out=Path(tmp)/'voice.wav'
        subprocess.run(['ffmpeg','-v','error','-i','pipe:0','-ac','1','-ar','48000','-af','volume=-4dB',out],input=raw,timeout=20,check=True)
        name=hashlib.sha256(out.read_bytes()).hexdigest()+'.wav'
        out.replace(root/'media'/name)
        target.write_text(name)
        return name

if __name__=='__main__':
    directory=Path(os.environ['STUDIO_HOME'])/'voice'
    directory.mkdir(parents=True,exist_ok=True)
    for f,(path,sha) in FILES.items():
        with urllib.request.urlopen(SOURCE+path,timeout=30) as response:
            data=response.read(6000000)
        if hashlib.sha256(data).hexdigest()!=sha: sys.exit('Checksum error: '+f)
        (directory/f).write_bytes(data)
