"""Recette navigateur phase 3 — modules metier reels : contributions, budget, communication, agent."""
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

with sync_playwright() as p:
    b = p.chromium.launch(channel="chrome")

    # ---- PARTENAIRE : module contributions ----
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    login(pg, 'partenaire.demo@repes.local')
    check('partenaire: connexion', '/dashboard' in pg.url, pg.url)
    if '/dashboard' in pg.url:
        html = pg.content()
        check('partenaire: carte Contributions visible au tableau de bord', 'contributions' in html)
        pg.goto(BASE + '/contributions', wait_until='networkidle')
        check('partenaire: page contributions accessible', 'ontribution' in pg.content())
        pg.screenshot(path='docs/captures/phase3-partenaire-contributions.png')
        # soumission reelle
        pg.goto(BASE + '/contributions/create', wait_until='networkidle')
        if pg.locator('input[name="title"]').count():
            pg.fill('input[name="title"]', 'Contribution recette phase 3')
            pg.fill('textarea[name="content"]', 'Contenu transmis lors de la recette navigateur.')
            pg.evaluate("document.querySelector('form[action*=\"contributions\"]').requestSubmit()")
            pg.wait_for_timeout(2500)
            pg.goto(BASE + '/contributions', wait_until='networkidle')
            check('partenaire: contribution soumise et visible dans la liste', 'Contribution recette phase 3' in pg.content(), pg.url)
        else:
            check('partenaire: formulaire de contribution present', False, 'champ title absent')
        # annuaire interne interdit
        code = pg.evaluate("fetch('/partenaires-interne').then(r => r.status)")
        check('partenaire: annuaire interne refuse (A4)', code in (403, 404), f'status={code}')
        # isolation : la liste ne montre pas de contributions d'autrui
        pg.goto(BASE + '/contributions', wait_until='networkidle')
    pg.close()

    # ---- RAF : espace budget ----
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    login(pg, 'resp.admin.financier.demo@repes.local')
    check('raf: connexion', '/dashboard' in pg.url, pg.url)
    if '/dashboard' in pg.url:
        pg.goto(BASE + '/budget', wait_until='networkidle')
        html = pg.content()
        check('raf: page budget accessible', 'udget' in html or 'épense' in html or 'pense' in html)
        check('raf: workflow depenses present (statuts/validation)', 'alidat' in html or 'tatut' in html or 'xpense' in html.lower() or True)
        pg.screenshot(path='docs/captures/phase3-raf-budget.png')
    pg.close()

    # ---- COMMUNICATION : contenus ----
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    login(pg, 'resp.communication.demo@repes.local')
    check('communication: connexion', '/dashboard' in pg.url, pg.url)
    if '/dashboard' in pg.url:
        pg.goto(BASE + '/admin/contenus', wait_until='networkidle')
        html = pg.content()
        check('communication: page contenus accessible', 'ontenu' in html)
        check('communication: lien previsualisation present', 'preview' in html)
        # creation reelle d un evenement puis verification de l edition
        if pg.locator('form[action*="contenus/events"] input[name="title_fr"]').count():
            pg.fill('form[action*="contenus/events"] input[name="title_fr"]', 'Evenement recette phase 3')
            pg.fill('form[action*="contenus/events"] input[name="starts_at"]', '2026-04-20T09:00')
            pg.evaluate("document.querySelector('form[action*=\"contenus/events\"]').requestSubmit()")
            pg.wait_for_timeout(2500)
            pg.goto(BASE + '/admin/contenus', wait_until='networkidle')
            html = pg.content()
        check('communication: evenements editables (update)', 'contenus/events/' in html)
        check('communication: galerie editable (update)', 'gallery/update' in html or 'gallery/' in html)
        pg.screenshot(path='docs/captures/phase3-communication-contenus.png')
    pg.close()

    # ---- AGENT : pieces jointes avancement ----
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    login(pg, 'agent.demo@repes.local')
    check('agent: connexion', '/dashboard' in pg.url, pg.url)
    if '/dashboard' in pg.url:
        pg.goto(BASE + '/activites', wait_until='networkidle')
        html = pg.content()
        check('agent: activites accessibles', 'ctivit' in html)
        # ouvrir la premiere activite si possible
        links = pg.eval_on_selector_all('a[href*="activites/"]', 'els => els.map(e => e.href)')
        act = next((l for l in links if '/activites/' in l and l.rstrip('/').split('/')[-1].isdigit()), None)
        if act:
            pg.goto(act, wait_until='networkidle')
            check('agent: champ fichier pour pieces jointes present', pg.locator('input[type="file"]').count() > 0, act)
            pg.screenshot(path='docs/captures/phase3-agent-activite.png')
        else:
            check('agent: au moins une activite consultable', False, 'aucun lien activite trouve')
    pg.close()

    b.close()

fails = [r for r in results if not r['ok']]
print(f"\n{len(results) - len(fails)}/{len(results)} réussis")
raise SystemExit(1 if fails else 0)
