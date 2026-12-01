# -*- coding: utf-8 -*-
"""Scenarios transversaux : workflows de bout en bout entre profils."""
import sys, json, subprocess, time
import os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from helpers import *
from playwright.sync_api import sync_playwright

resultats = []

def sql(requete):
    r = subprocess.run(['docker', 'exec', 'repes-postgres-1', 'psql', '-U', 'repes', '-d', 'repes', '-t', '-c', requete],
                       capture_output=True, text=True)
    return r.stdout.strip()

def logout(pg):
    pg.goto(BASE + '/dashboard', wait_until='load')
    pg.wait_for_timeout(800)
    forms = pg.query_selector_all('form[action*="logout"]')
    if forms:
        pg.evaluate('document.querySelector("form[action*=\\"logout\\"]").requestSubmit()')
        pg.wait_for_timeout(1500)

with sync_playwright() as p:
    b = p.chromium.launch(channel='chrome')
    pg = b.new_page(viewport={'width': 1440, 'height': 900})

    # ================= T1 : Agent -> Coordinateur -> Suivi-evaluation =================
    print('== T1 : Agent -> Coordinateur -> Suivi-evaluation')
    horodatage = str(int(time.time()))
    commentaire = 'Avancement recette T1-' + horodatage

    ok = login(pg, 'agent')
    resultat(resultats, 'T1', 'agent connexion', ok)
    pg.goto(BASE + '/activites/2', wait_until='load')
    pg.wait_for_timeout(800)
    pg.fill('input[name="rate"]', '45')
    pg.fill('textarea[name="comment"]', commentaire)
    forms = pg.eval_on_selector_all('form', 'els => els.map(e => e.action)')
    cible = [f for f in forms if 'avancements' in f]
    resultat(resultats, 'T1', 'formulaire avancement present', len(cible) > 0)
    pg.evaluate('''() => {
        for (const f of document.querySelectorAll('form')) {
            if (f.getAttribute("action").includes('avancements')) { f.requestSubmit(); return; }
        }
    }''')
    pg.wait_for_timeout(2500)
    en_base = sql("SELECT count(*) FROM avancements WHERE comment LIKE '%T1-" + horodatage + "%';")
    resultat(resultats, 'T1', 'avancement persiste en base', en_base.strip() == '1', 'count=' + en_base)
    capture(pg, 't1-agent-avancement')
    logout(pg)

    # 2. Coordinateur : notification + validation
    ok = login(pg, 'coordinateur')
    resultat(resultats, 'T1', 'coordinateur connexion', ok)
    pg.goto(BASE + '/notifications', wait_until='load')
    pg.wait_for_timeout(800)
    contenu = pg.content()
    notif = 'avancement' in contenu.lower() or 'soumis' in contenu.lower()
    resultat(resultats, 'T1', 'notification soumission visible', notif)
    capture(pg, 't1-coordinateur-notifications')
    pg.goto(BASE + '/activites/2', wait_until='load')
    pg.wait_for_timeout(800)
    av_id = sql("SELECT id FROM avancements WHERE comment LIKE '%T1-" + horodatage + "%' ORDER BY id DESC LIMIT 1;").strip()
    validation = pg.evaluate('''(avId) => {
        for (const f of document.querySelectorAll('form')) {
            if (f.getAttribute("action").includes('avancements/' + avId + '/validate')) { f.requestSubmit(); return true; }
        }
        return false;
    }''', av_id)
    pg.wait_for_timeout(2500)
    statut = sql("SELECT status FROM avancements WHERE id = " + av_id + ";").strip()
    resultat(resultats, 'T1', 'avancement valide par coordinateur', statut in ('valide', 'validated', 'validé'), 'status=' + statut + ' form=' + str(validation))
    capture(pg, 't1-coordinateur-validation')
    logout(pg)

    # 3. Suivi-evaluation consulte
    ok = login(pg, 'suivi_evaluation')
    resultat(resultats, 'T1', 'suivi_evaluation connexion', ok)
    pg.goto(BASE + '/activites/2', wait_until='load')
    pg.wait_for_timeout(800)
    visible = '45' in pg.content() or commentaire[:20] in pg.content()
    resultat(resultats, 'T1', 'avancement visible pour suivi-evaluation', visible)
    capture(pg, 't1-suivi-consultation')
    logout(pg)

    # ================= T2 : PTBA -> RAF =================
    print('== T2 : PTBA -> RAF')
    ok = login(pg, 'raf')
    resultat(resultats, 'T2', 'raf connexion', ok)
    pg.goto(BASE + '/budget', wait_until='load')
    pg.wait_for_timeout(800)
    capture(pg, 't2-raf-budget')
    libelle = 'Depense recette T2-' + horodatage
    champ_act = pg.query_selector('select[name="activite_id"], input[name="activite_id"]')
    resultat(resultats, 'T2', 'formulaire depense present', champ_act is not None)
    if champ_act:
        est_select = pg.evaluate('document.querySelector("select[name=\\"activite_id\\"]") !== null')
        if est_select:
            pg.select_option('select[name="activite_id"]', '1')
        else:
            pg.fill('input[name="activite_id"]', '1')
        pg.fill('input[name="label"]', libelle)
        pg.fill('input[name="amount"]', '150000')
        spent = pg.query_selector('input[name="spent_at"]')
        if spent:
            pg.fill('input[name="spent_at"]', '2025-12-03')
        pg.evaluate('''() => {
            for (const f of document.querySelectorAll('form')) {
                if (f.getAttribute("action").includes('expenses') && !f.getAttribute("action").includes('validate') && !f.getAttribute("action").includes('cancel')) { f.requestSubmit(); return; }
            }
        }''')
        pg.wait_for_timeout(2500)
        exp_en_base = sql("SELECT count(*) FROM expenses WHERE label LIKE '%T2-" + horodatage + "%';").strip()
        resultat(resultats, 'T2', 'depense persistee en base', exp_en_base == '1', 'count=' + exp_en_base)
        exp_id = sql("SELECT id FROM expenses WHERE label LIKE '%T2-" + horodatage + "%' ORDER BY id DESC LIMIT 1;").strip()
        if exp_id:
            pg.goto(BASE + '/budget', wait_until='load')
            pg.wait_for_timeout(800)
            pg.evaluate('''(eid) => {
                for (const f of document.querySelectorAll('form')) {
                    if (f.getAttribute("action").includes('expenses/' + eid + '/validate')) { f.requestSubmit(); return; }
                }
            }''', exp_id)
            pg.wait_for_timeout(2500)
            statut_dep = sql("SELECT status FROM expenses WHERE id = " + exp_id + ";").strip()
            resultat(resultats, 'T2', 'depense validee (tracee)', statut_dep in ('validee', 'validated', 'validé', 'valide'), 'status=' + statut_dep)
            capture(pg, 't2-raf-validation')
    logout(pg)

    # ================= T3 : Communication -> Publication =================
    print('== T3 : Communication -> Publication')
    ok = login(pg, 'communication')
    resultat(resultats, 'T3', 'communication connexion', ok)
    pg.goto(BASE + '/admin/contenus', wait_until='load')
    pg.wait_for_timeout(800)
    titre = 'Actualite recette T3-' + horodatage
    pg.fill('input[name="title_fr"]', titre)
    pg.fill('textarea[name="body_fr"]', 'Contenu de test de la recette institutionnelle.')
    pg.evaluate('''() => {
        for (const f of document.querySelectorAll('form')) {
            if (f.getAttribute("action").includes('posts')) {
                const btn = f.querySelector('button[value="draft"]');
                if (btn) { btn.click(); return; }
            }
        }
    }''')
    pg.wait_for_timeout(2500)
    post_id = sql("SELECT id FROM posts WHERE title_fr LIKE '%T3-" + horodatage + "%' ORDER BY id DESC LIMIT 1;").strip()
    resultat(resultats, 'T3', 'brouillon cree', post_id != '', 'id=' + post_id)
    capture(pg, 't3-communication-brouillon')
    # le brouillon ne doit PAS etre public
    pg2 = b.new_page(viewport={'width': 1440, 'height': 900})
    pg2.goto(BASE + '/actualites', wait_until='load')
    pg2.wait_for_timeout(800)
    public_avant = titre[:20] in pg2.content()
    resultat(resultats, 'T3', 'brouillon invisible du public', not public_avant)
    pg2.close()
    # publication via l'interface reelle
    if post_id:
        pg.goto(BASE + '/admin/contenus', wait_until='load')
        pg.wait_for_timeout(800)
        publie = pg.evaluate('''(pid) => {
            for (const f of document.querySelectorAll('form')) {
                if (f.getAttribute("action").includes('posts') && (f.getAttribute('method') || 'get').toLowerCase() === 'post') {
                    const btn = f.querySelector('button[value="publish"]');
                    if (btn && f.getAttribute("action").includes(pid)) { btn.click(); return 'edit-publish'; }
                }
            }
            return null;
        }''', post_id)
        pg.wait_for_timeout(2500)
        statut_post = sql("SELECT status FROM posts WHERE id = " + post_id + ";").strip()
        resultat(resultats, 'T3', 'publication via interface', statut_post in ('publie', 'published', 'publié'), 'status=' + statut_post + ' action=' + str(publie))
        pg3 = b.new_page(viewport={'width': 1440, 'height': 900})
        pg3.goto(BASE + '/actualites', wait_until='load')
        pg3.wait_for_timeout(1000)
        public_apres = titre[:20] in pg3.content()
        resultat(resultats, 'T3', 'article visible du public apres publication', public_apres)
        capture(pg3, 't3-public-actualites')
        pg3.close()
    logout(pg)

    b.close()

ok_count = sum(1 for r in resultats if r['ok'])
total = len(resultats)
print('')
print('=== RESULTAT TRANSVERSAUX: %d/%d ===' % (ok_count, total))
json.dump(resultats, open('docs/captures/recette/resultats-transversaux.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
