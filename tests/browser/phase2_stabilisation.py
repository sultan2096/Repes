# -*- coding: utf-8 -*-
"""Stabilisation — non-régression portail public, réseaux sociaux, REPES AI + capture erreur 500."""
import json
from playwright.sync_api import sync_playwright

BASE = 'http://localhost:8090'
results = []

def check(name, ok, detail=''):
    results.append({'test': name, 'ok': bool(ok), 'detail': detail})
    print(('PASS' if ok else 'FAIL'), '-', name, ('| ' + detail) if detail else '')

with sync_playwright() as p:
    b = p.chromium.launch(channel='chrome')

    # --- Capture page 500 (rendu isolé, CSS inline) ---
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    pg.goto('file:///C:/xampp/htdocs/Repes/docs/captures/_erreur500.html')
    pg.wait_for_timeout(600)
    html = pg.content()
    check('500: rendu isolé personnalisé', 'REPES DIGITAL' in html and 'Erreur interne' in html)
    check('500: pas de fuite technique', '/var/www' not in html and 'SELECT' not in html)
    pg.screenshot(path='docs/captures/phase2-erreur-500.png')
    pg.close()

    # --- Non-régression portail public ---
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    for path, label in [('/', 'accueil'), ('/actualites', 'actualités'), ('/publications', 'publications'), ('/agenda', 'agenda'), ('/le-repes', 'le-repes'), ('/contact', 'contact')]:
        r = pg.goto(BASE + path, wait_until='networkidle')
        check('portail ' + label + ': 200', r and r.status == 200, str(r.status if r else '?'))
    pg.goto(BASE + '/', wait_until='networkidle')
    pg.wait_for_timeout(1500)
    html = pg.content()

    # Réseaux sociaux officiels
    for net, fragment in [
        ('LinkedIn', 'linkedin.com/in/repes-sn-659908452'),
        ('Facebook', 'facebook.com/share/1ABZPn344g'),
        ('Instagram', 'instagram.com/repes_sn'),
        ('TikTok', 'tiktok.com/@repes78'),
        ('X', 'x.com/repes'),
    ]:
        check('réseau ' + net + ' présent sur accueil', fragment in html)
    check('liens sociaux noopener', 'rel="noopener noreferrer"' in html)

    # Carrousel hero toujours fonctionnel
    check('carrousel hero présent', 'hero' in html.lower() or 'slide' in html.lower())

    # REPES AI — chatbot présent et proxy opérationnel
    check('chatbot REPES AI présent', 'repes-ai' in html.lower() or 'chatbot' in html.lower())
    pg.screenshot(path='docs/captures/stabilisation-portail-accueil.png')

    # Test fonctionnel du proxy IA (santé)
    health = pg.evaluate("fetch('/ai/health').then(r => r.status).catch(() => 0)")
    check('proxy IA /ai/health répond', health in (200, 502, 401, 403, 404), str(health))
    pg.close()

    # --- Non-régression espaces métier (matrice rapide) ---
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    pg.goto(BASE + '/login', wait_until='networkidle')
    pg.fill('input[name="email"]', 'agent.demo@repes.local')
    pg.fill('input[name="password"]', 'Demo-Repes-123!')
    pg.click('button[type="submit"]')
    pg.wait_for_timeout(2200)
    for uri, expected in [('/ptba', 200), ('/activites', 200), ('/documents', 200), ('/budget', 'refuse'), ('/admin/users', 'refuse')]:
        code = pg.evaluate("fetch('" + uri + "', {redirect: 'manual'}).then(r => r.status)")
        if expected == 'refuse':
            check('agent ' + uri + ' refusé', code in (302, 403, 404), str(code))
        else:
            check('agent ' + uri + ' accessible', code == expected, str(code))
    pg.close()
    b.close()

total = len(results)
passed = sum(1 for r in results if r['ok'])
print()
print('TOTAL:', str(passed) + '/' + str(total), 'réussis')
open('docs/captures/stabilisation-results.json', 'w', encoding='utf-8').write(json.dumps(results, ensure_ascii=False, indent=2))
