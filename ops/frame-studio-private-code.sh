#!/usr/bin/env bash
set -Eeuo pipefail
APP=/opt/frame-studio-login.py
[[ "$(id -u)" == 0 && -f "$APP" ]] || { echo "Login service missing"; exit 1; }
[[ -f /tmp/frame-link.sh ]] || { echo "Private-link installer missing"; exit 1; }
if ! grep -q '^# FRAME_STUDIO_SINGLE_USE_CODE_V1' "$APP"; then
  B="$(mktemp /root/frame-login-code-backup.XXXXXX)"
  cp -a "$APP" "$B"
  trap 'trap - ERR; cp -a "$B" "$APP"; systemctl restart frame-studio-login; echo "Restored previous login service."' ERR
  python3 - "$APP" <<'PY'
import sys
from pathlib import Path
p=Path(sys.argv[1]);s=p.read_text()
start=s.index("        if urllib.parse.urlsplit(self.path).path=='/access':")
end=s.index("        if self.path=='/check':",start)
s=s[:start]+"""        if urllib.parse.urlsplit(self.path).path=='/access':
            return self.reply(200,'''<!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><title>Frame Studio private access</title><style>body{background:#15171b;color:white;font:16px system-ui;display:grid;place-items:center;height:100vh;margin:0}main{width:min(400px,85%);padding:30px;background:#22262b;border-radius:12px}input,button{box-sizing:border-box;width:100%;padding:12px;margin-top:12px;border-radius:6px;border:1px solid #808080;background:#15171b;color:white;font:inherit}button{background:#415ecb}</style><main><h1>Frame Studio</h1><p>Enter the single-use private access code from your VPS console.</p><form method="post" action="/frame-studio/access"><label for="code">Private access code</label><input id="code" name="code" type="password" autocomplete="one-time-code" required><button type="submit">Open Studio</button></form></main>''')
"""+s[end:]
old="    def do_POST(self):\n        if self.path!='/login':"
new="""    def do_POST(self):
        if self.path=='/access':
            try:
                n=int(self.headers.get('Content-Length','0'))
                if not 0<n<=4096:return self.reply(400)
                raw=urllib.parse.parse_qs(self.rfile.read(n).decode(),max_num_fields=2).get('code',[''])[0].strip()
            except (ValueError,UnicodeDecodeError):return self.reply(400)
            if not permit(self.headers.get('X-Real-IP','local')):return self.reply(429,'Too many attempts.')
            if not consume_link(raw):return self.reply(403,'This code is invalid, expired, or already used.')
            return self.reply(303,headers=[('Location',BASE),('Set-Cookie',f'{COOKIE}={token(7200)}; Path={BASE}; Secure; HttpOnly; SameSite=Strict; Max-Age=7200')])
        if self.path!='/login':"""
assert s.count(old)==1
s='# FRAME_STUDIO_SINGLE_USE_CODE_V1\n'+s.replace(old,new)
compile(s,str(p),'exec');p.write_text(s)
PY
  systemctl restart frame-studio-login
  ok=0
  for i in $(seq 1 10); do
    sleep 1
    a="$(curl -sS --resolve viralfeedy.com:443:127.0.0.1 -o /dev/null -w '%{http_code}' https://viralfeedy.com/frame-studio/access || true)"
    b="$(curl -sS --resolve viralfeedy.com:443:127.0.0.1 -o /dev/null -w '%{http_code}' https://viralfeedy.com/frame-studio/api/state || true)"
    echo "Code page=$a protected API=$b"
    if [[ "$a" == 200 && "$b" == 302 ]]; then ok=1;break;fi
  done
  [[ "$ok" == 1 ]]
  trap - ERR
fi
# Issue a new code to root's console only. GET requests cannot use or consume it.
python3 - <<'PY'
import hashlib,json,os,secrets,time,pwd
from pathlib import Path
d=Path('/run/frame-studio-login')
assert d.is_dir()
u=pwd.getpwnam('www-data');code=secrets.token_urlsafe(32)
t=d/('tmp-'+secrets.token_hex(8))
fd=os.open(t,os.O_CREAT|os.O_EXCL|os.O_WRONLY,0o600)
with os.fdopen(fd,'w') as f:json.dump({'sha256':hashlib.sha256(code.encode()).hexdigest(),'expires':int(time.time())+900},f)
os.chown(t,u.pw_uid,u.pw_gid);os.replace(t,d/'once.json')
print("READY. PRIVATE ACCESS CODE (15 minutes, one use):")
print(code)
PY
runuser -u www-data -- test -r /run/frame-studio-login/once.json && echo 'Login service can read the code.'
