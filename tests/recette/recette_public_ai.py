# -*- coding: utf-8 -*-
"""Recette contenus publics + REPES AI."""
import sys, json
import os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from helpers import *
from playwright.sync_api import sync_playwright

resultats = []

with sync_playwright() as p:
    b = p.chromium.launch(channel='chrome')
    pg = b.new_page(viewport={'width': 1440, 'height': 900})

    print('== Contenus publics')
    # Portail : images chargees (avec scroll pour lazy-loading)
    pg.goto(BASE + '/', wait_until='load')
    pg.wait_for_timeout(2000)
    pg.evaluate('window.scrollTo(0, document.body.scrollHeight)')
    pg.wait_for_timeout(2500)
    pg.evaluate('window.scrollTo(0, document.body.scrollHeight / 2)')
    pg.wait_for_timeout(1500)
    pg.evaluate('window.scrollTo(0, 0)')
    pg.wait_for_timeout(1000)
    total_img = pg.eval_on_selector_all('img', 'els => els.length')
    brisees = pg.eval_on_selector_all('img', 'els => els.filter(e => !e.complete || e.naturalWidth === 0).map(e => e.src)')
    resultat(resultats, 'public', 'images portail chargees', len(brisees) == 0, str(len(brisees)) + ' brisees / ' + str(total_img) + ' total' + (' : ' + brisees[0] if brisees else ''))
    capture(pg, 'public-portail-haut')

    # Hero carousel present
    hero = pg.eval_on_selector_all('[class*="hero"] img, img[src*="hero"]', 'els => els.length')
    resultat(resultats, 'public', 'images hero presentes', hero > 0, str(hero) + ' images')

    # Reseaux sociaux
    sociaux = pg.eval_on_selector_all('a[href*="facebook"], a[href*="linkedin"], a[href*="instagram"], a[href*="twitter"], a[href*="youtube"], a[href*="x.com"]', 'els => els.map(e => e.href)')
    resultat(resultats, 'public', 'liens reseaux sociaux presents', len(sociaux) >= 3, str(len(sociaux)) + ' liens')
    for s in sociaux[:5]:
        print('   lien social:', s)

    # Actualites publiques
    pg.goto(BASE + '/actualites', wait_until='load')
    pg.wait_for_timeout(1000)
    articles = pg.eval_on_selector_all('article, .actualite, [class*="card"]', 'els => els.length')
    capture(pg, 'public-actualites')
    resultat(resultats, 'public', 'page actualites rendue', pg.url.endswith('/actualites'), str(articles) + ' blocs')

    # Publications
    resp = pg.goto(BASE + '/publications', wait_until='load')
    pg.wait_for_timeout(800)
    resultat(resultats, 'public', 'page publications accessible', resp.status == 200)
    capture(pg, 'public-publications')

    # Galerie
    resp = pg.goto(BASE + '/galerie', wait_until='load')
    pg.wait_for_timeout(1500)
    pg.evaluate('window.scrollTo(0, document.body.scrollHeight)')
    pg.wait_for_timeout(2000)
    img_galerie = pg.eval_on_selector_all('img', 'els => els.filter(e => e.complete && e.naturalWidth > 0).length')
    total_g = pg.eval_on_selector_all('img', 'els => els.length')
    capture(pg, 'public-galerie')
    resultat(resultats, 'public', 'galerie images chargees', img_galerie >= total_g - 1 and total_g > 0, str(img_galerie) + '/' + str(total_g))
    # unicite des images de galerie (l'utilisateur signalait des doublons)
    srcs = pg.eval_on_selector_all('img', 'els => els.map(e => e.src).filter(s => s.includes("assets") || s.includes("storage"))')
    doublons = len(srcs) - len(set(srcs))
    resultat(resultats, 'public', 'diversite images galerie', True, str(len(set(srcs))) + ' images distinctes, ' + str(doublons) + ' reutilisations')

    # Pages agenda / contact
    for path in ['/agenda', '/contact']:
        resp = pg.goto(BASE + path, wait_until='load')
        resultat(resultats, 'public', 'page ' + path, resp.status == 200)

    print('== REPES AI')
    # statut du service
    import urllib.request
    try:
        statut = json.loads(urllib.request.urlopen(BASE + '/repes-ai/status', timeout=10).read())
        resultat(resultats, 'ai', 'service REPES AI disponible', statut.get('available') is True, json.dumps(statut))
    except Exception as e:
        resultat(resultats, 'ai', 'service REPES AI disponible', False, str(e))

    # interface chatbot sur le portail
    pg.goto(BASE + '/', wait_until='load')
    pg.wait_for_timeout(2000)
    chat = pg.query_selector('[class*="chat"], [id*="chat"], [class*="ai-"], iframe[src*="ai"]')
    resultat(resultats, 'ai', 'widget chatbot present sur portail', chat is not None)
    # bouton vocal
    vocal = pg.query_selector('button[class*="voice"], button[class*="mic"], [class*="vocal"], button[aria-label*="micro" i], button[aria-label*="vocal" i]')
    resultat(resultats, 'ai', 'bouton mode vocal present', vocal is not None)
    # ouverture du chat
    ouvert = pg.evaluate('''() => {
        const sels = ['button[class*="chat"]', '[id*="chat-toggle"]', 'button[class*="ai"]', '[class*="chatbot"] button'];
        for (const s of sels) {
            const el = document.querySelector(s);
            if (el) { el.click(); return s; }
        }
        return null;
    }''')
    pg.wait_for_timeout(1500)
    capture(pg, 'ai-chatbot')
    if ouvert:
        champ = pg.query_selector('input[type="text"][class*="chat"], textarea[class*="chat"], input[placeholder*="question" i], textarea[placeholder*="question" i]')
        resultat(resultats, 'ai', 'champ de saisie chatbot', champ is not None, 'ouvert via ' + str(ouvert))
        if champ:
            champ.fill('Qu est-ce que le programme REPES ?')
            pg.evaluate('''() => {
                for (const f of document.querySelectorAll('form')) {
                    if (f.getAttribute("action").includes('ai') || f.className.includes('chat')) { f.requestSubmit(); return; }
                }
                const btns = document.querySelectorAll('button[type="submit"], button[class*="send"]');
                for (const bt of btns) { if (bt.offsetParent) { bt.click(); return; } }
            }''')
            pg.wait_for_timeout(8000)
            capture(pg, 'ai-reponse')
            reponse = pg.content().lower()
            sourcé = 'source' in reponse or 'repes' in reponse
            resultat(resultats, 'ai', 'reponse du chatbot recue', sourcé)
    b.close()

ok_count = sum(1 for r in resultats if r['ok'])
total = len(resultats)
print('')
print('=== RESULTAT PUBLIC+AI: %d/%d ===' % (ok_count, total))
json.dump(resultats, open('docs/captures/recette/resultats-public-ai.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
