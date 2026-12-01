# -*- coding: utf-8 -*-
"""Helpers partages pour la recette institutionnelle REPES."""
import os, hmac, hashlib, struct, time, base64

BASE = 'http://localhost:8090'
PASSWORD = 'Demo-Repes-123!'
TOTP_SECRET = 'JBSWY3DPEHPK3PXP'

COMPTES = {
    'super_admin': 'admin.demo@repes.local',
    'admin_repes': 'admin.repes.demo@repes.local',
    'coordinateur': 'coordinateur.demo@repes.local',
    'suivi_evaluation': 'suivi.evaluation.demo@repes.local',
    'raf': 'resp.admin.financier.demo@repes.local',
    'communication': 'resp.communication.demo@repes.local',
    'agent': 'agent.demo@repes.local',
    'parlementaire': 'parlementaire.demo@repes.local',
    'partenaire': 'partenaire.demo@repes.local',
}

AVEC_2FA = {'super_admin', 'admin_repes', 'coordinateur', 'parlementaire'}

def totp_code(secret, digits=6, period=30):
    """TOTP manuel compatible avec les secrets courts."""
    key = base64.b32decode(secret.upper())
    counter = int(time.time()) // period
    msg = struct.pack('>Q', counter)
    digest = hmac.new(key, msg, hashlib.sha1).digest()
    offset = digest[-1] & 0x0F
    code = (struct.unpack('>I', digest[offset:offset+4])[0] & 0x7FFFFFFF) % (10 ** digits)
    return str(code).zfill(digits)

def soumettre_logout(pg):
    """Soumet le formulaire de deconnexion via un clic Playwright natif."""
    bouton = pg.locator('form[action*="logout"] button[type="submit"], form[action*="logout"] button').first
    if bouton.count() > 0:
        bouton.click(force=True)
        pg.wait_for_timeout(1500)
        return True
    return False

def login(pg, profil):
    """Connecte un profil, gere la 2FA si necessaire. Retourne True si connecte."""
    pg.goto(BASE + '/login', wait_until='load')
    pg.wait_for_timeout(800)
    if not pg.query_selector('input[name="email"]'):
        # deja connecte : deconnexion d'abord
        pg.goto(BASE + '/dashboard', wait_until='load')
        pg.wait_for_timeout(800)
        soumettre_logout(pg)
        pg.goto(BASE + '/login', wait_until='load')
        pg.wait_for_timeout(800)
    pg.fill('input[name="email"]', COMPTES[profil])
    pg.fill('input[name="password"]', PASSWORD)
    pg.evaluate('document.querySelector("form").requestSubmit()')
    pg.wait_for_timeout(2500)
    if 'two-factor' in pg.url or 'challenge' in pg.url:
        for _ in range(3):
            # attend une fenetre TOTP fraiche pour eviter la rotation en cours de saisie
            reste = 30 - (int(time.time()) % 30)
            if reste < 8:
                time.sleep(reste + 1)
            code = totp_code(TOTP_SECRET)
            champ = pg.query_selector('input[name="code"]')
            if not champ:
                break
            champ.fill(code)
            pg.evaluate('document.querySelector("form").requestSubmit()')
            pg.wait_for_timeout(2500)
            if 'two-factor' not in pg.url and 'challenge' not in pg.url:
                break
    return '/login' not in pg.url and 'two-factor' not in pg.url

def capture(pg, nom):
    pg.screenshot(path=os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'docs', 'captures', 'recette', '%s.png') % nom, full_page=False)

def resultat(resultats, profil, test, ok, detail=''):
    resultats.append({'profil': profil, 'test': test, 'ok': ok, 'detail': detail})
    print(('  [OK] ' if ok else '  [ECHEC] ') + test + (' — ' + detail if detail else ''))
