"""Prépare les textures Rocketbox des personnages pour le web (1024 px, PNG), une recette par rôle.
   - Les mains (texture du corps) prennent la teinte de peau du visage.
   - Les visages s'échangent d'un modèle à l'autre : les têtes Rocketbox partagent la même
     disposition (visage et cheveux en haut, yeux, bouche et accessoires en bas).
   python -I textures.py <dossier_source> <dossier_sortie> [roles]"""
import sys, os, glob
import numpy as np
from PIL import Image, ImageFilter

SOURCE, SORTIE = sys.argv[1], sys.argv[2]
SEULEMENT = set(sys.argv[3].split(',')) if len(sys.argv) > 3 else None
T = 1024
LIMITE = 0.625        # au-dessus : le visage et le crâne ; en dessous : yeux, bouche, accessoires

# rôle : modèle (corps), tête (visage pris ailleurs), retouche de la tenue
ROLES = {
    'hotesse':   {'modele': 'Business_Female_01'},
    'kossi':     {'modele': 'Security_Male_01', 'visage': 'Male_Adult_12', 'tenue': 'uniforme'},
    'chauffeur': {'modele': 'Business_Male_05', 'visage': 'Male_Adult_18', 'cheveux': 'Male_Adult_12', 'tenue': 'chemise_blanche'},
    'visiteur':  {'modele': 'Male_Adult_12', 'visage': 'Business_Male_05'},
    'employe':   {'modele': 'Male_Adult_18'},
    'employee':  {'modele': 'Female_Adult_11'},
    'afi':       {'modele': 'Pilot_Female_02', 'tenue': 'tailleur'},
}


def charger(modele, cle):
    f = glob.glob(os.path.join(SOURCE, modele, 'Textures', f'*_{cle}_color.tga'))
    if not f:
        return None, None
    im = Image.open(f[0])
    alpha = 'opacity' in cle
    return np.asarray(im.convert('RGBA' if alpha else 'RGB').resize((T, T), Image.LANCZOS)).astype(np.float32) / 255.0, os.path.basename(f[0])


def hsv(a):
    im = Image.fromarray((np.clip(a[..., :3], 0, 1) * 255).astype(np.uint8)).convert('HSV')
    h = np.asarray(im).astype(np.float32) / 255.0
    return h[..., 0] * 360, h[..., 1], h[..., 2]


def masque_peau(a):
    h, s, v = hsv(a)
    return (h > 2) & (h < 45) & (s > 0.15) & (s < 0.8) & (v > 0.08)


def adoucir(m, r=2):
    im = Image.fromarray((np.clip(m, 0, 1) * 255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(r))
    return np.asarray(im).astype(np.float32)[..., None] / 255.0


def teinte_visage(tete):
    # Les joues et le front, au centre-haut de la texture de tête.
    y0, y1, x0, x1 = int(T * 0.29), int(T * 0.5), int(T * 0.36), int(T * 0.64)
    zone = tete[y0:y1, x0:x1, :3]
    m = masque_peau(tete)[y0:y1, x0:x1]
    return zone[m].mean(axis=0) if m.sum() > 100 else None


def composer_tete(base, visage, cheveux=None):
    """Le haut (visage, crâne) vient de `visage` ; le bas (yeux, bouche, casquette…) reste celui de `base`.
    Là où `visage` est vide (tête prise sous une capuche), on complète par `cheveux`, ramenés à sa teinte."""
    out = base.copy()
    haut = np.zeros((T, T), bool); haut[:int(T * LIMITE)] = True
    v = visage[..., :3]
    if cheveux is None:
        plein = np.ones((T, T), bool)
    else:
        plein = v.max(axis=2) > 0.07
    # Le liseré clair au bas du cou (doublure de capuche) n'est pas de la peau.
    h, s, val = hsv(v)
    liseré = (s < 0.18) & (val > 0.45)
    if cheveux is not None:
        plein &= ~liseré
    plein = np.asarray(Image.fromarray(plein.astype(np.uint8) * 255).filter(ImageFilter.MinFilter(7))) > 0
    if cheveux is not None:
        c = cheveux[..., :3].copy()
        pv, pc = teinte_visage(visage), teinte_visage(cheveux)
        if pv is not None and pc is not None:
            c = np.clip(c * (pv / np.maximum(pc, 1e-3)), 0, 1)
        fond = c
    else:
        fond = base[..., :3]
    m = adoucir(plein, 6)
    tete = v * m + fond * (1 - m)
    mh = adoucir(haut, 3)
    out[..., :3] = tete * mh + base[..., :3] * (1 - mh)
    return out


def mains(corps, peau):
    if peau is None:
        return corps
    m = masque_peau(corps)
    if m.sum() < 50:
        return corps
    moyenne = corps[..., :3][m].mean(axis=0)
    ratio = np.clip(peau / np.maximum(moyenne, 1e-3), 0.2, 1.5)
    mm = adoucir(m)
    corps = corps.copy()
    corps[..., :3] = corps[..., :3] * (1 - mm) + np.clip(corps[..., :3] * ratio, 0, 1) * mm
    return corps


def retoucher(corps, tenue):
    a = corps.copy()
    h, s, v = hsv(a)
    gris = a[..., :3].mean(axis=2, keepdims=True)
    if tenue == 'chemise_blanche':
        # La chemise violette passe en blanc cassé.
        chemise = (h > 240) & (h < 330) & (s > 0.2)
        blanc = np.clip(0.55 + gris * 0.9, 0, 1) * np.array([0.97, 0.95, 0.92])
        mc = adoucir(chemise, 1)
        a[..., :3] = a[..., :3] * (1 - mc) + blanc * mc
    elif tenue == 'uniforme':
        # Chemise grise -> bleu nuit (les écussons blancs et le pantalon noir restent).
        chemise = (s < 0.14) & (v > 0.2) & (v < 0.78) & ~masque_peau(a)
        nuit = np.array([0.12, 0.16, 0.29])
        bleu = np.clip(gris / 0.45, 0, 1.5) * nuit
        mc = adoucir(chemise, 1)
        a[..., :3] = a[..., :3] * (1 - mc) + bleu * mc
    elif tenue == 'tailleur':
        # Chemise blanche d'uniforme -> chemisier anthracite ; épaulettes effacées ; pantalon noir inchangé.
        chemise = (s < 0.16) & (v > 0.42) & ~masque_peau(a)
        anthracite = np.array([0.20, 0.20, 0.23])
        sombre = np.clip(gris / 0.85, 0.35, 1.15) * anthracite
        for x0, x1 in ((0.29, 0.37), (0.63, 0.71)):
            y0, y1 = int(T * 0.68), int(T * 0.84)
            chemise[y0:y1, int(T * x0):int(T * x1)] = True
            sombre[y0:y1, int(T * x0):int(T * x1)] = anthracite * 0.95
        mc = adoucir(chemise, 1)
        a[..., :3] = a[..., :3] * (1 - mc) + sombre * mc
    return a


def sauver(a, dossier, nom):
    os.makedirs(dossier, exist_ok=True)
    mode = 'RGBA' if a.shape[2] == 4 else 'RGB'
    Image.fromarray((np.clip(a, 0, 1) * 255).astype(np.uint8), mode).save(os.path.join(dossier, os.path.splitext(nom)[0] + '.png'))


for role, r in ROLES.items():
    if SEULEMENT and role not in SEULEMENT:
        continue
    dest = os.path.join(SORTIE, role)
    modele = r['modele']
    tete, nom_tete = charger(modele, 'head')
    if tete is None:
        print(role, ': textures absentes, ignoré'); continue
    if 'visage' in r:
        visage, _ = charger(r['visage'], 'head')
        cheveux = charger(r['cheveux'], 'head')[0] if 'cheveux' in r else None
        tete = composer_tete(tete, visage, cheveux)
    peau = teinte_visage(tete)
    sauver(tete, dest, nom_tete)
    for cle in ('body', 'opacity', 'equipment'):
        a, nom = charger(modele, cle)
        if a is None:
            continue
        if cle == 'body':
            a = retoucher(mains(a, peau), r.get('tenue'))
        sauver(a, dest, nom)
    print(role, modele, 'peau', None if peau is None else np.round(peau, 2))
