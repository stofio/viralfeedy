#!/bin/bash
set -euo pipefail
export VF_DIRECTORY=1
export VF_ADMIN_HASH="$(php -r 'echo password_hash("local-test",PASSWORD_DEFAULT);')"
export VF_META_DIR=$(mktemp -d)
export VF_META_KEY=$(php -r 'echo bin2hex(random_bytes(32));')
url=http://127.0.0.1:18976/
php -d session.save_path="$VF_META_DIR" -S 127.0.0.1:18976 public/index.php >"$VF_META_DIR/log" 2>&1 &
pid=$!
trap 'kill "$pid"; rm -rf "$VF_META_DIR"' EXIT
sleep 1
kill -0 "$pid"
python3 - <<'PY'
import subprocess,re,hmac,time,base64,struct,os,glob
cookie=''
def req(path='',status=200,**fields):
    global cookie
    args=['curl','-si','-H','Cookie: '+cookie,'http://127.0.0.1:18976/'+path]
    for k,v in fields.items():args.extend(['--data-urlencode',k+'='+v])
    raw=subprocess.check_output(args)
    assert int(raw.split()[1])==status,(path,raw[:50])
    m=re.search(b'Set-Cookie: (__Host-vfaccess=[^;]+)',raw)
    if m:cookie=m[1].decode()
    return raw.decode(errors='replace')
def csrf(page):return re.search('name="csrf" value="(.*?)"',page)[1]
assert 'Arriviamo presto' in req()
for path in ['?posts','?directory','?asset']:req(path,401)
token=csrf(req('?login'))
req('?login',403,csrf='wrong')
req('?login',200,csrf=token,password='bad')
req('?login',303,csrf=token,password='local-test')
page=req()
req(re.search(r'\?asset=[\w.-]+-app.js',page)[0])
page=req('?security')
secret,recovery=re.findall('<code>(.*?)</code>',page)
step=int(time.time()/30)
def otp(step):
    mac=hmac.digest(base64.b32decode(secret),struct.pack('>Q',step),'sha1')
    i=mac[-1]&15
    return '%06d'%((int.from_bytes(mac[i:i+4],'big')&0x7fffffff)%1000000)
req('?security',303,csrf=csrf(page),password='local-test',otp=otp(step-1))
def logout():req('?security',303,csrf=csrf(req('?security')),logout='1')
logout()
token=csrf(req('?login'))
req('?login',200,csrf=token,password='local-test',otp=otp(step-1))
req('?login',303,csrf=token,password='local-test',otp=otp(step))
logout()
req('?login',303,csrf=csrf(req('?login')),password='local-test',otp=recovery)
file=os.environ['VF_META_DIR']+'/sess_'+cookie.split('=')[1]
data=open(file).read()
open(file,'w').write(re.sub('last[|]i:[0-9]+;', 'last|i:1;',data))
assert 'Arriviamo presto' in req()
token=csrf(req('?login'))
for n in range(4):req('?login',429 if n==3 else 200,csrf=token,password='local-test',otp=recovery)
print('Private access passed')
PY
