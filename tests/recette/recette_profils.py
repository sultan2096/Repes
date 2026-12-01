# -*- coding: utf-8 -*-
"""Recette des 9 profils metier — connexion, dashboard, pages cles, controles negatifs."""
import sys, json
import os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from helpers import *
from playwright.sync_api import sync_playwright

SCENARIOS = {
    'super_admin': {
        'pages_ok': ['/admin/users', '/admin/audit-logs', '/admin/contenus'],
        'liens_attendus': ['utilisateur'],
        'negatifs': [],
    },
    'admin_repes': {
        'pages_ok': ['/ptba', '/partenaires', '/meetings'],
        'liens_attendus': ['PTBA'],
        'negatifs': ['/admin/users', '/admin/audit-logs'],
    },
    'coordinateur': {
        'pages_ok': ['/ptba', '/activites', '/meetings'],
        'liens_attendus': ['PTBA'],
        'negatifs': ['/admin/users'],
    },
    'suivi_evaluation': {
        'pages_ok': ['/indicateurs', '/indicateurs/create', '/reports'],
        'liens_attendus': ['ndicateur'],
        'negatifs': ['/admin/users'],
    },
    'raf': {
        'pages_ok': ['/budget', '/ptba'],
        'liens_attendus': ['udget'],
        'negatifs': ['/admin/users'],
    },
    'communication': {
        'pages_ok': ['/admin/contenus'],
        'liens_attendus': ['ontenu'],
        'negatifs': ['/admin/users', '/admin/audit-logs'],
    },
    'agent': {
        'pages_ok': ['/activites', '/documents', '/ptba'],
        'liens_attendus': ['ctivit'],
        'negatifs': ['/budget', '/admin/users'],
    },
    'parlementaire': {
        'pages_ok': ['/meetings', '/parlement'],
        'liens_attendus': ['union'],
        'negatifs': ['/meetings/create', '/admin/users', '/budget'],
    },
    'partenaire': {
        'pages_ok': ['/contributions'],
        'liens_attendus': ['ontribution'],
        'negatifs': ['/partenaires-interne', '/admin/users', '/budget'],
    },
}

resultats = []
with sync_playwright() as p:
    b = p.chromium.launch(channel='chrome')
    pg = b.new_page(viewport={'width': 1440, 'height': 900})
    for profil, sc in SCENARIOS.items():
        print('== PROFIL: ' + profil)
        ok = login(pg, profil)
        resultat(resultats, profil, 'connexion', ok, pg.url if not ok else '')
        if not ok:
            continue
        pg.wait_for_timeout(1000)
        capture(pg, 'profil-' + profil)
        resultat(resultats, profil, 'capture dashboard', True)
        # pages cles accessibles
        for path in sc['pages_ok']:
            resp = pg.goto(BASE + path, wait_until='load')
            pg.wait_for_timeout(600)
            resultat(resultats, profil, 'acces ' + path, resp.status == 200, 'HTTP ' + str(resp.status))
        # controles negatifs
        for path in sc['negatifs']:
            resp = pg.goto(BASE + path, wait_until='load')
            pg.wait_for_timeout(600)
            refuse = resp.status in (401, 403) or '/login' in pg.url or pg.url.rstrip('/').endswith('dashboard')
            resultat(resultats, profil, 'refus ' + path, refuse, 'HTTP ' + str(resp.status))
        # deconnexion
        pg.goto(BASE + '/login', wait_until='load')
        pg.wait_for_timeout(500)
        if '/login' not in pg.url:
            forms = pg.query_selector_all('form[action*="logout"]')
            if forms:
                pg.evaluate('document.querySelector("form[action*=\\"logout\\"]").requestSubmit()')
                pg.wait_for_timeout(1500)
    b.close()

ok_count = sum(1 for r in resultats if r['ok'])
total = len(resultats)
print('')
print('=== RESULTAT PROFILS: %d/%d ===' % (ok_count, total))
json.dump(resultats, open('docs/captures/recette/resultats-profils.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
