"""Run one private worker per state directory. Jobs never execute user commands."""
import fcntl,json,os,signal,subprocess as sp,sys,tempfile,time
import psutil
from store import BASE,ROOT,db,initialize,now

def run(job):
    jid=job['id']
    with tempfile.TemporaryFile() as stream, (ROOT/'worker.log').open('ab') as log:
        child=sp.Popen([sys.executable,str(BASE/'render.py'),str(ROOT)],start_new_session=True,
                       stdin=sp.PIPE,stdout=stream,stderr=log,cwd=BASE)
        start=time.monotonic()
        peak=0
        monitor=psutil.Process(child.pid)
        progress=0
        def report():
            nonlocal progress
            data=os.pread(stream.fileno(),65536,0).split(b'\n')[:-1]
            if data and data[-1].startswith(b'['):
                done,total,hits=json.loads(data[-1])
                if done!=progress:
                    with db() as c:c.execute('update jobs set done=?,total=?,hits=? where id=?',(done,total,hits,jid))
                    progress=done
            return data
        try:
            child.stdin.write(job['payload'].encode())
            child.stdin.close()
            while child.poll() is None:
                time.sleep(.18)
                with db() as c:
                    if c.execute('select state from jobs where id=?',(jid,)).fetchone()[0]!='processing':return
                report()
                try:
                    peak=max(peak,sum(x.memory_info().rss for x in [monitor]+monitor.children(recursive=True)))
                except psutil.Error:pass
                if peak>int(os.getenv('STUDIO_LIMIT_MIB','850'))*1024**2:raise RuntimeError('Worker memory limit reached. Try Draft.')
                if time.monotonic()-start>2700:raise RuntimeError('Job exceeded 45 minutes. Render fewer scenes.')
            data=report()
            if child.returncode or not data:raise RuntimeError('Render failed. Check narration length, files and the private worker log.')
            result=json.loads(data[-1])
            result.update(peak=round(peak/2**20),wall=round(time.monotonic()-start,2))
            result.pop('parts')
            with db() as c:
                c.execute("""update jobs set state='completed',result=?,finished=?,done=total,hits=?
                    where id=? and state='processing'""",(json.dumps(result),now(),result['hits'],jid))
        finally:
            if child.poll() is None:
                try:os.killpg(child.pid,signal.SIGKILL)
                except ProcessLookupError:pass
                child.wait()

def main():
    initialize()
    lock=(ROOT/'worker.lock').open('a')
    fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
    os.nice(10)
    with db() as c:c.execute("update jobs set state='failed',error='Worker interrupted. Retry to reuse finished scenes.',finished=? where state='processing'",(now(),))
    while True:
        with db() as c:
            c.execute('begin immediate')
            job=c.execute("select * from jobs where state='queued' order by id limit 1").fetchone()
            if job:c.execute("update jobs set state='processing',started=?,total=? where id=?",(now(),len(json.loads(job['payload'])['scenes']),job['id']))
        if not job:
            time.sleep(.5)
            continue
        try:run(job)
        except Exception as exc:
            msg=str(exc) if isinstance(exc,RuntimeError) else 'Worker failed. Check local dependencies.'
            with db() as c:c.execute("update jobs set state='failed',finished=?,error=? where id=? and state='processing'",(now(),msg,job['id']))

if __name__=='__main__':main()
