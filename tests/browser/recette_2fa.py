import json, os, hmac, hashlib, struct, time, base64
from playwright.sync_api import sync_playwright

BASE = 'http://localhost:8090'
results = []

def check(name, ok, detail=''):
    results.append({'test': name, 'ok': bool(ok), 'detail': detail})
    print(('PASS' if ok else 'FAIL'), '-', name, ('| ' + detail) if detail else '')

def totp_now(secret):
    key = base64.b32decode(secret.upper() + "=" * ((8 - len(secret) % 8) % 8))
    counter = int(time.time()) // 30
    msg = struct.pack(">Q", counter)
    digest = hmac.new(key, msg, hashlib.sha1).digest()
    offset = digest[-1] & 0x0F
    code = (struct.unpack(">I", digest[offset:offset+4])[0] & 0x7FFFFFFF) % 1000000
    return str(code).zfill(6)

def login_2fa(pg, email, secret):
    pg.goto(BASE + '/login', wait_until='networkidle')
    pg.fill('input[name="email"]', email)
    pg.fill('input[name="password"]', 'Demo-Repes-123!')
    pg.click('button[type="submit"]')
    pg.wait_for_timeout(2000)
    if 'two-factor-challenge' in pg.url:
        pg.fill('input[name="code"]', totp_now(secret))
        pg.click('button[type="submit"]')
        pg.wait_for_timeout(2500)
    return '/dashboard' in pg.url, pg.url

with sync_playwright() as p:
    b = p.chromium.launch(channel='chrome')
    for email, label, secret_env, expectations in [
        ('coordinateur.demo@repes.local', 'coordinateur', 'COORD_SECRET', {
            '/ptba': 200, '/budget': 200, '/ai': 200, '/meetings': 200, '/parlement': 200,
            '/admin/users': 'refuse', '/import-export': 'refuse',
        }),
        ('parlementaire.demo@repes.local', 'parlementaire', 'PARL_SECRET', {
            '/parlement': 200, '/documents': 200, '/reports': 200,
            '/ptba': 'refuse', '/budget': 'refuse', '/meetings': 'refuse', '/admin/users': 'refuse',
        }),
        ('resp.admin.financier.demo@repes.local', 'raf', 'RAF_SECRET', {
            '/budget': 200, '/ptba': 200, '/documents': 200,
            '/admin/users': 'refuse', '/admin/contenus': 'refuse', '/parlement': 'refuse', '/meetings': 'refuse',
        }),
        ('admin.demo@repes.local', 'super_admin', 'SUPER_SECRET', {
            '/admin/users': 200, '/admin/contenus': 200, '/ptba': 200, '/budget': 200, '/import-export': 200,
        }),
    ]:
        pg = b.new_page(viewport={'width': 1440, 'height': 900})
        ok, url = login_2fa(pg, email, os.environ[secret_env])
        check(label + ': connexion 2FA complete', ok, url)
        if ok:
            pg.wait_for_timeout(800)
            pg.screenshot(path='docs/captures/recette-' + label + '-dashboard.png')
            html = pg.content().lower()
            for uri, expected in expectations.items():
                code = pg.evaluate("fetch('" + uri + "').then(r => r.status)")
                if expected == 'refuse':
                    check(label + ': GET ' + uri + ' refuse', code != 200, 'status=' + str(code))
                else:
                    check(label + ': GET ' + uri + ' == 200', code == 200, 'status=' + str(code))
            check(label + ': sidebar sans admin/users', 'admin/users' not in html)
        pg.close()
    b.close()

ok = sum(1 for r in results if r['ok'])
ko = sum(1 for r in results if not r['ok'])
print('=== ' + str(ok) + ' reussis / ' + str(ko) + ' echoues ===')
json.dump(results, open('docs/captures/recette-browser-2fa.json', 'w'), indent=1, ensure_ascii=False)
