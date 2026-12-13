import requests, json
B='http://localhost:8081'
class C:
    def __init__(s): s.s=requests.Session(); s.csrf=s.s.get(B+'/api.php?r=auth/me').json()['csrf']
    def post(s, r, b): return s.s.post(B+'/api.php?r='+r, data=json.dumps(b), headers={'Content-Type':'application/json','X-CSRF':s.csrf}).json()
    def get(s, r, **q): return s.s.get(B+'/api.php', params=dict(r=r, **q)).json()
P='etwinning'
a=C(); a.post('auth/login',{'email':'admin@test.local','password':'Yonetici-2026!'})
people=[('Elif Kaya','elif@test.local','Atatürk İlkokulu'),('Mehmet Demir','mehmet@test.local','Cumhuriyet İlkokulu'),('Zeynep Arslan','zeynep@test.local','Gazi Anaokulu'),('Can Yıldız','can@test.local','Fatih İlkokulu'),('Selin Koç','selin@test.local','Barış İlkokulu'),('Ahmet Şahin','ahmet@test.local','Mimar Sinan İlkokulu')]
cs={}
for n,e,sc in people:
    c=C(); c.post('auth/register',{'name':n,'email':e,'school':sc,'program':P,'password':'sifre1234','consent':True}); cs[e]=c
mem=a.get('admin/members',p=P)['members']; ids={m['email']:m['id'] for m in mem}
for e in list(cs)[:-1]: a.post('admin/member',{'p':P,'user':ids[e],'op':'approve_user'})
for e,c in cs.items(): c.post('auth/login',{'email':e,'password':'sifre1234','remember':True})
prof={'elif@test.local':(['ilkokul'],['Türkçe'],[],''),'mehmet@test.local':(['ilkokul'],['Matematik'],['ortak','kalite','esep'],'2019’dan beri eTwinning projeleri yürütüyorum; 3 ulusal kalite etiketim var.'),
 'zeynep@test.local':(['anaokulu'],['Okul öncesi'],['web2','fikir'],'Okul öncesinde dijital hikâye anlatımı.'),'can@test.local':(['ilkokul'],['Fen bilimleri'],['ortak','guvenlik'],'STEM ve kodlama projeleri.'),'selin@test.local':(['ilkokul'],['Yabancı dil'],[],'')}
for e,(lv,ar,ex,bio) in prof.items():
    cs[e].post('member/profile',{'p':P,'levels':lv,'areas':ar,'expertise':ex,'bio':bio,'mentor':'apply' if ex else ''})
for e in ['mehmet@test.local','zeynep@test.local']: a.post('admin/member',{'p':P,'user':ids[e],'op':'approve_mentor'})
E,M,Z,Cn,S=[cs[x] for x in ['elif@test.local','mehmet@test.local','zeynep@test.local','can@test.local','selin@test.local']]
r1=E.post('doc/save',{'p':P,'coll':'requests','data':{'title':'İtalya’dan 2. sınıf ortağı arıyorum','topic':'ortak','level':'ilkokul','area':'Türkçe','body':'Çevre ve geri dönüşüm konulu bir proje planlıyorum. Mart ayında başlamak istiyorum; İngilizce yazışabilen bir ilkokul öğretmeni arıyorum.'}})['doc']['id']
r2=S.post('doc/save',{'p':P,'coll':'requests','data':{'title':'Kalite etiketi başvurusunda müfredat bölümünü nasıl yazmalıyım?','topic':'kalite','level':'ilkokul','area':'Yabancı dil','body':'Projem bitti, başvuru formunda müfredat entegrasyonu kısmını nasıl anlatacağımı bilmiyorum.'}})['doc']['id']
r3=E.post('doc/save',{'p':P,'coll':'requests','data':{'title':'TwinSpace’te öğrenci hesabı nasıl açılır?','topic':'esep','level':'ilkokul','body':'Öğrencilerimi TwinSpace’e eklemek istiyorum ama menüyü bulamadım.'}})['doc']['id']
r4=Cn.post('doc/save',{'p':P,'coll':'requests','data':{'title':'Anaokulu için ortak e-kitap aracı önerisi','topic':'web2','level':'anaokulu','body':'Okuma bilmeyen öğrencilerle kullanılabilecek bir araç arıyorum.'}})['doc']['id']
M.post('request/claim',{'p':P,'id':r2}); M.post('doc/save',{'p':P,'coll':'replies','data':{'parent':'req:'+r2,'body':'Merhaba Selin Hocam, formda hangi derslerin hangi kazanımlarına değindiğinizi tek tek yazın. Yarın birlikte bakalım mı?'}})
S.post('doc/save',{'p':P,'coll':'replies','data':{'parent':'req:'+r2,'body':'Çok sevinirim, teşekkürler!'}})
Z.post('request/claim',{'p':P,'id':r4}); Z.post('request/solve',{'p':P,'id':r4})
M.post('request/claim',{'p':P,'id':r3}); M.post('request/solve',{'p':P,'id':r3})
a.post('doc/save',{'p':P,'coll':'announcements','data':{'kind':'etkinlik','title':'eTwinning Destek Ağı tanıtım toplantısı','body':'Pilot okullarımızın öğretmenleriyle platformu birlikte tanıyacağız.','date':'2026-12-18','time':'15:30','place':'Yenimahalle İlçe MEM toplantı salonu','pinned':True,'notify':True}})
a.post('doc/save',{'p':P,'coll':'announcements','data':{'kind':'duyuru','title':'Pilot uygulama anaokulu ve ilkokullarla başladı','body':'Destek talebi açmak için Pano’daki “Destek iste” düğmesini kullanabilirsiniz.','pinned':False}})
E.post('doc/save',{'p':P,'coll':'posts','data':{'title':'Masal Köprüsü','level':'ilkokul','area':'Türkçe','body':'Dört ülkeden öğrencilerle ortak bir masal kitabı yazdık. Her okul bir bölümü yazıp çizdi.','link':'https://example.com/masal'}})
rows=[{'name':'Istituto Comprensivo Roma 12','city':'Roma','web':'www.icroma12.edu.it','email':'rmic12@istruzione.it'},{'name':'Scuola Primaria Garibaldi','city':'Milano','web':'scuolagaribaldi.it','email':'info@garibaldi.it'},{'name':'IC Firenze Nord','city':'Firenze','email':'fiic1@istruzione.it'},{'name':'Szkoła Podstawowa nr 5','country':'Polonya','city':'Kraków','email':'sp5@krakow.pl'},{'name':'Escola Básica do Sol','country':'Portekiz','city':'Porto','email':'geral@ebsol.pt'},{'name':'Colegio San José','country':'İspanya','city':'Valencia','email':'info@sanjose.es','level':'ilkokul'}]
print(a.post('partners/import',{'p':P,'rows':rows,'country':'İtalya','level':'ilkokul'}))
print('seeded')
