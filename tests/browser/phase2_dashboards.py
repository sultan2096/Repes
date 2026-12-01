# -*- coding: utf-8 -*-
"""Phase 2 — vérification navigateur des 9 tableaux de bord métier + pages d'erreur."""
import hmac, hashlib, struct, time, base64, json
from playwright.sync_api import sync_playwright

BASE = 'http://localhost:8090'
SECRET = 'JBSWY3DPEHPK3PXP'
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

def login(pg, email, needs_2fa):
    pg.goto(BASE + '/login', wait_until='networkidle')
    pg.fill('input[name="email"]', email)
    pg.fill('input[name="password"]', 'Demo-Repes-123!')
    pg.click('button[type="submit"]')
    pg.wait_for_timeout(2200)
    if 'two-factor-challenge' in pg.url and needs_2fa:
        pg.fill('input[name="code"]', totp_now(SECRET))
        pg.click('button[type="submit"]')
        pg.wait_for_timeout(2500)
    return '/dashboard' in pg.url, pg.url

# (email, rôle, 2fa, marqueur métier attendu dans le HTML — traduction FR)
PROFILES = [
    ('admin.demo@repes.local', 'super-admin', True, 'Utilisateurs par rôle'),
    ('admin.repes.demo@repes.local', 'admin-repes', True, 'Progression opérationnelle'),
    ('coordinateur.demo@repes.local', 'coordinateur', True, 'Frise chronologique'),
    ('suivi.evaluation.demo@repes.local', 'suivi-evaluation', False, 'Indicateurs de performance'),
    ('resp.admin.financier.demo@repes.local', 'raf', False, 'Consommation budgétaire'),
    ('resp.communication.demo@repes.local', 'communication', False, 'Calendrier éditorial'),
    ('agent.demo@repes.local', 'agent', False, 'Mes activités assignées'),
    ('parlementaire.demo@repes.local', 'parlementaire', True, 'Bibliothèque parlementaire'),
    ('partenaire.demo@repes.local', 'partenaire', False, 'Documents accessibles'),
]

# Marqueurs qui NE doivent PAS apparaître dans le tableau d'un autre profil
CROSS = {
    'super-admin': ['Bibliothèque parlementaire', 'Frise chronologique'],
    'agent': ['Utilisateurs par rôle', 'Consommation budgétaire par activité', 'Calendrier éditorial'],
    'raf': ['Frise chronologique', 'Calendrier éditorial'],
    'partenaire': ['Utilisateurs par rôle', 'Validations en attente'],
}

with sync_playwright() as p:
    b = p.chromium.launch(channel='chrome')
    for email, label, needs_2fa, marker in PROFILES:
        pg = b.new_page(viewport={'width': 1440, 'height': 1000})
        ok, url = login(pg, email, needs_2fa)
        check(label + ': connexion', ok, url)
        if not ok:
            pg.close()
            continue
        pg.goto(BASE + '/dashboard', wait_until='networkidle')
        pg.wait_for_timeout(1200)
        html = pg.content()
        check(label + ': marqueur métier présent', marker in html, marker)
        # aucune clé de traduction brute ne fuit
        check(label + ': pas de clé brute', 'repes.dashboard.' not in html)
        # pas d'erreur PHP visible
        check(label + ': pas d\'erreur visible', 'Fatal error' not in html and 'Exception' not in html.split('<body')[-1][:500])
        absent = all(m not in html for m in CROSS.get(label, []))
        check(label + ': cloisonnement visuel', absent, '; '.join(CROSS.get(label, [])) or 'n/a')
        pg.screenshot(path='docs/captures/phase2-dashboard-' + label + '.png', full_page=True)
        # test responsive mobile
        pg2 = b.new_page(viewport={'width': 390, 'height': 844})
        pg2.goto(BASE + '/login', wait_until='networkidle')
        pg2.fill('input[name="email"]', email)
        pg2.fill('input[name="password"]', 'Demo-Repes-123!')
        pg2.click('button[type="submit"]')
        pg2.wait_for_timeout(2200)
        if 'two-factor-challenge' in pg2.url and needs_2fa:
            pg2.fill('input[name="code"]', totp_now(SECRET))
            pg2.click('button[type="submit"]')
            pg2.wait_for_timeout(2500)
        pg2.goto(BASE + '/dashboard', wait_until='networkidle')
        pg2.wait_for_timeout(800)
        overflow = pg2.evaluate('document.documentElement.scrollWidth > document.documentElement.clientWidth + 5')
        check(label + ': responsive mobile (pas de débordement)', not overflow)
        if label in ('coordinateur', 'raf', 'agent'):
            pg2.screenshot(path='docs/captures/phase2-mobile-' + label + '.png', full_page=True)
        pg.close()
        pg2.close()

    # Pages d'erreur — 404 publique
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    pg.goto(BASE + '/page-inexistante-recette', wait_until='networkidle')
    html404 = pg.content()
    check('404: page personnalisée', 'REPES DIGITAL' in html404)
    check('404: pas de fuite technique', '/var/www' not in html404 and 'stack trace' not in html404.lower())
    pg.screenshot(path='docs/captures/phase2-erreur-404.png')
    pg.close()

    # 403 avec agent connecté
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    ok, url = login(pg, 'agent.demo@repes.local', False)
    resp = pg.goto(BASE + '/admin/users', wait_until='networkidle')
    html403 = pg.content()
    if resp and resp.status == 403:
        check('403: page personnalisée', 'REPES DIGITAL' in html403)
        check('403: pas de fuite technique', '/var/www' not in html403 and 'SELECT' not in html403)
        check('403: lien retour présent', 'dashboard' in html403.lower() or 'accueil' in html403.lower())
        pg.screenshot(path='docs/captures/phase2-erreur-403.png')
    else:
        check('403: statut', False, 'statut ' + str(resp.status if resp else '?'))
    pg.close()
    b.close()

total = len(results)
passed = sum(1 for r in results if r['ok'])
print()
print('TOTAL:', str(passed) + '/' + str(total), 'réussis')
open('docs/captures/phase2-results.json', 'w', encoding='utf-8').write(json.dumps(results, ensure_ascii=False, indent=2))
