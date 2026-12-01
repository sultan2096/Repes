# -*- coding: utf-8 -*-
"""Recette responsive : ordinateur, tablette, telephone — portail + espace metier."""
import sys, json
import os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from helpers import *
from playwright.sync_api import sync_playwright

resultats = []
VIEWPORTS = {
    'ordinateur': {'width': 1440, 'height': 900},
    'tablette': {'width': 768, 'height': 1024},
    'telephone': {'width': 390, 'height': 844},
}

with sync_playwright() as p:
    b = p.chromium.launch(channel='chrome')
    for nom, vp in VIEWPORTS.items():
        print('== ' + nom + ' (' + str(vp['width']) + 'px)')
        pg = b.new_page(viewport=vp)
        # portail
        pg.goto(BASE + '/', wait_until='load')
        pg.wait_for_timeout(2000)
        debordement = pg.evaluate('document.documentElement.scrollWidth > document.documentElement.clientWidth')
        resultat(resultats, nom, 'portail sans debordement horizontal', not debordement)
        erreurs = []
        pg.on('console', lambda m: erreurs.append(m.text) if m.type == 'error' else None)
        capture(pg, 'responsive-' + nom + '-portail')
        # navigation mobile : le menu burger doit exister sur petit ecran
        if vp['width'] < 800:
            burger = pg.query_selector('button[class*="menu"], button[aria-label*="menu" i], [class*="burger"], button[class*="nav"]')
            resultat(resultats, nom, 'menu mobile present', burger is not None)
        # espace metier connecte (agent, sans 2FA pour fiabilite)
        ok = login(pg, 'agent')
        resultat(resultats, nom, 'connexion agent', ok)
        if ok:
            pg.wait_for_timeout(1000)
            debordement_dash = pg.evaluate('document.documentElement.scrollWidth > document.documentElement.clientWidth')
            resultat(resultats, nom, 'dashboard sans debordement horizontal', not debordement_dash)
            capture(pg, 'responsive-' + nom + '-dashboard')
        pg.close()
    b.close()

ok_count = sum(1 for r in resultats if r['ok'])
total = len(resultats)
print('')
print('=== RESULTAT RESPONSIVE: %d/%d ===' % (ok_count, total))
json.dump(resultats, open('docs/captures/recette/resultats-responsive.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
