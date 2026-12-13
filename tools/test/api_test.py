import requests, re, json, sys, subprocess
B='http://localhost:8081'
FAILS=[]; PASSES=0
def ok(cond, msg):
    global PASSES
    if cond: PASSES+=1
    else: FAILS.append(msg); print('FAIL:', msg)
class C:
    def __init__(s):
        s.s=requests.Session(); s.csrf=None
        r=s.s.get(B+'/api.php?r=auth/me').json(); s.csrf=r['csrf']
    def get(s, route, **q):
        return s.s.get(B+'/api.php', params=dict(r=route, **q)).json()
    def post(s, route, body=None, csrf=True):
        h={'Content-Type':'application/json'}
        if csrf: h['X-CSRF']=s.csrf
        r=s.s.post(B+'/api.php?r='+route, data=json.dumps(body or {}), headers=h)
        try: j=r.json()
        except Exception: j={'ok':False,'raw':r.text[:300],'status':r.status_code}
        j['_status']=r.status_code
        return j
P='etwinning'
admin=C(); r=admin.post('auth/login', {'email':'admin@test.local','password':'Yonetici-2026!','remember':True}); ok(r['ok'], 'admin login %s'%r)
me=admin.get('auth/me'); ok(me['user']['isSuper'] and me['memberships'][0]['role']=='admin', 'admin me')
ok(len(me['site']['programs'])==2 and me['vapid'], 'site programs + vapid')
sy=admin.get('sync', p=P, since=0); ok(sy['ok'] and len([d for d in sy['docs'] if d['coll']=='tools'])==18, 'sync tools 18')
ok(sy['program']['config']['activeLevels']==['anaokulu','ilkokul'], 'active levels')
# CSRF required
r=admin.post('doc/save', {'p':P,'coll':'announcements','data':{'title':'x','body':'y'}}, csrf=False); ok(r['_status']==403 and r['error']=='csrf', 'csrf enforced')
# register teachers
t1=C(); r=t1.post('auth/register', {'name':'Elif Öğretmen','email':'elif@test.local','school':'Atatürk İlkokulu','program':P,'password':'sifre1234','consent':True}); ok(r.get('status')=='approval', 'register approval %s'%r)
r=t1.post('auth/register', {'name':'Elif','email':'elif@test.local','school':'X','program':P,'password':'sifre1234','consent':True}); ok(r['_status']==409, 'dup register')
r=t1.post('auth/login', {'email':'elif@test.local','password':'sifre1234'}); ok(r['error']=='pending', 'pending login blocked')
m2=C(); r=m2.post('auth/register', {'name':'Mehmet Mentor','email':'mehmet@test.local','school':'Cumhuriyet İlkokulu','program':P,'password':'sifre1234','consent':True}); ok(r.get('status')=='approval','reg2')
r=m2.post('auth/register', {'name':'No','email':'no@test.local','school':'X','program':P,'password':'sifre1234'}); ok(r['error']=='consent','consent required')
mem=admin.get('admin/members', p=P)['members']; pend=[m for m in mem if m['status']=='pending']; ok(len(pend)==2, 'pending listed')
ids={m['email']:m['id'] for m in mem}
for e in ['elif@test.local','mehmet@test.local']:
    r=admin.post('admin/member', {'p':P,'user':ids[e],'op':'approve_user'}); ok(r['ok'], 'approve %s'%e)
r=t1.post('auth/login', {'email':'elif@test.local','password':'sifre1234','remember':True}); ok(r['ok'],'t1 login')
r=m2.post('auth/login', {'email':'mehmet@test.local','password':'sifre1234','remember':True}); ok(r['ok'],'m2 login')
# profile + mentor apply
r=m2.post('member/profile', {'p':P,'levels':['ilkokul'],'areas':['Matematik'],'expertise':['ortak','kalite'],'bio':'5 yıllık eTwinning','mentor':'apply'}); ok(r['mentor']=='pending','mentor apply')
r=t1.post('member/profile', {'p':P,'levels':['ilkokul'],'areas':['Türkçe'],'expertise':[],'bio':''}); ok(r['ok'],'t1 profile')
# teacher cannot claim / approve
r=t1.post('admin/member', {'p':P,'user':ids['mehmet@test.local'],'op':'approve_mentor'}); ok(r['_status']==403,'t1 cannot approve')
r=admin.post('admin/member', {'p':P,'user':ids['mehmet@test.local'],'op':'approve_mentor'}); ok(r['ok'],'approve mentor')
# notifications for mentor approval
n=m2.get('notify/list'); ok(any(x['kind']=='mentor' for x in n['items']), 'mentor approved notification')
# request create
r=t1.post('doc/save', {'p':P,'coll':'requests','data':{'title':'İtalya’dan ilkokul ortağı arıyorum','topic':'ortak','level':'ilkokul','area':'Türkçe','body':'2. sınıf çevre projesi','status':'cozuldu'}}); ok(r['ok'] and r['doc']['data']['status']=='acik','request create (status forced acik) %s'%r)
rid=r['doc']['id']
n=m2.get('notify/list'); ok(any(x['kind']=='request' for x in n['items']), 'mentor notified of new request')
r=t1.post('doc/save', {'p':P,'coll':'requests','data':{'title':''}}); ok(r['_status']==400,'required fields')
r=t1.post('request/claim', {'p':P,'id':rid}); ok(r['_status']==403,'teacher cannot claim')
r=m2.post('request/claim', {'p':P,'id':rid}); ok(r['ok'] and r['doc']['data']['status']=='eslesti' and r['doc']['data']['mentor']==ids['mehmet@test.local'],'mentor claims')
r=m2.post('request/claim', {'p':P,'id':rid}); ok(r['_status']==409,'double claim blocked')
# teacher edits own request: status cannot be changed
r=t1.post('doc/save', {'p':P,'coll':'requests','id':rid,'data':{'title':'Yeni başlık','topic':'ortak','level':'ilkokul','body':'güncel','status':'acik','mentor':0}}); ok(r['ok'] and r['doc']['data']['status']=='eslesti' and r['doc']['data']['title']=='Yeni başlık','edit keeps status')
# reply
r=t1.post('doc/save', {'p':P,'coll':'replies','data':{'parent':'req:'+rid,'body':'Merhaba, teşekkürler'}}); ok(r['ok'],'reply'); rep=r['doc']['id']
r=t1.post('doc/save', {'p':P,'coll':'replies','data':{'parent':'req:yok','body':'x'}}); ok(r['_status']==404,'reply to missing parent')
n=m2.get('notify/list'); ok(any(x['kind']=='reply' for x in n['items']), 'mentor notified of reply')
r=m2.post('doc/delete', {'p':P,'coll':'replies','id':rep}); ok(r['_status']==403,'cannot delete others reply')
r=m2.post('request/solve', {'p':P,'id':rid}); ok(r['doc']['data']['status']=='cozuldu','solve')
r=m2.post('request/reopen', {'p':P,'id':rid}); ok(r['_status']==403,'mentor cannot reopen')
r=t1.post('request/reopen', {'p':P,'id':rid}); ok(r['doc']['data']['status']=='eslesti','reopen -> eslesti')
r=m2.post('request/release', {'p':P,'id':rid}); ok(r['doc']['data']['status']=='acik' and r['doc']['data']['mentor']==0,'release')
r=admin.post('request/assign', {'p':P,'id':rid,'mentor':ids['mehmet@test.local']}); ok(r['doc']['data']['status']=='eslesti','admin assign')
r=admin.post('request/assign', {'p':P,'id':rid,'mentor':ids['elif@test.local']}); ok(r['_status']==400,'assign non-mentor blocked')
# announcements
r=t1.post('doc/save', {'p':P,'coll':'announcements','data':{'title':'x','body':'y'}}); ok(r['_status']==403,'teacher cannot announce')
r=admin.post('doc/save', {'p':P,'coll':'announcements','data':{'kind':'etkinlik','title':'Pilot başlıyor','body':'Destek ağı açıldı','date':'2026-12-20','pinned':True,'notify':True}}); ok(r['ok'],'announce'); aid=r['doc']['id']
n=t1.get('notify/list'); ok(any(x['kind']=='announcement' for x in n['items']),'teacher notified of announcement')
r=t1.post('doc/save', {'p':P,'coll':'replies','data':{'parent':'ann:'+aid,'body':'Harika'}}); ok(r['ok'],'comment on announcement')
# kalite private
r=t1.post('doc/save', {'p':P,'coll':'kalite','id':'999','data':{'project':'Proje A','scores':{'1a':4},'checks':{'c0':True}}}); ok(r['ok'] and r['doc']['id']==str(ids['elif@test.local']),'kalite self id')
s2=m2.get('sync', p=P, since=0); ok(not any(d['coll']=='kalite' for d in s2['docs']),'kalite private from others')
s1=t1.get('sync', p=P, since=0); ok(any(d['coll']=='kalite' for d in s1['docs']),'kalite visible to owner')
r=t1.post('doc/save', {'p':P,'coll':'kalite','id':str(ids['elif@test.local']),'data':{'project':'Proje B','scores':{'1a':5},'checks':{}}}); ok(r['ok'] and r['doc']['data']['project']=='Proje B','kalite update')
# incremental sync
rev=s1['rev']; r=admin.post('doc/save', {'p':P,'coll':'tools','data':{'name':'Test aracı','use':'deneme','products':['Oyun ve etkinlik'],'levels':['ilkokul']}}); tid=r['doc']['id']
d=t1.get('sync', p=P, since=rev); ok([x['id'] for x in d['docs']][-1]==tid and len(d['docs'])==2,'incremental sync %s'%[x['id'] for x in d['docs']])
admin.post('doc/delete', {'p':P,'coll':'tools','id':tid}); d=t1.get('sync', p=P, since=d['rev']); ok(len(d['docs'])==1 and d['docs'][0]['deleted'],'tombstone sync')
# posts & sections
r=t1.post('doc/save', {'p':P,'coll':'posts','data':{'title':'Masal köprüsü','level':'ilkokul','body':'Ortak e-kitap','link':'example.com/x'}}); ok(r['ok'] and r['doc']['data']['link']=='https://example.com/x','post + url clean')
r=admin.post('admin/program', {'p':P,'config':{'sections':[{'title':'Eğitim takvimi','desc':'Atölyeler','posting':'all'}]}}); ok(r['ok'] and r['program']['config']['sections'][0]['id'],'add section'); sid=r['program']['config']['sections'][0]['id']
r=t1.post('doc/save', {'p':P,'coll':'items','data':{'section':sid,'title':'Atölye','body':'Cuma'}}); ok(r['ok'],'member posts to open section')
r=t1.post('doc/save', {'p':P,'coll':'items','data':{'section':'yok','title':'Atölye','body':'Cuma'}}); ok(r['_status']==403,'member blocked in unknown section')
r=t1.post('doc/save', {'p':P,'coll':'hack','data':{}}); ok(r['_status']==404,'unknown coll')
r=admin.post('admin/program', {'p':P,'config':{'activeLevels':[]}}); ok(r['_status']==400,'cannot disable all levels')
r=admin.post('admin/program', {'p':P,'config':{'colors':{'brand':'javascript:alert(1)','accent':'#ff0000'}}}); ok(r['program']['config']['colors']['brand']=='#2c286c','color sanitized')
# partners
rows=[{'name':'Istituto Comprensivo Roma 1','web':'www.icroma1.edu.it','email':'INFO@icroma1.it'},{'name':'Scuola Primaria Milano','web':'https://spmilano.it','email':'segreteria@spmilano.it'},{'name':'Dup','email':'info@icroma1.it'},{'name':'Ecole Paris','country':'Fransa','level':'ilkokul'}]
r=t1.post('partners/import', {'p':P,'rows':rows,'country':'İtalya','level':'ilkokul'}); ok(r['_status']==403,'teacher cannot import')
r=admin.post('partners/import', {'p':P,'rows':rows,'country':'İtalya','level':'ilkokul'}); ok(r.get('added')==3 and r.get('skipped')==1,'import dedupe %s'%r)
r=t1.get('partners/search', p=P, q='milano'); ok(r['total']==1 and r['rows'][0]['web']=='https://spmilano.it','search')
r=t1.get('partners/search', p=P, country='İtalya'); ok(r['total']==2,'filter country')
r=t1.get('partners/countries', p=P); ok(r['total']==3,'countries')
r=t1.post('partners/add', {'p':P,'partner':{'name':'Okul X','country':'Türkiye','email':'x@okul.k12.tr'}}); ok(r['ok'] and r['partner']['type']=='yerli','add partner'); px=r['partner']['id']
r=m2.post('partners/delete', {'p':P,'id':px}); ok(r['_status']==403,'cannot delete others partner')
r=t1.post('partners/delete', {'p':P,'id':px}); ok(r['ok'],'delete own partner')
r=t1.get('partners/search', p=P, q='%'); ok(r['total']==0,'LIKE wildcard escaped %s'%r.get('total'))
# erasmus
r=t1.post('member/join', {'p':'erasmus'}); ok(r['_status']==400,'join inactive blocked')
r=admin.post('admin/program-state', {'id':'erasmus','active':True,'sort':20}); ok(r['ok'],'activate erasmus')
r=t1.post('member/join', {'p':'erasmus'}); ok(r['ok'],'join erasmus')
se=t1.get('sync', p='erasmus', since=0); ok(se['program']['config']['modules']['hidden']==['kalite'] and not any(d['coll']=='requests' for d in se['docs']),'erasmus isolated')
r=t1.post('doc/save', {'p':'erasmus','coll':'announcements','data':{'title':'x','body':'y'}}); ok(r['_status']==403,'erasmus perms')
r=admin.post('admin/program-create', {'id':'Bad Id','name':'X','template':'erasmus'}); ok(r['_status']==400,'program id validation')
# reset link + reset
r=admin.post('admin/member', {'p':P,'user':ids['elif@test.local'],'op':'reset_link'}); tok=r['link'].split('/')[-1]; ok(len(tok)==64,'reset link')
x=C(); r=x.post('auth/reset', {'token':tok,'password':'yenisifre99'}); ok(r.get('status')=='active','reset ok')
r=x.post('auth/reset', {'token':tok,'password':'yenisifre99'}); ok(r['_status']==400,'token single use')
r=t1.get('sync', p=P, since=0); ok(r['ok']==False and r['error']=='auth','old session revoked after reset')
t1=C(); r=t1.post('auth/login', {'email':'elif@test.local','password':'yenisifre99'}); ok(r['ok'],'login new pw')
# change password / account
r=t1.post('auth/account', {'name':'Elif Yılmaz','school':'Atatürk İlkokulu','notifyEmail':False}); ok(r['user']['name']=='Elif Yılmaz','account update')
s=admin.get('sync', p=P, since=0); ok(any(m['name']=='Elif Yılmaz' for m in s['members']),'name propagated')
# remove from program and ensure sync reflects removal
before=admin.get('sync', p=P, since=0)['rev']
r=admin.post('admin/member', {'p':P,'user':ids['elif@test.local'],'op':'remove'}); ok(r['ok'],'remove from program')
d=admin.get('sync', p=P, since=before); ok(any(m['id']==ids['elif@test.local'] and m['removed'] for m in d['members']),'removal synced')
r=t1.get('sync', p=P, since=0); ok(r['error']=='not_member','removed member blocked')
me=t1.get('auth/me'); ok([m['program'] for m in me['memberships']]==['erasmus'],'memberships after removal %s'%me['memberships'])
sa=admin.get('auth/me'); ok(sorted(m['program'] for m in sa['memberships'])==['erasmus','etwinning'],'super sees all programs')
# admin self protections
r=admin.post('admin/member', {'p':P,'user':me and admin.get('auth/me')['user']['id'],'op':'disable'}); ok(r['_status']==400,'cannot disable self')
# rate limit
bad=C(); codes=[bad.post('auth/login', {'email':'mehmet@test.local','password':'yanlis'})['_status'] for _ in range(12)]; ok(codes[-1]==429,'login rate limit %s'%codes)
# push subscribe validation
r=m2.post('push/subscribe', {'subscription':{'endpoint':'http://x','keys':{'p256dh':'a','auth':'b'}}}); ok(r['_status']==400,'bad push sub')
# settings
st=admin.post('admin/settings', {}); ok(st['mail']['pass']=='' and 'hasPass' in st['mail'],'settings masked')
r=m2.post('admin/settings', {}); ok(r['_status']==403,'settings super only')
# delete account
r=m2.post('auth/delete', {'password':'yanlis'}); ok(r['_status']==400,'delete needs password')
r=m2.post('auth/delete', {'password':'sifre1234'}); ok(r['ok'],'delete account')
s=admin.get('sync', p=P, since=0); ok(not any(m['name']=='Mehmet Mentor' for m in s['members']),'deleted user hidden')
r=admin.get('admin/stats', p=P); ok(r['ok'] and r['partners']==3,'stats')
# direct file access
for path in ['/app/config.php','/app/schema.php','/app/lib/core.php','/app/presets/etwinning.php','/app/modules/talepler.php']:
    rr=requests.get(B+path); ok(rr.text.strip()=='', 'no output from %s'%path)
rr=requests.get(B+'/app/'); ok('<' not in rr.text or rr.text.strip()=='', 'no dir listing')
rr=requests.get(B+'/manifest.php'); m=rr.json(); ok(m['display']=='standalone' and len(m['icons'])==4,'manifest')
rr=requests.get(B+'/sw.php'); ok('PRECACHE' in rr.text and rr.headers['Content-Type'].startswith('application/javascript'),'sw')
rr=requests.get(B+'/kurulum.php'); ok(rr.status_code in (200,404) and 'Kurulumu başlat' not in rr.text,'installer locked')
print('PASSED', PASSES, 'FAILED', len(FAILS))
