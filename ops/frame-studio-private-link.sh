#!/usr/bin/env bash
set -Eeuo pipefail
APP=/opt/frame-studio-login.py
UNIT=/etc/systemd/system/frame-studio-login.service
SNIP=/etc/nginx/snippets/frame-studio-https.conf
[[ "$(id -u)" == 0 && -f "$APP" && -f "$UNIT" && -f "$SNIP" ]] || { echo "Existing login setup missing; no changes.";exit 1; }
MARK='# FRAME_STUDIO_SINGLE_USE_ACCESS_V1'
if ! grep -Fq "$MARK" "$APP"; then
  B="$(mktemp -d /root/frame-studio-link-backup.XXXXXX)"
  cp -a "$APP" "$B/app"; cp -a "$UNIT" "$B/unit"; cp -a "$SNIP" "$B/snippet"
  rollback(){
    trap - ERR
    echo "Validation failed; restoring existing login setup."
    cp -a "$B/app" "$APP"; cp -a "$B/unit" "$UNIT"; cp -a "$B/snippet" "$SNIP"
    systemctl daemon-reload; systemctl restart frame-studio-login
    nginx -t && systemctl reload nginx
  }
  trap rollback ERR
  python3 - "$APP" "$UNIT" "$SNIP" <<'PY'
from pathlib import Path
import sys
a,u,n=map(Path,sys.argv[1:]);s=a.read_text()
marker='# FRAME_STUDIO_SINGLE_USE_ACCESS_V1'
assert s.count('def token():')==1 and s.count("    def do_GET(self):")==1 and 'from pathlib import Path' not in s
s=s.replace('KEY=secrets.token_bytes(32)','from pathlib import Path\n'+marker+'\nLINK_FILE=Path("/run/frame-studio-login/once.json")\nimport json\nKEY=secrets.token_bytes(32)')
s=s.replace('def token():','def token(ttl=43200):').replace('int(time.time())+43200','int(time.time())+ttl')
s=s.replace('class Handler(http.server.BaseHTTPRequestHandler):','''def consume_link(raw):
    if not re.fullmatch(r'[A-Za-z0-9_-]{43}',raw): return False
    with LOCK:
        try: record=json.loads(LINK_FILE.read_text())
        except (OSError,ValueError): return False
        digest=hashlib.sha256(raw.encode()).hexdigest()
        if record.get('expires',0)<time.time() or not hmac.compare_digest(record.get('sha256',''),digest):return False
        try: LINK_FILE.unlink()
        except OSError:return False
        return True
class Handler(http.server.BaseHTTPRequestHandler):''')
s=s.replace("        if self.path=='/check':","""        if urllib.parse.urlsplit(self.path).path=='/access':
            try: raw=urllib.parse.parse_qs(urllib.parse.urlsplit(self.path).query,max_num_fields=2).get('token',[''])[0]
            except ValueError: raw=''
            if not consume_link(raw):return self.reply(403,'This private access link is invalid, expired, or already used.')
            return self.reply(303,headers=[('Location',BASE),('Set-Cookie',f'{COOKIE}={token(7200)}; Path={BASE}; Secure; HttpOnly; SameSite=Strict; Max-Age=7200')])
        if self.path=='/check':""",1)
compile(s,str(a),'exec');a.write_text(s)
unit=u.read_text(); assert unit.count('[Service]')==1
u.write_text(unit.replace('[Service]','[Service]\nRuntimeDirectory=frame-studio-login\nRuntimeDirectoryMode=0700',1))
snip=n.read_text()
assert 'location = /frame-studio/access' not in snip
n.write_text(snip+'''
location = /frame-studio/access {
    auth_basic off;
    access_log off;
    proxy_pass http://127.0.0.1:8714/access;
    proxy_set_header X-Real-IP $remote_addr;
}
''')
PY
  systemctl daemon-reload
  systemctl restart frame-studio-login
  nginx -t
  systemctl reload nginx
  ok=0
  for i in $(seq 1 12); do
    sleep 1
    api="$(curl -sS --resolve viralfeedy.com:443:127.0.0.1 -o /dev/null -w '%{http_code}' https://viralfeedy.com/frame-studio/api/state || true)"
    link="$(curl -sS --resolve viralfeedy.com:443:127.0.0.1 -o /dev/null -w '%{http_code}' https://viralfeedy.com/frame-studio/access || true)"
    login="$(curl -sS --resolve viralfeedy.com:443:127.0.0.1 -o /dev/null -w '%{http_code}' https://viralfeedy.com/frame-studio/login || true)"
    echo "Check $i: API=$api invalid-link=$link login=$login"
    if [[ "$api" == 302 && "$link" == 403 && "$login" == 200 ]]; then ok=1;break;fi
  done
  if [[ "$ok" != 1 ]]; then rollback;exit 1;fi
  trap - ERR
fi
# Generate a fresh single-use token locally; the secret never exists in GitHub.
python3 - <<'PY'
import hashlib,json,os,secrets,time,pwd
from pathlib import Path
d=Path('/run/frame-studio-login')
assert d.is_dir()
user=pwd.getpwnam('www-data')
token=secrets.token_urlsafe(32)
tmp=d/('tmp-'+secrets.token_hex(8))
fd=os.open(tmp,os.O_CREAT|os.O_EXCL|os.O_WRONLY,0o600)
with os.fdopen(fd,'w') as f:json.dump({'sha256':hashlib.sha256(token.encode()).hexdigest(),'expires':int(time.time())+900},f)
os.chown(tmp,user.pw_uid,user.pw_gid)
os.replace(tmp,d/'once.json')
print('PRIVATE LINK READY (single use, expires in 15 minutes; session lasts 2 hours):')
print('https://viralfeedy.com/frame-studio/access?token='+token)
PY
