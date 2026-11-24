"""Optional Mac convenience launcher for the isolated runtime prepared on this computer.
Does not install, initialize, reset or migrate a database. Portable setup: docs/13-version-one.md.
"""
from pathlib import Path
import os, socket, subprocess, sys, time, urllib.request, signal
root=Path(__file__).resolve().parent.parent
runtime=root/'work/runtime-v1'
php=os.environ.get('PHP_BIN','/Applications/XAMPP/xamppfiles/bin/php')
mysql='/usr/local/mysql/bin/mysqld'
def listening(port):
    with socket.socket() as s: s.settimeout(.4);return s.connect_ex(('127.0.0.1',port))==0
def launch(name,port,command):
    if listening(port): print(f'{name}: port {port} already active; leaving it unchanged.');return
    with (runtime/(name+'.out.log')).open('ab') as log:
        p=subprocess.Popen(command,cwd=root,stdout=log,stderr=log,start_new_session=True)
    (runtime/(name+'.launcher.pid')).write_text(str(p.pid))
    for _ in range(40):
        if listening(port): print(f'{name}: ready on {port}');return
        if p.poll() is not None: raise SystemExit(f'{name} failed. See work/runtime-v1/{name}.out.log')
        time.sleep(.25)
    raise SystemExit(f'{name} is still starting. Inspect its local log.')
if not runtime.is_dir() or not (runtime/'mysql/auto.cnf').exists():
    raise SystemExit('This computer has no prepared isolated runtime. Follow docs/13-version-one.md for standard PHP/MySQL setup.')
if len(sys.argv)>1 and sys.argv[1]=='stop':
    for name,pidfile,needle in [('app',runtime/'app.launcher.pid',str(root/'app/public')),('phpmyadmin',runtime/'phpmyadmin.launcher.pid',str(runtime/'phpmyadmin')),('mysql',runtime/'mysql.pid',str(runtime/'mysql'))]:
        if not pidfile.exists(): continue
        try:
            pid=int(pidfile.read_text().strip());command=subprocess.check_output(['ps','-p',str(pid),'-o','command='],text=True)
            if needle not in command: print(f'{name}: process identity changed; not stopped.');continue
            os.kill(pid,signal.SIGTERM);print(f'{name}: graceful stop requested.')
        except (ProcessLookupError,subprocess.CalledProcessError): pass
    sys.exit()
launch('mysql',3310,[mysql,'--no-defaults','--basedir=/usr/local/mysql','--datadir='+str(runtime/'mysql'),'--bind-address=127.0.0.1','--port=3310','--socket='+str(runtime/'mysql.sock'),'--mysqlx=OFF','--pid-file='+str(runtime/'mysql.pid'),'--log-error='+str(runtime/'mysql.log')])
launch('app',8000,[php,'-S','127.0.0.1:8000','-t',str(root/'app/public')])
if (runtime/'phpmyadmin/index.php').exists():launch('phpmyadmin',8081,[php,'-S','127.0.0.1:8081','-t',str(runtime/'phpmyadmin')])
print('POS: http://127.0.0.1:8000   |   phpMyAdmin: http://127.0.0.1:8081')
