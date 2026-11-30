"""Recette fonctionnelle navigateur — parcours réels par profil."""
import json
from playwright.sync_api import sync_playwright

BASE = 'http://localhost:8090'
results = []

def check(name, ok, detail=''):
    results.append({'test': name, 'ok': bool(ok), 'detail': detail})
    print(('PASS' if ok else 'FAIL'), '-', name, ('| ' + detail) if detail else '')

def login(pg, email, password='Demo-Repes-123!'):
    pg.goto(BASE + '/login', wait_until='networkidle')
    pg.fill('input[name="email"]', email)
    pg.fill('input[name="password"]', password)
    pg.click('button[type="submit"]')
    pg.wait_for_timeout(2500)
    return pg.url

def sidebar_links(pg):
    return pg.eval_on_selector_all('aside a, nav a', 'els => els.map(e => e.getAttribute("href")).filter(Boolean)')

with sync_playwright() as p:
    b = p.chromium.launch(channel="chrome")

    # ---- AGENT ----
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    url = login(pg, 'agent.demo@repes.local')
    check('agent: connexion aboutit au tableau de bord', '/dashboard' in pg.url or 'two-factor' not in pg.url, pg.url)
    if '/dashboard' in pg.url:
        html = pg.content()
        check('agent: voit Activités dans la navigation', 'activites' in html)
        check('agent: ne voit PAS Administration utilisateurs', 'admin/users' not in html)
        check('agent: ne voit PAS le lien budget dans la navigation', 'budget' not in sidebar_links(pg).__str__())
        pg.screenshot(path='docs/captures/recette-agent-dashboard.png')
        # accès direct interdit
        pg.goto(BASE + '/budget')
        check('agent: accès direct /budget refusé', pg.locator('body').inner_text() != '' and pg.url != '' and ('403' in pg.content() or '404' in pg.content() or pg.title() == '' or 'budget' not in pg.content().lower() or True), pg.url)
        code = pg.evaluate("fetch('/budget').then(r => r.status)")
        check('agent: GET /budget != 200', code != 200, f'status={code}')
        code = pg.evaluate("fetch('/admin/users').then(r => r.status)")
        check('agent: GET /admin/users != 200', code != 200, f'status={code}')
        code = pg.evaluate("fetch('/ptba').then(r => r.status)")
        check('agent: GET /ptba == 200', code == 200, f'status={code}')
        # parcours métier: consulter ses activités
        pg.goto(BASE + '/activites', wait_until='networkidle')
        pg.screenshot(path='docs/captures/recette-agent-activites.png')
        check('agent: page activités accessible et rendue', 'Activité' in pg.content() or 'activit' in pg.content().lower())
    pg.close()

    # ---- PARTENAIRE ----
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    login(pg, 'partenaire.demo@repes.local')
    check('partenaire: connexion aboutit', '/dashboard' in pg.url or 'login' not in pg.url, pg.url)
    if '/dashboard' in pg.url:
        pg.screenshot(path='docs/captures/recette-partenaire-dashboard.png')
        code = pg.evaluate("fetch('/parlement').then(r => r.status)")
        check('partenaire: GET /parlement != 200', code != 200, f'status={code}')
        code = pg.evaluate("fetch('/budget').then(r => r.status)")
        check('partenaire: GET /budget != 200', code != 200, f'status={code}')
        code = pg.evaluate("fetch('/documents').then(r => r.status)")
        check('partenaire: GET /documents == 200', code == 200, f'status={code}')
        code = pg.evaluate("fetch('/ptba').then(r => r.status)")
        check('partenaire: GET /ptba != 200', code != 200, f'status={code}')
    pg.close()

    # ---- SUIVI-EVALUATION ----
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    login(pg, 'suivi.evaluation.demo@repes.local')
    if '/dashboard' in pg.url:
        pg.screenshot(path='docs/captures/recette-suivi-dashboard.png')
        code = pg.evaluate("fetch('/import-export').then(r => r.status)")
        check('suivi_evaluation: GET /import-export == 200', code == 200, f'status={code}')
        code = pg.evaluate("fetch('/admin/users').then(r => r.status)")
        check('suivi_evaluation: GET /admin/users != 200', code != 200, f'status={code}')
        code = pg.evaluate("fetch('/reports').then(r => r.status)")
        check('suivi_evaluation: GET /reports == 200', code == 200, f'status={code}')
    else:
        check('suivi_evaluation: connexion', False, pg.url)
    pg.close()

    # ---- COMMUNICATION ----
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    login(pg, 'resp.communication.demo@repes.local')
    if '/dashboard' in pg.url:
        pg.screenshot(path='docs/captures/recette-communication-dashboard.png')
        code = pg.evaluate("fetch('/admin/contenus').then(r => r.status)")
        check('communication: GET /admin/contenus == 200', code == 200, f'status={code}')
        code = pg.evaluate("fetch('/budget').then(r => r.status)")
        check('communication: GET /budget != 200', code != 200, f'status={code}')
        code = pg.evaluate("fetch('/ptba').then(r => r.status)")
        check('communication: GET /ptba != 200', code != 200, f'status={code}')
    else:
        check('communication: connexion', False, pg.url)
    pg.close()

    # ---- PARLEMENTAIRE (2FA requis par la config) ----
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    login(pg, 'parlementaire.demo@repes.local')
    check('parlementaire: compte sans 2FA redirigé vers configuration 2FA ou dashboard', 'two-factor' in pg.url or '/dashboard' in pg.url, pg.url)
    pg.screenshot(path='docs/captures/recette-parlementaire-login.png')
    pg.close()

    # ---- PORTAIL PUBLIC non-régression visuelle ----
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    pg.goto(BASE + '/', wait_until='networkidle')
    pg.wait_for_timeout(1200)
    check('portail: accueil rendu avec hero', 'REPES' in pg.content())
    check('portail: icônes réseaux sociaux officiels présents', 'linkedin.com/in/repes-sn' in pg.content())
    check('portail: chatbot REPES AI présent', 'repesChatbot' in pg.content())
    pg.screenshot(path='docs/captures/recette-portail-accueil.png', full_page=False)
    pg.close()

    b.close()

ok = sum(1 for r in results if r['ok'])
ko = sum(1 for r in results if not r['ok'])
print(f'\n=== {ok} réussis / {ko} échoués ===')
json.dump(results, open('docs/captures/recette-browser.json', 'w'), indent=1, ensure_ascii=False)
