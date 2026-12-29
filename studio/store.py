import os,sqlite3,contextlib,time,json
from pathlib import Path

os.umask(0o077)
ROOT=Path(os.environ['STUDIO_HOME']).resolve()
BASE=Path(__file__).resolve().parent
ROOT.mkdir(parents=True,exist_ok=True,mode=0o700)
(ROOT/'media').mkdir(exist_ok=True)
DB=ROOT/'videostudio.sqlite3'

@contextlib.contextmanager
def db():
    c=sqlite3.connect(DB,timeout=10)
    c.row_factory=sqlite3.Row
    try:
        with c: yield c
    finally: c.close()

def initialize():
    with db() as c:
        c.execute('pragma journal_mode=WAL')
        if c.execute('pragma user_version').fetchone()[0]==0:
            c.executescript((BASE/'001.sql').read_text())

def now(): return int(time.time())

def enqueue(c,pid,rev,scope,quality,data):
    if c.execute("select count(*) from jobs where state in ('queued','processing')").fetchone()[0]>=8:
        return None
    return c.execute("""insert into jobs(project,revision,scope,quality,payload,created)
        values(?,?,?,?,?,?)""",(pid,rev,scope,quality,json.dumps(data),now())).lastrowid

if __name__=='__main__':
    import getpass,hashlib,secrets
    initialize()
    password=getpass.getpass('New Studio password (14+ characters): ')
    if len(password)<14 or password!=getpass.getpass('Repeat password: '): raise SystemExit('Invalid or mismatched password')
    salt=secrets.token_bytes(16)
    (ROOT/'auth').write_bytes(salt+hashlib.scrypt(password.encode(),salt=salt,n=32768,r=8,p=1,maxmem=64<<20))
    with db() as c:c.execute('delete from sessions')
