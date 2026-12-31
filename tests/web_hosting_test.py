#!/usr/bin/env python3
"""Integration smoke test using only standard Python library plus PHP CLI."""
import os, sys, subprocess, tempfile, shutil, time, json, re, http.cookiejar, urllib.request, urllib.parse, urllib.error, socket
from pathlib import Path
ROOT = Path(__file__).resolve().parent.parent

def fetch(opener, url, data=None, headers=None):
    req = urllib.request.Request(url, data=data, headers=headers or {})
    try:
        with opener.open(req,timeout=120) as r:
            return r.status, r.read(), dict(r.headers)
    except urllib.error.HTTPError as e:
        return e.code, e.read(), dict(e.headers)

def assert_(value,msg):
    if not value: raise AssertionError(msg)

def test_site(documentroot, route):
    print('BEGIN',route,flush=True)
    s=socket.socket()
    s.bind(('127.0.0.1',0))
    port=s.getsockname()[1]
    s.close()
    env=os.environ.copy()
    proc=subprocess.Popen(['php','-S',f'127.0.0.1:{port}','-t',str(documentroot)],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.PIPE)
    base=f'http://127.0.0.1:{port}{route}'
    try:
        for _ in range(30):
            try:
                status,page,_=fetch(urllib.request.build_opener(),base+'index.php')
                break
            except urllib.error.URLError:
                time.sleep(.1)
        else: raise AssertionError('PHP server did not start')
        print('SERVER READY',route,flush=True)
        cj=http.cookiejar.CookieJar()
        opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))
        status,body,_=fetch(opener,base+'index.php')
        assert_(status==200 and b'window.CV_API_URL' in body, 'No application login')
        assert_(b'id="addSection"' not in body, 'No sections editor')
        assert_(f'{route}api.php'.encode() in body.replace(b'\\/', b'/'),'Relative API path under subdirectory')
        csrf=re.search(br'window.CV_CSRF = "([0-9a-f]+)"',body).group(1).decode()
        status,body,_=fetch(opener,base+'api.php?action=initial')
        data=json.loads(body)
        assert_(status==200 and 'standard' in data['profiles'],'Load profiles via API')
        payload=json.dumps({'state':data['state']}).encode()
        headers={'Content-Type':'application/json','X-CSRF-Token':csrf}
        status,body,_=fetch(opener,base+'api.php?action=json',payload,{'Content-Type':'application/json'})
        assert_(status==403,'CSRF required')
        status,body,_=fetch(opener,base+'api.php?action=json',payload,headers)
        assert_(status==200 and json.loads(body)['sections'],'JSON export')
        data['state']['custom']['sections']=[]
        status,body,_=fetch(opener,base+'api.php?action=json',json.dumps({'state':data['state']}).encode(),headers)
        assert_(status==200 and json.loads(body)['sections'],'Web ignores section modifications')
        if os.environ.get('CV_TEST_SKIP_PDF') != '1':
            print('BEGIN PDF',route,flush=True)
            status,body,hd=fetch(opener,base+'api.php?action=pdf',payload,headers)
            print('PDF RETURNED',route,flush=True)
            assert_(status==200 and body.startswith(b'%PDF-') and len(body)>3000,'PDF compile')
        else:
            print('PDF skipped (CV_TEST_SKIP_PDF=1)',flush=True)
        status,body,_=fetch(opener,base+'api.php?action=save',json.dumps({'state':data['state'],'name':'Web hosted test'}).encode(),headers)
        variant=json.loads(body)['id']
        assert_(status==200 and variant.startswith('v_'),'Save variant')
        status,body,_=fetch(opener,base+'api.php?action=variant&id='+variant)
        assert_(status==200,'Read saved variant')
        (ROOT/'var'/'variants'/(variant+'.json')).unlink(missing_ok=True)
        # Security: directly invoking bootstrap must not leak the private application.
        status,body,_=fetch(opener,base+'_bootstrap.php')
        assert_(status==404,'Block direct bootstrap access')
        print('PASS:',base,'no app login, CSRF, JSON, variant, private path')
    finally:
        proc.terminate()
        try: proc.communicate(timeout=2)
        except subprocess.TimeoutExpired: proc.kill()

if __name__=='__main__':
    test_site(ROOT/'public','/')
    with tempfile.TemporaryDirectory() as td:
        public=Path(td)/'public_html'
        webroot=public/'cv'
        public.mkdir(parents=True)
        r=subprocess.run(['php',str(ROOT/'bin/publish-web.php'),'--webroot='+str(webroot)],capture_output=True,text=True)
        assert_(r.returncode==0,'publish-web failed: '+r.stderr)
        test_site(public,'/cv/')
