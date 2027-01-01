#!/usr/bin/env bash
set -Eeuo pipefail
trap 'echo "Setup stopped at line $LINENO (status $?). No credentials printed."' ERR
SNIP=/etc/nginx/snippets/frame-studio-https.conf
AUTH=/etc/nginx/.htpasswd-gamblster-frame-studio
[[ "$(id -u)" == 0 && -f "$SNIP" && -f "$AUTH" ]] || { echo "Required HTTPS alias or credentials missing; no changes."; exit 1; }
command -v openssl >/dev/null || { echo "OpenSSL missing; no changes."; exit 1; }
echo "Checking existing Studio authentication..."
runuser -u www-data -- test -r "$AUTH" || { echo "www-data cannot read existing auth file; no changes."; exit 1; }
[[ ! -e /opt/frame-studio-login.py && ! -e /etc/systemd/system/frame-studio-login.service ]] || { echo "Existing login service found; no changes."; exit 1; }
python3 - <<'PY'
import socket
s=socket.socket()
s.bind(('127.0.0.1',8714))
s.close()
PY
old_status="$(curl -sS --resolve viralfeedy.com:443:127.0.0.1 -o /dev/null -w '%{http_code}' https://viralfeedy.com/studio/)"
alias_status="$(curl -sS --resolve viralfeedy.com:443:127.0.0.1 -o /dev/null -w '%{http_code}' https://viralfeedy.com/frame-studio/)"
[[ "$alias_status" == 401 ]] || { echo "Expected current Basic auth 401; no changes."; exit 1; }
B="$(mktemp -d /root/frame-studio-form-backup.XXXXXX)"
cp -a "$SNIP" "$B/snippet.original"
rollback() {
    trap - ERR
    echo "Validation failed. Restoring the prior secure Basic login."
    cp -a "$B/snippet.original" "$SNIP"
    nginx -t && systemctl reload nginx
    systemctl disable --now frame-studio-login.service || true
    rm -f /etc/systemd/system/frame-studio-login.service /opt/frame-studio-login.py
    systemctl daemon-reload
}
trap 'rollback' ERR
cat > /opt/frame-studio-login.py <<'PY'
import collections, hmac, hashlib, html, http.cookies, http.server, re, secrets, subprocess, threading, time, urllib.parse
KEY=secrets.token_bytes(32)
AUTH='/etc/nginx/.htpasswd-gamblster-frame-studio'
BASE='/frame-studio/'
HOST='https://viralfeedy.com'
COOKIE='frame_studio_session'
LOCK=threading.Lock()
ATTEMPTS=collections.defaultdict(collections.deque)
GLOBAL=collections.deque()
def token():
    payload=f'{int(time.time())+43200}.{secrets.token_hex(24)}'
    return payload+'.'+hmac.new(KEY,payload.encode(),hashlib.sha256).hexdigest()
def valid(cookie):
    try:
        c=http.cookies.SimpleCookie(cookie); value=c[COOKIE].value
        exp,nonce,sig=value.split('.')
        return int(exp)>time.time() and hmac.compare_digest(sig,hmac.new(KEY,(exp+'.'+nonce).encode(),hashlib.sha256).hexdigest())
    except (KeyError,ValueError,http.cookies.CookieError): return False
def permit(ip):
    now=time.monotonic()
    with LOCK:
        while GLOBAL and GLOBAL[0]<now-60: GLOBAL.popleft()
        for k in list(ATTEMPTS):
            q=ATTEMPTS[k]
            while q and q[0]<now-300: q.popleft()
            if not q: del ATTEMPTS[k]
        q=ATTEMPTS[ip]
        if len(GLOBAL)>=40 or len(q)>=8: return False
        q.append(now);GLOBAL.append(now);return True
def authenticate(user,password):
    if not user or len(user)>128 or not password or len(password)>512 or any(c in user for c in ':\r\n\x00') or user.startswith('-') or any(c in password for c in '\r\n\x00'):return False
    try:
        # Existing installer generates OpenSSL SHA-512 crypt ($6$) hashes.
        with open(AUTH, encoding='utf-8') as file:
            hashes=[line.rstrip('\r\n').split(':',1)[1] for line in file if line.startswith(user+':')]
        stored=hashes[0] if len(hashes)==1 else ''
        m=re.fullmatch(r'\$6\$([A-Za-z0-9./]{1,16})\$[A-Za-z0-9./]{86}',stored)
        salt=m.group(1) if m else 'invaliduser'
        result=subprocess.run(['/usr/bin/openssl','passwd','-6','-salt',salt,'-stdin'],input=password+'\n',text=True,stdout=subprocess.PIPE,stderr=subprocess.DEVNULL,timeout=5,check=True)
        return bool(m) and hmac.compare_digest(result.stdout.strip(),stored)
    except (OSError,subprocess.SubprocessError): return False
class Handler(http.server.BaseHTTPRequestHandler):
    def log_message(self,*args): pass
    def reply(self,status,body='',headers=()):
        self.send_response(status)
        self.send_header('Cache-Control','no-store')
        self.send_header('Content-Security-Policy',"default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'")
        self.send_header('Referrer-Policy','no-referrer')
        self.send_header('X-Content-Type-Options','nosniff')
        data=body.encode()
        if body:self.send_header('Content-Type','text/html; charset=utf-8')
        for key,val in headers:self.send_header(key,val)
        self.send_header('Content-Length',str(len(data)));self.end_headers()
        if data:self.wfile.write(data)
    def form(self,msg='',status=200):
        body='''<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Frame Studio Login</title><style>body{background:#15171b;color:#f7f7f7;font:16px system-ui;display:grid;place-items:center;min-height:100vh;margin:0}main{width:min(360px,85%);padding:30px;background:#22262b;border-radius:14px}label{display:block;margin-top:16px}input,button{box-sizing:border-box;width:100%;padding:12px;border-radius:7px;border:1px solid #646974;background:#14171a;color:white;margin-top:7px;font:inherit}button{background:#415ecb;margin-top:24px;cursor:pointer}p{color:#d1d3da}.error{color:#ffb6ad}</style><main><h1>Frame Studio</h1><p>Sign in with your existing Studio username and password.</p>'''+('<p class="error">'+html.escape(msg)+'</p>' if msg else '')+'''<form method="post" action="/frame-studio/login"><label for="user">Username</label><input id="user" name="username" autocomplete="username" required><label for="pw">Password</label><input id="pw" type="password" name="password" autocomplete="current-password" required><button type="submit">Sign in</button></form></main></html>'''
        self.reply(status,body)
    def do_GET(self):
        if self.path=='/check':
            self.reply(204 if valid(self.headers.get('Cookie','')) else 401)
        elif self.path=='/login': 
            if valid(self.headers.get('Cookie','')):self.reply(303,headers=[('Location',BASE)])
            else:self.form()
        else:self.reply(404)
    def do_POST(self):
        if self.path!='/login':return self.reply(404)
        if self.headers.get('Origin')!=HOST:return self.form('Please open the secure Studio login page.',403)
        try:n=int(self.headers.get('Content-Length','0'))
        except ValueError:return self.reply(400)
        if not 0<n<=4096:return self.reply(400)
        if not permit(self.headers.get('X-Real-IP','local')):return self.form('Too many attempts. Wait five minutes.',429)
        try:f=urllib.parse.parse_qs(self.rfile.read(n).decode('utf-8'),strict_parsing=True,max_num_fields=4)
        except (UnicodeDecodeError,ValueError):return self.form('Invalid sign-in request.',400)
        if not authenticate(f.get('username',[''])[0],f.get('password',[''])[0]):return self.form('Incorrect username or password.',403)
        self.reply(303,headers=[('Location',BASE),('Set-Cookie',f'{COOKIE}={token()}; Path={BASE}; Secure; HttpOnly; SameSite=Strict; Max-Age=43200')])
http.server.ThreadingHTTPServer(('127.0.0.1',8714),Handler).serve_forever()
PY
chown root:root /opt/frame-studio-login.py
chmod 644 /opt/frame-studio-login.py
python3 -c 'compile(open("/opt/frame-studio-login.py").read(),"/opt/frame-studio-login.py","exec")'
cat > /etc/systemd/system/frame-studio-login.service <<'UNIT'
[Unit]
Description=Frame Studio secure form login
After=network.target

[Service]
Type=simple
User=www-data
Group=www-data
ExecStart=/usr/bin/python3 /opt/frame-studio-login.py
Restart=on-failure
NoNewPrivileges=true
PrivateTmp=true
ProtectSystem=strict
ProtectHome=true
UMask=0077

[Install]
WantedBy=multi-user.target
UNIT
systemctl daemon-reload
systemctl enable --now frame-studio-login.service
for n in $(seq 1 8); do
    status="$(curl -s --max-time 2 -o /dev/null -w '%{http_code}' http://127.0.0.1:8714/check || true)"
    [[ "$status" == 401 ]] && break
    sleep 1
done
[[ "$status" == 401 ]]
python3 - "$SNIP" <<'PY'
from pathlib import Path
import sys
p=Path(sys.argv[1]);s=p.read_text()
needle='    auth_basic "Frame Studio";\n    auth_basic_user_file /etc/nginx/.htpasswd-gamblster-frame-studio;'
assert s.count(needle)==2
s=s.replace(needle,'    auth_basic off;\n    auth_request /_frame_studio_login_check;\n    error_page 401 =302 /frame-studio/login;')
s+='''
location = /_frame_studio_login_check {
    internal;
    auth_basic off;
    proxy_pass http://127.0.0.1:8714/check;
    proxy_pass_request_body off;
    proxy_set_header Content-Length "";
    proxy_set_header Cookie $http_cookie;
}
location = /frame-studio/login {
    auth_basic off;
    client_max_body_size 8k;
    proxy_pass http://127.0.0.1:8714/login;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header Origin $http_origin;
}
'''
p.write_text(s)
PY
nginx -t
systemctl reload nginx
ok=0
for n in $(seq 1 12); do
    sleep 1
    root_status="$(curl -sS --resolve viralfeedy.com:443:127.0.0.1 -o /dev/null -w '%{http_code}' https://viralfeedy.com/frame-studio/)"
    login_status="$(curl -sS --resolve viralfeedy.com:443:127.0.0.1 -o /dev/null -w '%{http_code}' https://viralfeedy.com/frame-studio/login)"
    api_status="$(curl -sS --resolve viralfeedy.com:443:127.0.0.1 -o /dev/null -w '%{http_code}' https://viralfeedy.com/frame-studio/api/state)"
    previous="$(curl -sS --resolve viralfeedy.com:443:127.0.0.1 -o /dev/null -w '%{http_code}' https://viralfeedy.com/studio/)"
    echo "Check $n: Studio=$root_status Login=$login_status API=$api_status old=$previous"
    if [[ "$root_status" == 302 && "$login_status" == 200 && "$api_status" == 302 && "$previous" == "$old_status" ]]; then ok=1;break;fi
done
if [[ "$ok" != 1 ]]; then rollback; trap - ERR; exit 1;fi
trap - ERR
echo "FRAME STUDIO FORM LOGIN READY: https://viralfeedy.com/frame-studio/login"
echo "Original IP Studio and old /studio/ unchanged; existing password reused."
