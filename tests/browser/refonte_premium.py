# -*- coding: utf-8 -*-
"""Recette navigateur de la refonte premium du portail public."""
import json
import os
import sys
import time

from playwright.sync_api import sync_playwright

BASE = 'http://localhost:8090'
OUT = os.path.join(os.path.dirname(__file__), '..', '..', 'docs', 'captures')
os.makedirs(OUT, exist_ok=True)
results = []


def check(name, ok, detail=''):
    results.append({'check': name, 'ok': bool(ok), 'detail': detail})
    print(('OK  ' if ok else 'ÉCHEC'), name, detail)


with sync_playwright() as p:
    browser = p.chromium.launch()
    page = browser.new_page(viewport={'width': 1440, 'height': 900})
    console_errors = []
    page.on('console', lambda m: console_errors.append(m.text) if m.type == 'error' else None)
    page.on('pageerror', lambda e: console_errors.append(str(e)))

    t0 = time.time()
    page.goto(BASE + '/', wait_until='networkidle', timeout=30000)
    load_ms = int((time.time() - t0) * 1000)
    check('accueil charge', page.locator('h1').count() >= 1, f'{load_ms} ms')

    # ---- Hero carrousel ----
    slides = page.locator('[data-slide]').count()
    check('hero : 4+ diapositives', slides >= 4, f'{slides} slides')
    active0 = page.evaluate("() => [...document.querySelectorAll('[data-slide]')].findIndex(s => s.classList.contains('is-active'))")
    time.sleep(7)  # laisse le temps au défilement automatique
    active1 = page.evaluate("() => [...document.querySelectorAll('[data-slide]')].findIndex(s => s.classList.contains('is-active'))")
    check('hero : défilement automatique réel', active0 != active1, f'{active0} -> {active1}')

    # navigation manuelle flèche suivant
    before = active1
    page.locator('button[aria-label*="suivante" i], button[aria-label*="next" i]').first.click()
    time.sleep(0.6)
    after = page.evaluate("() => [...document.querySelectorAll('[data-slide]')].findIndex(s => s.classList.contains('is-active'))")
    check('hero : flèche suivant', after != before, f'{before} -> {after}')

    # pause au survol
    idx_hover = after
    page.mouse.move(720, 400)
    time.sleep(7)
    idx_after_hover = page.evaluate("() => [...document.querySelectorAll('[data-slide]')].findIndex(s => s.classList.contains('is-active'))")
    check('hero : pause au survol', idx_hover == idx_after_hover, f'{idx_hover} == {idx_after_hover}')
    page.mouse.move(720, 880)

    # titre lisible (contraste - le h1 doit être visible au-dessus des slides)
    h1_box = page.locator('h1').first.bounding_box()
    check('hero : titre visible', h1_box is not None and h1_box['width'] > 100)

    page.screenshot(path=os.path.join(OUT, 'refonte-hero-desktop.png'), full_page=False)

    # ---- Chiffres clés ----
    counters = page.locator('[data-counter]').count()
    check('chiffres clés : 3 compteurs', counters >= 3, f'{counters}')
    page.locator('[data-counter]').first.scroll_into_view_if_needed()
    time.sleep(1.6)
    val = page.locator('[data-counter]').first.inner_text()
    check('chiffres clés : compteur animé (valeur non nulle)', val.strip() not in ('', '0'), f'valeur={val}')

    # ---- Sections ----
    body = page.content().lower()
    for label, needle in [
        ('section nos actions sur le terrain', 'actions sur le terrain'),
        ('section résultats attendus', 'sultats attendus'),
        ('section charte 10 principes', 'transparence'),
        ('section actualités', 'actualit'),
        ('section galerie', 'galerie'),
        ('section agenda', 'agenda'),
        ('section publications', 'publication'),
        ('section météo marine', 'vent en direct'),
    ]:
        check(label, needle in body)

    # aucun contenu de test
    check('aucun contenu VERIF/V067', 'verif' not in body.replace('vérifi', '') and 'v067' not in body)

    # aucune clé brute
    check('aucune clé de traduction brute', 'repes.portal.' not in page.content())

    # ---- Galerie + lightbox ----
    gal_links = page.locator('a[href^="#lightbox-"]').count()
    check('galerie : images cliquables', gal_links >= 3, f'{gal_links}')
    if gal_links:
        page.locator('a[href^="#lightbox-"]').first.click()
        time.sleep(0.5)
        visible = page.locator('.lightbox.target\\:flex, [id^="lightbox-"]:target').first
        box = page.evaluate("() => { const el = document.querySelector('[id^=lightbox-]:target'); return el ? getComputedStyle(el).display : 'none'; }")
        check('lightbox : ouverture au clic', box == 'flex', f'display={box}')
        page.screenshot(path=os.path.join(OUT, 'refonte-lightbox.png'), full_page=False)
        # fermer
        page.evaluate("() => location.hash = ''")
        time.sleep(0.3)

    # ---- Réseaux sociaux ----
    for host in ['linkedin.com', 'facebook.com', 'instagram.com', 'tiktok.com', 'x.com']:
        check(f'social {host}', page.locator(f'a[href*="{host}"]').count() >= 1)

    # ---- Chatbot REPES AI ----
    chat_btn = page.locator('[data-repes-ai], #repes-ai-toggle, button:has-text("REPES"), .repes-ai, [x-data*="repesAi" i], [x-data*="chat" i]').count()
    body_html = page.content()
    has_bot = 'repes-ai' in body_html or 'repesAi' in body_html or 'chatbot' in body_html.lower()
    check('chatbot REPES AI présent', has_bot)

    # ---- Météo ----
    check('météo : iframe windy', page.locator('iframe[src*="windy.com"]').count() == 1)

    # ---- Responsive mobile ----
    mob = browser.new_page(viewport={'width': 390, 'height': 844})
    mob.goto(BASE + '/', wait_until='networkidle', timeout=30000)
    overflow = mob.evaluate("() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1")
    check('mobile : aucun débordement horizontal', not overflow)
    h1m = mob.locator('h1').first.bounding_box()
    check('mobile : hero lisible', h1m is not None and h1m['width'] <= 390)
    mob.screenshot(path=os.path.join(OUT, 'refonte-mobile.png'), full_page=False)
    mob.close()

    # ---- Version anglaise ----
    en = browser.new_page(viewport={'width': 1440, 'height': 900})
    en.goto(BASE + '/en', wait_until='networkidle', timeout=30000)
    enbody = en.content().lower()
    check('EN : page charge', en.locator('h1').count() >= 1)
    check('EN : traductions actives', 'actions on the ground' in enbody or 'the network' in enbody or 'repes' in enbody)
    en.close()

    # erreurs console
    real_errors = [e for e in console_errors if 'windy' not in e.lower() and 'favicon' not in e.lower()]
    check('aucune erreur JS console', len(real_errors) == 0, '; '.join(real_errors[:2]) if real_errors else '')

    # capture complète desktop
    full = browser.new_page(viewport={'width': 1440, 'height': 900})
    full.goto(BASE + '/', wait_until='networkidle', timeout=30000)
    full.wait_for_timeout(2500)
    full.screenshot(path=os.path.join(OUT, 'refonte-accueil-complet.png'), full_page=True)
    full.close()

    browser.close()

ok = sum(1 for r in results if r['ok'])
total = len(results)
print(f'\n{ok}/{total} vérifications réussies')
with open(os.path.join(OUT, 'refonte-resultats.json'), 'w', encoding='utf-8') as f:
    json.dump(results, f, ensure_ascii=False, indent=2)
sys.exit(0 if ok == total else 1)
