#!/usr/bin/env python3
"""Run only against a disposable development deployment. Two real HTTP sessions race for one room."""
import argparse
import concurrent.futures
import datetime as dt
import http.cookiejar
import json
import os
import threading
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

class Client:
    def __init__(self, base):
        self.base=base.rstrip('/')
        self.jar=http.cookiejar.CookieJar()
        self.opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
    def call(self, method, path, data=None):
        headers={'Accept':'application/json','Origin':self.base,'Referer':self.base+'/'}
        token=next((c.value for c in self.jar if c.name=='XSRF-TOKEN'),None)
        if token: headers['X-XSRF-TOKEN']=urllib.parse.unquote(token)
        payload=None if data is None else json.dumps(data).encode()
        if payload is not None: headers['Content-Type']='application/json'
        request=urllib.request.Request(self.base+path,data=payload,headers=headers,method=method)
        try:
            with self.opener.open(request,timeout=30) as r:
                body=r.read(); return r.status,json.loads(body) if body else None
        except urllib.error.HTTPError as e:
            body=e.read();return e.code,json.loads(body) if body else None
    def login(self,email,password):
        status,_=self.call('GET','/sanctum/csrf-cookie');assert status in (200,204),status
        status,result=self.call('POST','/api/v1/login',{'email':email,'password':password});assert status==200,(status,result)
        return result['data']

def main():
    p=argparse.ArgumentParser();p.add_argument('--base',default='http://localhost:8080');p.add_argument('--confirm-dev',action='store_true');a=p.parse_args()
    if not a.confirm_dev: p.error('Use --confirm-dev only on a disposable development deployment')
    env=Path(__file__).resolve().parent.parent/'.env'
    password=os.getenv('DEMO_PASSWORD') or next((line.split('=',1)[1].strip() for line in env.read_text().splitlines() if line.startswith('DEMO_PASSWORD=')),None)
    if not password: raise SystemExit('DEMO_PASSWORD missing')
    clients=[Client(a.base),Client(a.base)];clients[0].login('admin@hotel.test',password);clients[1].login('receptionist@hotel.test',password)
    status,guests=clients[0].call('GET','/api/v1/guests');assert status==200,status
    guest=guests['data'][0]['id']; today=dt.date.today(); start=(today+dt.timedelta(days=180)).isoformat();end=(today+dt.timedelta(days=181)).isoformat()
    status,rooms=clients[0].call('GET',f'/api/v1/calendar?from={start}&to={end}');assert status==200,status
    room=next((r for r in rooms if not r['bookings'] and r['status'] not in ('maintenance','out_of_service')),None)
    if not room: raise SystemExit('No room free for concurrency test')
    data={'guest_id':guest,'room_id':room['id'],'check_in':start,'check_out':end,'guests_count':1};barrier=threading.Barrier(2)
    def reserve(c): barrier.wait(timeout=10);return c.call('POST','/api/v1/bookings',data)
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool: results=list(pool.map(reserve,clients))
    try:
        codes=sorted(s for s,_ in results);print('HTTP statuses:',codes)
        assert codes==[201,422],results
        status,calendar=clients[0].call('GET',f'/api/v1/calendar?from={start}&to={end}');assert status==200
        selected=next(r for r in calendar if r['id']==room['id']);assert len(selected['bookings'])==1,selected
        print('PASS: exactly one overlapping reservation in MySQL-backed API')
    finally:
        for status,body in results:
            if status==201:
                code,_=clients[0].call('PATCH',f"/api/v1/bookings/{body['id']}/status",{'status':'cancelled'})
                assert code==200,'Cleanup failed'
if __name__=='__main__':main()
