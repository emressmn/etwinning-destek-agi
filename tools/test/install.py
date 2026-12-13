import requests, re, sys
B='http://localhost:8081'
s=requests.Session()
r=s.get(B+'/kurulum.php'); csrf=re.search(r'name="csrf" value="([a-f0-9]+)"',r.text).group(1)
data=dict(csrf=csrf, site_name='eTwinning Destek Ağı', site_url='http://localhost:8081', db_host='localhost', db_name='etd_test', db_user='etd', db_pass='etdtest', db_prefix='etd_',
 admin_name='Ayşe Yönetici', admin_email='admin@test.local', admin_school='Yenimahalle İlçe MEM', admin_pass='Yonetici-2026!', admin_pass2='Yonetici-2026!')
r=s.post(B+'/kurulum.php', data=data)
print(r.status_code, 'tamamlandı' in r.text, re.findall(r'<li>(.*?)</li>', r.text)[:5])
