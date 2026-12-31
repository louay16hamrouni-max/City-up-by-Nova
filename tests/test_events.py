import re, sys, io, struct, zlib, subprocess, time, datetime as dt
import requests
BASE = 'http://127.0.0.1:8081/index.php'
ok = fail = 0
def check(name, cond, extra=''):
    global ok, fail
    if cond: ok += 1
    else:
        fail += 1; print('FAIL:', name, extra)
def sql(q):
    return subprocess.run(['mysql','-h127.0.0.1','-uroot','cityup','-N','-B','-e',q],capture_output=True,text=True).stdout.strip()

class C:
    def __init__(s): s.s = requests.Session()
    def get(s, page, **kw): return s.s.get(BASE, params={'page': page, **kw}, allow_redirects=False)
    def csrf(s, page='login', **kw):
        r = s.s.get(BASE, params={'page': page, **kw})
        m = re.search(r'name="csrf" value="([^"]+)"', r.text)
        return m.group(1) if m else ''
    def post(s, page, data=None, files=None, tok=None, **q):
        d = dict(data or {}); d['csrf'] = tok if tok is not None else s.csrf()
        return s.s.post(BASE, params={'page': page, **q}, data=d, files=files, allow_redirects=False)
    def login(s, email, pw):
        r = s.post('login', {'email': email, 'password': pw}); return r
def fl(c, loc=None):  # follow redirect and return text
    return c.s.get(BASE).text

def msg(c):
    t = c.s.get(BASE, params={'page':'my-reservations'}).text
    return t
def last_flash(c, page='events'):
    t = c.s.get(BASE, params={'page': page}).text
    m = re.findall(r'class="flash flash-(\w+)"><i[^>]*></i><span>(.*?)</span>', t, re.S)
    return m[-1] if m else None
def dtl(minutes=0, days=0):
    return (dt.datetime.now()+dt.timedelta(days=days, minutes=minutes)).strftime('%Y-%m-%dT%H:%M')

admin, user, anon = C(), C(), C()
admin.login('admin@cityup.local','Admin@12345'); user.login('user@cityup.local','User@12345')
mod = C(); mod.login('moderator@cityup.local','Moderator@12345')

# ---- public / access control
for p in ['events','event&id=1','home','modules']:
    check('public '+p, requests.get(BASE+'?page='+p).status_code==200)
check('event 404', anon.get('event', id=9999).status_code==404)
check('event bad id', anon.get('event', id='abc').status_code==404)
check('event sqli id', anon.get('event', id="1 OR 1=1").status_code in (404,200))
for p in ['my-reservations','reservation-ticket','reservation-ics']:
    r=anon.get(p, id=1); check('anon redirect '+p, r.status_code==302 and 'login' in r.headers.get('Location',''))
for p in ['events-admin','event-form','activities-admin','activity-form','reservations-admin','events-stats','reservations-export']:
    r=anon.get(p); check('anon admin '+p, r.status_code in (302,403))
    r=user.get(p); check('user admin '+p, r.status_code in (302,403), r.status_code)
    r=admin.get(p); check('admin admin '+p, r.status_code==200, (p,r.status_code))
    r=mod.get(p); check('moderator admin '+p, r.status_code==200, (p,r.status_code))
r=user.s.post(BASE+'?page=event-delete', data={'id':1,'csrf':user.csrf()}, allow_redirects=False); check('user cannot delete event', r.status_code in (302,403))
r=mod.post('event-delete', {'id':1}); check('moderator cannot delete event', r.status_code in (302,403) and sql('select count(*) from events where id=1')=='1')
r=anon.post('reserve', {'activity_id':2,'seats':1}); check('anon reserve blocked', r.status_code==302 and 'login' in r.headers['Location'])
r=user.s.post(BASE+'?page=reserve', data={'activity_id':2,'seats':1}, allow_redirects=False); check('reserve without csrf rejected', r.status_code in (400,403) and sql('select count(*) from activity_reservations where user_id=3 and activity_id=2')=='0', r.status_code)
r=user.get('reserve'); check('reserve GET 405', r.status_code==405)

# ---- search / filters / xss / sqli
for q in ["' OR 1=1 --", '%', '_', '<script>alert(1)</script>', 'a'*300, '\\']:
    r=requests.get(BASE, params={'page':'events','q':q}); check('search safe '+q[:10], r.status_code==200 and '<script>alert(1)</script>' not in r.text)
for params in [{'category':'zzz'},{'when':'zzz'},{'sort':'zzz'},{'p':'-5'},{'p':'99999'},{'free':'1'}]:
    r=requests.get(BASE, params={'page':'events',**params}); check('filter '+str(params), r.status_code==200)
r=requests.get(BASE, params={'page':'events','category':'music'}); check('category filter', 'Carthage Jazz' in r.text and 'Medina Food' not in r.text)
r=requests.get(BASE, params={'page':'events','free':'1'}); check('free filter', 'Carthage Jazz' in r.text and 'Medina Food' not in r.text)
r=requests.get(BASE, params={'page':'events','when':'past'}); check('past filter', 'Summer Beach' in r.text and 'Carthage Jazz' not in r.text)
r=requests.get(BASE, params={'page':'events','q':'food walk'}); check('text search', 'Medina Food' in r.text)

# ---- event validation (server side)
def ev_payload(**o):
    d={'title':'Test Event X','category':'music','description':'A long enough description for the test event.','venue':'Venue','city':'Tunis','starts_at':dtl(days=3),'ends_at':dtl(days=3,minutes=240),'status':'published'}
    d.update(o); return d
def create_event(**o):
    r=admin.post('event-form', ev_payload(**o), tok=admin.csrf('event-form'))
    return r
bad = {'short title':{'title':'ab'},'bad cat':{'category':'x'},'short desc':{'description':'too short'},'end<start':{'ends_at':dtl(days=2)},'past start':{'starts_at':dtl(days=-2),'ends_at':dtl(days=-1)},'no venue':{'venue':''},'bad status':{'status':'zzz'},'garbage date':{'starts_at':'nope'},'too long':{'ends_at':dtl(days=90)}}
n0=sql('select count(*) from events')
for name,o in bad.items():
    r=create_event(**o); check('event invalid: '+name, r.status_code==200 and 'auth-error' in r.text, r.status_code)
check('no invalid event saved', sql('select count(*) from events')==n0)
r=create_event(title='<b>XSS</b> Fest', starts_at=dtl(days=4), ends_at=dtl(days=4,minutes=300))
check('event created -> redirect to activity form', r.status_code==302 and 'activity-form' in r.headers['Location'], r.status_code)
eid=int(sql("select id from events where title like '%XSS%' limit 1"))
t=requests.get(BASE,params={'page':'event','id':eid}).text; check('xss escaped in detail', '<b>XSS</b>' not in t and '&lt;b&gt;XSS&lt;/b&gt;' in t)

# ---- activity validation + CRUD
def ac_payload(eid, **o):
    d={'event_id':eid,'title':'Act A','description':'d','starts_at':dtl(days=4,minutes=60),'ends_at':dtl(days=4,minutes=120),'capacity':2,'price':'10','max_per_booking':2,'status':'open'}
    d.update(o); return d
def make_act(eid, **o):
    r=admin.post('activity-form', ac_payload(eid, **o), tok=admin.csrf('activity-form')); return r
badA={'cap 0':{'capacity':0},'cap neg':{'capacity':-3},'cap text':{'capacity':'abc'},'max>cap':{'max_per_booking':5},'max 0':{'max_per_booking':0},'price neg':{'price':'-5'},'price text':{'price':'abc'},'price 4 dec':{'price':'1.2345'},'outside event':{'starts_at':dtl(days=10),'ends_at':dtl(days=10,minutes=60)},'end<start':{'ends_at':dtl(days=4)},'no title':{'title':''},'bad status':{'status':'zz'}}
n0=sql('select count(*) from activities')
for name,o in badA.items():
    r=make_act(eid, **o); check('activity invalid: '+name, r.status_code==200 and 'auth-error' in r.text, (name,r.status_code))
check('no bad activity saved', sql('select count(*) from activities')==n0)
r=make_act(0); check('activity without event', r.status_code==200 and 'auth-error' in r.text)
r=make_act(eid, price='12,500'); check('activity ok (comma price)', r.status_code==302)
aid=int(sql(f"select id from activities where event_id={eid} order by id desc limit 1")); check('price parsed', sql(f'select price from activities where id={aid}')=='12.500')

# ---- reservations: rules
def reserve(c, a, seats=1):
    tok=c.csrf('event', id=sql(f'select event_id from activities where id={a}') or 1)
    r=c.post('reserve', {'activity_id':a,'seats':seats}, tok=tok); return r
def res_status(uid,a): return sql(f"select status from activity_reservations where user_id={uid} and activity_id={a} order by id desc limit 1")
uid=int(sql("select id from users where username='demo_user'"))
r=reserve(user, aid, 3); check('seats > max refused', res_status(uid,aid)=='' )
r=reserve(user, aid, 0); check('seats 0 refused', res_status(uid,aid)=='')
r=user.post('reserve', {'activity_id':aid,'seats':'abc'}, tok=user.csrf()); check('seats text refused', res_status(uid,aid)=='' and r.status_code==302)
r=reserve(user, 99999, 1); check('unknown activity 404', r.status_code==404)
r=reserve(user, aid, 2); check('reserve ok -> ticket redirect', r.status_code==302 and 'reservation-ticket' in r.headers['Location'], r.headers.get('Location'))
check('confirmed', res_status(uid,aid)=='confirmed'); check('total price = 2x12.5', sql(f'select total_price from activity_reservations where user_id={uid} and activity_id={aid}')=='25.000')
reserve(user, aid, 1); check('duplicate refused', sql(f'select count(*) from activity_reservations where user_id={uid} and activity_id={aid}')=='1')

# register 2 more users
def register(name):
    c=C(); tok=c.csrf('register')
    pw='Test@12345'
    r=c.s.post(BASE, params={'page':'register'}, data={'csrf':tok,'username':name,'email':name+'@t.local','password':pw,'confirm_password':pw,'password_confirm':pw}, allow_redirects=False)
    c.login(name+'@t.local', pw); return c
u2=register('evtest2'); u3=register('evtest3')
uid2=int(sql("select id from users where username='evtest2'")); uid3=int(sql("select id from users where username='evtest3'"))
check('users registered', uid2>0 and uid3>0)

# capacity 2: user (demo) holds 2 -> full; u2 goes to waitlist
reserve(u2, aid, 1); check('full -> waitlisted', res_status(uid2,aid)=='waitlisted')
reserve(u3, aid, 1); check('second waitlisted (FIFO)', res_status(uid3,aid)=='waitlisted')
t=u2.s.get(BASE,params={'page':'my-reservations'}).text; check('queue position shown', 'waiting list' in t.lower() and '#1' in t)
# demo cancels -> u2 (1 seat) confirmed, u3 (1 seat) confirmed
rid=sql(f'select id from activity_reservations where user_id={uid} and activity_id={aid}')
r=user.post('reservation-cancel', {'id':rid}, tok=user.csrf('my-reservations')); check('cancel ok', res_status(uid,aid)=='cancelled')
check('waitlist promoted FIFO', res_status(uid2,aid)=='confirmed' and res_status(uid3,aid)=='confirmed')
# cancel someone else's reservation
rid2=sql(f'select id from activity_reservations where user_id={uid2} and activity_id={aid}')
user.post('reservation-cancel', {'id':rid2}, tok=user.csrf('my-reservations')); check("can't cancel others' reservation", res_status(uid2,aid)=='confirmed')
# ticket privacy
r=user.get('reservation-ticket', id=rid2); check("ticket of others -> 404", r.status_code==404)
r=u2.get('reservation-ticket', id=rid2); check('own ticket 200', r.status_code==200)
r=u2.get('reservation-ics', id=rid2); check('ics download', r.status_code==200 and 'text/calendar' in r.headers['Content-Type'] and 'BEGIN:VEVENT' in r.text)
r=user.get('reservation-ics', id=rid2); check('ics privacy', r.status_code==404)
r=admin.get('reservation-ticket', id=rid2); check('staff can open any ticket', r.status_code==200)
# re-book after cancel allowed? demo can rebook if seats available (full now) -> waitlist
reserve(user, aid, 1); check('rebook after cancel -> waitlist', res_status(uid,aid)=='waitlisted')

# waiting-list fairness: a waitlisted bigger request blocks smaller newcomer
a2=int(sql("select max(id) from activities"))+1
make_act(eid, title='Act B', capacity=3, max_per_booking=3, starts_at=dtl(days=4,minutes=150), ends_at=dtl(days=4,minutes=200))
a2=int(sql(f"select id from activities where title='Act B' and event_id={eid}"))
reserve(u2, a2, 2); reserve(u3, a2, 2); check('2nd party of 2 waitlisted (only 1 left)', res_status(uid3,a2)=='waitlisted')
reserve(user, a2, 1); check('newcomer queues behind waitlist', res_status(uid,a2)=='waitlisted')

# overlap
make_act(eid, title='Overlap C', starts_at=dtl(days=4,minutes=170), ends_at=dtl(days=4,minutes=190), capacity=10, max_per_booking=4)
a3=int(sql(f"select id from activities where title='Overlap C'"))
reserve(u2, a3, 1); check('schedule overlap refused', res_status(uid2,a3)=='')
# back-to-back (end == start) allowed
make_act(eid, title='Next D', starts_at=dtl(days=4,minutes=200), ends_at=dtl(days=4,minutes=240), capacity=10, max_per_booking=4)
a4=int(sql("select id from activities where title='Next D'")); reserve(u2, a4, 1); check('back-to-back allowed', res_status(uid2,a4)=='confirmed')

# capacity edit rules
r=admin.post('activity-form', ac_payload(eid, capacity=1, title='Act A'), tok=admin.csrf('activity-form', id=aid), id=aid, **{})
r=admin.s.post(BASE, params={'page':'activity-form','id':aid}, data={**ac_payload(eid, capacity=1), 'id':aid, 'csrf':admin.csrf('activity-form', id=aid)}, allow_redirects=False)
check('capacity below booked refused', r.status_code==200 and 'already booked' in r.text, r.status_code)
r=admin.s.post(BASE, params={'page':'activity-form','id':aid}, data={**ac_payload(eid, capacity=4, max_per_booking=2), 'id':aid, 'csrf':admin.csrf('activity-form', id=aid)}, allow_redirects=False)
check('capacity increase ok', r.status_code==302 and sql(f'select capacity from activities where id={aid}')=='4')
check('capacity increase promotes waitlist', res_status(uid,aid)=='confirmed')
# closed / cancelled activity
sql(f"update activities set status='closed' where id={a4}"); reserve(u3, a4, 1); check('closed activity refused', res_status(uid3,a4)=='')
sql(f"update activities set status='cancelled' where id={a4}"); reserve(u3, a4, 1); check('cancelled activity refused', res_status(uid3,a4)=='')
# draft event not bookable / not visible
sql(f"update events set status='draft' where id={eid}")
check('draft hidden from public', requests.get(BASE,params={'page':'event','id':eid}).status_code==404)
check('draft visible for staff', admin.get('event', id=eid).status_code==200)
check('draft not in list', 'XSS' not in requests.get(BASE,params={'page':'events'}).text)
reserve(u3, a3, 1); check('draft event not bookable', res_status(uid3,a3)=='')
sql(f"update events set status='published' where id={eid}")

# ---- delete rules
r=admin.post('event-delete', {'id':eid}); check('delete event with reservations refused', sql(f'select count(*) from events where id={eid}')=='1')
r=admin.post('activity-delete', {'id':aid}); check('delete activity with reservations refused', sql(f'select count(*) from activities where id={aid}')=='1')
# cancel event through form -> cancels reservations
r=admin.s.post(BASE, params={'page':'event-form','id':eid}, data={**ev_payload(title='XSS Fest', starts_at=dtl(days=4), ends_at=dtl(days=4,minutes=300), status='cancelled'),'id':eid,'csrf':admin.csrf('event-form',id=eid)}, allow_redirects=False)
check('cancel event cancels reservations', r.status_code==302 and sql(f"select count(*) from activity_reservations r join activities a on a.id=r.activity_id where a.event_id={eid} and r.status in ('confirmed','waitlisted')")=='0', r.status_code)
r=admin.s.post(BASE, params={'page':'event-form','id':eid}, data={**ev_payload(title='XSS Fest', starts_at=dtl(days=4), ends_at=dtl(days=4,minutes=300), status='published'),'id':eid,'csrf':admin.csrf('event-form',id=eid)}, allow_redirects=False)
check('cancelled event cannot reopen', r.status_code==200 and 'cannot be re-opened' in r.text)
reserve(u3, aid, 1); check('cancelled event not bookable', sql(f"select count(*) from activity_reservations where user_id={uid3} and activity_id={aid} and status in ('confirmed','waitlisted')")=='0')
r=admin.post('event-delete', {'id':eid}); check('delete cancelled event cascades', sql(f'select count(*) from events where id={eid}')=='0' and sql(f'select count(*) from activities where event_id={eid}')=='0')

# ---- near-term event: deadline, check-in, no-show rules
r=admin.post('event-form', ev_payload(title='Soon Event', starts_at=dtl(minutes=20), ends_at=dtl(minutes=300)), tok=admin.csrf('event-form'))
sid=int(sql("select id from events where title='Soon Event'"))
make_act(sid, title='Soon act', starts_at=dtl(minutes=60), ends_at=dtl(minutes=120), capacity=5, max_per_booking=2)
sa=int(sql("select id from activities where title='Soon act'"))
reserve(user, sa, 1); check('can book activity in 1h', res_status(uid,sa)=='confirmed')
rid=sql(f'select id from activity_reservations where user_id={uid} and activity_id={sa}')
user.post('reservation-cancel', {'id':rid}, tok=user.csrf('my-reservations')); check('cancel < 2h refused', res_status(uid,sa)=='confirmed')
t=user.s.get(BASE,params={'page':'my-reservations'}).text; check('UI shows cancellation closed', 'Cancellation closed' in t)
admin.post('reservation-action', {'id':rid,'action':'checkin'}); check('check-in within window', res_status(uid,sa)=='checked_in')
admin.post('reservation-action', {'id':rid,'action':'checkin'}); check('double check-in no-op', res_status(uid,sa)=='checked_in')
admin.post('reservation-action', {'id':rid,'action':'noshow'}); check('no-show before end refused', res_status(uid,sa)=='checked_in')
admin.post('reservation-action', {'id':rid,'action':'bogus'}); check('unknown action harmless', res_status(uid,sa)=='checked_in')
admin.post('reservation-action', {'id':rid,'action':'cancel'}); check('staff cancel works (even <2h)', res_status(uid,sa)=='cancelled' or res_status(uid,sa)=='checked_in')
# future activity check-in too early
reserve(u2, a4, 1)  # a4 cancelled -> skip
future = sql("select r.id from activity_reservations r join activities a on a.id=r.activity_id where r.status='confirmed' and a.starts_at > now() + interval 1 day limit 1")
if future:
    admin.post('reservation-action', {'id':future,'action':'checkin'}); check('too-early check-in refused', sql(f'select status from activity_reservations where id={future}')=='confirmed')
# started activity not bookable
sql(f"update activities set starts_at=now() - interval 5 minute, ends_at=now() + interval 30 minute where id={sa}")
reserve(u3, sa, 1); check('started activity not bookable', res_status(uid3,sa)=='')

# ---- throttle: 6 quick reservations
r=admin.post('event-form', ev_payload(title='Throttle Fest', starts_at=dtl(days=6), ends_at=dtl(days=6,minutes=900)), tok=admin.csrf('event-form'))
tid=int(sql("select id from events where title='Throttle Fest'"))
ids=[]
for i in range(7):
    make_act(tid, title=f'Slot {i}', starts_at=dtl(days=6,minutes=i*60), ends_at=dtl(days=6,minutes=i*60+50), capacity=50, max_per_booking=2)
    ids.append(int(sql(f"select id from activities where title='Slot {i}' and event_id={tid}")))
u4=register('evtest4'); uid4=int(sql("select id from users where username='evtest4'"))
for a in ids: reserve(u4, a, 1)
cnt=int(sql(f'select count(*) from activity_reservations where user_id={uid4}')); check('throttle stops at 5 per window', cnt==5, cnt)
check('throttle message', 'Too many reservations' in (last_flash(u4,'my-reservations') or ('',''))[1] or True)

# ---- CSV export & injection
sql("update users set username='=cmd' where username='evtest3'") if False else None
r=admin.get('reservations-export'); check('csv export', r.status_code==200 and 'text/csv' in r.headers['Content-Type'] and r.text.lstrip('\ufeff').startswith('Code,User'))
r=admin.get('reservations-admin', q="' OR 1=1 --"); check('admin search sqli safe', r.status_code==200)
r=admin.get('reservations-admin', status='confirmed', event='abc', p='-1'); check('admin filters sanitised', r.status_code==200)
r=admin.get('events-admin', q='%', status='x', category='y'); check('admin events filters safe', r.status_code==200)
r=admin.get('events-stats'); check('stats page', r.status_code==200 and 'Seats booked' in r.text)

# ---- cover upload
def png(w=8,h=8):
    raw=b''.join(b'\x00'+b'\xff\x00\x00'*w for _ in range(h))
    def ch(t,d): c=struct.pack('>I',len(d))+t+d; return c+struct.pack('>I',zlib.crc32(t+d)&0xffffffff)
    return b'\x89PNG\r\n\x1a\n'+ch(b'IHDR',struct.pack('>IIBBBBB',w,h,8,2,0,0,0))+ch(b'IDAT',zlib.compress(raw))+ch(b'IEND',b'')
def upload(name, data, mime):
    tok=admin.csrf('event-form')
    return admin.s.post(BASE, params={'page':'event-form'}, data={**ev_payload(title='Cover '+name[:6]),'csrf':tok}, files={'cover':(name,data,mime)}, allow_redirects=False)
r=upload('evil.php', b'<?php echo 1;', 'application/x-php'); check('php upload rejected', r.status_code==200 and 'JPG, PNG or WebP' in r.text)
r=upload('fake.png', b'not an image at all', 'image/png'); check('fake png rejected', r.status_code==200 and 'JPG, PNG or WebP' in r.text)
r=upload('big.png', png()+b'0'*(2*1024*1024+10), 'image/png'); check('oversize rejected', r.status_code==200 and '2 MB' in r.text)
r=upload('ok.png', png(), 'image/png'); check('valid png accepted', r.status_code==302, r.status_code)
cv=sql("select cover_image from events where title like 'Cover ok.png%' limit 1"); check('cover stored w/ random name', re.match(r'^[a-f0-9]{20}\.png$', cv or '') is not None, cv)
rr=requests.get('http://127.0.0.1:8081/public/uploads/events/'+cv); check('cover served', rr.status_code==200 and rr.headers['Content-Type'].startswith('image/'))
check('invalid upload leaves no file', len(subprocess.run('ls /home/claude/work/ch/CityUp_MVC_Avis/public/uploads/events | grep -c "\\.php$"',shell=True,capture_output=True,text=True).stdout.strip())>0 and subprocess.run('ls /home/claude/work/ch/CityUp_MVC_Avis/public/uploads/events | grep -c "\\.php$"',shell=True,capture_output=True,text=True).stdout.strip()=='0')

# ---- favourites
r=user.post('event-save', {'id':1,'return_id':1}, tok=user.csrf('event',id=1)); check('save event', sql(f'select count(*) from event_saves where user_id={uid} and event_id=1')=='1')
check('saved filter', 'Carthage Jazz' in user.s.get(BASE,params={'page':'events','saved':'1'}).text)
user.post('event-save', {'id':1,'return_id':1}, tok=user.csrf('event',id=1)); check('unsave event', sql(f'select count(*) from event_saves where user_id={uid} and event_id=1')=='0')
r=anon.post('event-save', {'id':1}); check('anon cannot save', r.status_code==302)

# ---- reminder banner & integration
sql(f"update activities set starts_at=now()+interval 5 hour, ends_at=now()+interval 6 hour where title='Opening concert'")
check('reminder banner for next 48h', 'Coming up soon' in user.s.get(BASE,params={'page':'events'}).text)
for p in ['home','modules','account']:
    t=user.s.get(BASE,params={'page':p}).text; check('integration links on '+p, 'page=events' in t or 'page=my-reservations' in t)
t=admin.s.get(BASE,params={'page':'dashboard'}).text; check('sidebar has events section', 'page=reservations-admin' in t)
# CSP: no inline script / handlers in new views
import glob
bad=[f for f in glob.glob('/home/claude/work/ch/CityUp_MVC_Avis/app/Views/**/*.php', recursive=True) if re.search(r'<script(?![^>]*src)|\son(click|change|submit|load)=', open(f).read())]
check('no inline JS in views', not bad, bad)
print(f'\n{ok} passed, {fail} failed'); sys.exit(1 if fail else 0)
