#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Vérification automatique d'un dossier KYC Tchin — sans aucune IA en ligne.

Tout tourne sur le serveur, avec des outils ouverts :
  - OpenCV : netteté et lumière des photos ; détection de visage (YuNet) et
    comparaison de deux visages (SFace), deux petits modèles ONNX posés dans
    ./modeles ;
  - RapidOCR : lecture du texte des pièces (modèles fournis avec le paquet) ;
  - la bande MRZ des passeports et des cartes récentes, dont les chiffres de
    contrôle (norme OACI 9303) se vérifient sans rien deviner.

Entrée (stdin, JSON) :
  { recto, verso, selfie, doc_entreprise,         chemins absolus (ou null)
    nom, prenom, date_naissance (AAAA-MM-JJ), entreprise,
    doc_type (cni|passeport|permis|carte_etudiant), doc_numero, type_compte,
    doc_expiration (AAAA-MM-JJ), vivacite (« gauche,droite,bouche » ou « non »),
    strict (vrai en mode automatique) }
  La pièce doit rester valable au moins 3 mois après la demande.

Sortie (stdout, JSON) :
  { decision: approuver|refuser|manuel, score: 0-100, motif, controles: [
      { cle, libelle, etat: ok|alerte|echec|ignore, detail } ] }

La décision :
  - « approuver » exige que tout concorde, À L'IDENTIQUE (pas d'« à peu
    près », demandé le 25 sept. 2026) : nom, prénoms, numéro, date de
    naissance et date d'expiration déclarés lus tels quels sur la pièce ; même
    visage sur le selfie et la pièce, l'un et l'autre nets ; gestes réussis ;
  - « refuser » tombe sur les fautes nettes : pas de visage sur le selfie, deux
    personnes différentes, titulaire mineur, pièce expirée, photos illisibles ;
  - le reste : en mode strict (automatique), refusé avec LA raison à corriger
    (« le numéro … ne figure pas sur la pièce ») pour que la personne reprenne
    son dossier ; sinon à l'équipe (« manuel »), avec le détail de chaque contrôle.

Utilisation :  echo '{...}' | .venv/bin/python verifier.py
"""
import calendar
import datetime
import json
import os
import re
import sys
import unicodedata

DOSSIER = os.path.dirname(os.path.abspath(__file__))
MODELES = os.path.join(DOSSIER, 'modeles')
YUNET = os.path.join(MODELES, 'face_detection_yunet_2023mar.onnx')
SFACE = os.path.join(MODELES, 'face_recognition_sface_2021dec.onnx')

# --- Les seuils (réglables après calibrage sur les dossiers déjà tranchés) ---
NETTETE_FLOUE = 45.0        # variance du laplacien : en dessous, la photo est floue
NETTETE_ILLISIBLE = 15.0    # en dessous, elle est inexploitable
COTE_MIN = 480              # plus petit côté, en pixels, d'une photo de pièce
MEME_PERSONNE = 0.363       # cosinus SFace : le seuil d'OpenCV (au-dessus, même personne).
                            # Au-dessus : même personne sans autre contrôle.
PROBABLE = 0.18             # entre 0,18 et 0,363 : même personne SI les points du visage
                            # concordent (demandé le 25 sept. 2026 : sur la photo d'une
                            # carte, SFace donne 0,20 à 0,43 pour le vrai titulaire)
AUTRE_PERSONNE = 0.18       # en dessous (photos nettes), deux personnes différentes
# Les points du visage (5 points de YuNet : yeux, bout du nez, coins de la bouche),
# en « distance entre les yeux », les yeux remis à l'horizontale. Écart toléré entre
# la carte et le selfie : un peu au-dessus du plus grand écart mesuré sur 25 paires
# du même titulaire (0,26 · 0,14 · 0,12 · 0,06 · 0,10). La carte photographiée
# penchée change surtout la hauteur yeux-bouche, d'où sa marge.
TOLERANCE_POINTS = {'yeux_bouche': 0.30, 'bouche': 0.18, 'nez_haut': 0.15, 'nez_centre': 0.10, 'nez_milieu': 0.14}
NOMS_POINTS = {'yeux_bouche': 'hauteur yeux-bouche', 'bouche': 'largeur de la bouche', 'nez_haut': 'hauteur du nez',
               'nez_centre': 'centrage du nez', 'nez_milieu': 'place du nez'}
# La netteté d'un VISAGE (variance du laplacien, visage ramené à 160 px de large).
# Mesurée sur les essais du 24 sept. : photo de la pièce 33 quand la comparaison
# réussit, 13-14 quand elle échoue (0,19-0,21 pour la même personne) ; selfies
# 24 à 121, tous reconnus.
PHOTO_PIECE_FLOUE = 22      # en dessous, la photo de la pièce est trop floue pour comparer
SELFIE_FLOU = 15            # en dessous, le selfie est flou
SELFIE_ILLISIBLE = 8
AGE_MIN = 14                 # 14 ans révolus (17 oct. 2026)
MOIS_AVANT_EXPIRATION = 3   # la pièce doit rester valable au moins 3 mois après la demande

MOIS = {
    'JAN': 1, 'JANV': 1, 'JANVIER': 1, 'JANUARY': 1, 'FEV': 2, 'FEVR': 2, 'FEVRIER': 2, 'FEB': 2, 'FEBRUARY': 2,
    'MAR': 3, 'MARS': 3, 'MARCH': 3, 'AVR': 4, 'AVRIL': 4, 'APR': 4, 'APRIL': 4, 'MAI': 5, 'MAY': 5,
    'JUIN': 6, 'JUN': 6, 'JUNE': 6, 'JUIL': 7, 'JUILLET': 7, 'JUL': 7, 'JULY': 7, 'AOU': 8, 'AOUT': 8,
    'AUG': 8, 'AUGUST': 8, 'SEP': 9, 'SEPT': 9, 'SEPTEMBRE': 9, 'SEPTEMBER': 9, 'OCT': 10, 'OCTOBRE': 10,
    'OCTOBER': 10, 'NOV': 11, 'NOVEMBRE': 11, 'NOVEMBER': 11, 'DEC': 12, 'DECEMBRE': 12, 'DECEMBER': 12,
}

controles = []


def noter(cle, libelle, etat, detail=''):
    controles.append({'cle': cle, 'libelle': libelle, 'etat': etat, 'detail': detail})


def etat_de(cle):
    for c in controles:
        if c['cle'] == cle:
            return c['etat']
    return 'ignore'


# ------------------------------------------------------------------ texte
def sans_accents(s):
    return ''.join(c for c in unicodedata.normalize('NFD', s or '') if unicodedata.category(c) != 'Mn')


def normaliser(s):
    """« Awa-Diop ép. Ndiaye » → « AWA DIOP EP NDIAYE »."""
    s = sans_accents(s).upper()
    s = re.sub(r'[^A-Z0-9]+', ' ', s)
    return re.sub(r'\s+', ' ', s).strip()


def alnum(s):
    """Seuls les lettres et chiffres, O et 0 confondus (l'OCR les mélange)."""
    return re.sub(r'[^A-Z0-9]', '', sans_accents(s or '').upper()).replace('O', '0')


# ------------------------------------------------------------------ images
def charger(chemin):
    import cv2
    import numpy as np
    if not chemin or not os.path.exists(chemin) or chemin.lower().endswith('.pdf'):
        return None
    donnees = np.fromfile(chemin, dtype=np.uint8)
    return cv2.imdecode(donnees, cv2.IMREAD_COLOR)


def pdf_en_image(chemin):
    """La première page d'un PDF, en image (pdftoppm, de poppler), pour la lire."""
    import subprocess
    import tempfile
    outil = '/usr/bin/pdftoppm' if os.path.exists('/usr/bin/pdftoppm') else 'pdftoppm'
    try:
        with tempfile.TemporaryDirectory() as dossier:
            subprocess.run([outil, '-png', '-r', '150', '-f', '1', '-l', '1', chemin, os.path.join(dossier, 'page')],
                           check=True, timeout=60, capture_output=True)
            for nom in sorted(os.listdir(dossier)):
                if nom.endswith('.png'):
                    return charger(os.path.join(dossier, nom))
    except (OSError, subprocess.SubprocessError):
        pass
    return None


def reduire(img, cote=1280):
    import cv2
    h, w = img.shape[:2]
    r = cote / max(h, w)
    return cv2.resize(img, (int(w * r), int(h * r)), interpolation=cv2.INTER_AREA) if r < 1 else img


def qualite(img):
    import cv2
    petit = reduire(img, 1000)
    gris = cv2.cvtColor(petit, cv2.COLOR_BGR2GRAY)
    return {
        'cote': int(min(img.shape[:2])),
        'nettete': float(cv2.Laplacian(gris, cv2.CV_64F).var()),
        'lumiere': float(gris.mean()),
    }


def visages(img):
    """Les visages trouvés (YuNet), du plus grand au plus petit, sur l'image réduite."""
    import cv2
    petit = reduire(img, 1280)
    h, w = petit.shape[:2]
    detecteur = cv2.FaceDetectorYN.create(YUNET, '', (w, h), 0.75, 0.3, 5000)
    detecteur.setInputSize((w, h))
    _, trouves = detecteur.detect(petit)
    if trouves is None:
        return petit, []
    liste = sorted(list(trouves), key=lambda f: f[2] * f[3], reverse=True)
    return petit, liste


def visages_piece(img):
    """Le visage imprimé sur la pièce. YuNet sur l'image réduite à 1280 ; s'il ne
    trouve rien : seuil plus bas, contraste relevé (CLAHE), autres tailles, pièce
    tournée. Le visage trouvé est rendu sur l'image en 2000 px : sa netteté et son
    empreinte y sont mesurées (à 1280, une photo nette de carte paraissait floue :
    13 au lieu de 25, dossier #58, 17 oct. 2026)."""
    import cv2
    import numpy as np
    grand = reduire(img, 2000)

    def essayer(source, seuil, cote):
        petit = reduire(source, cote)
        h, w = petit.shape[:2]
        det = cv2.FaceDetectorYN.create(YUNET, '', (w, h), seuil, 0.3, 5000)
        det.setInputSize((w, h))
        _, t = det.detect(petit)
        if t is None:
            return []
        r = max(source.shape[:2]) / max(petit.shape[:2])
        sortie = []
        for f in t:
            f = np.array(f, dtype=np.float32)
            f[:14] *= r
            sortie.append(f)
        return sorted(sortie, key=lambda f: f[2] * f[3], reverse=True)

    def contraste(source):
        lab = cv2.cvtColor(source, cv2.COLOR_BGR2LAB)
        lab[:, :, 0] = cv2.createCLAHE(clipLimit=2.5, tileGridSize=(8, 8)).apply(lab[:, :, 0])
        return cv2.cvtColor(lab, cv2.COLOR_LAB2BGR)

    rotations = [None, cv2.ROTATE_90_CLOCKWISE, cv2.ROTATE_90_COUNTERCLOCKWISE, cv2.ROTATE_180]
    for rot in rotations:
        base = grand if rot is None else cv2.rotate(grand, rot)
        for source, seuil, cote in ((base, 0.75, 1280), (base, 0.6, 1280), (contraste(base), 0.6, 1280),
                                    (base, 0.6, 2000), (contraste(base), 0.5, 800)):
            trouves = essayer(source, seuil, cote)
            if trouves:
                return base, trouves
        if rot is None:
            continue
    return grand, []


def nettete_visage(img, visage):
    """La netteté du seul visage, ramené à 160 px de large : le fond (un mur uni)
    ne fausse plus la mesure, et deux photos de tailles différentes se comparent."""
    import cv2
    x, y, w, h = [int(a) for a in visage[:4]]
    zone = img[max(0, y):max(0, y) + h, max(0, x):max(0, x) + w]
    if zone.size == 0 or w < 8 or h < 8:
        return 0.0
    gris = cv2.cvtColor(zone, cv2.COLOR_BGR2GRAY)
    gris = cv2.resize(gris, (160, max(8, int(160 * h / w))), interpolation=cv2.INTER_AREA)
    return float(cv2.Laplacian(gris, cv2.CV_64F).var())


# Les signes que l'OCR confond (dossiers #66 « 006B » pour « 0063 », #58 « nCl » pour « CI »).
CONFUSIONS = [set('B83'), set('O0DQ'), set('I1L'), set('S5'), set('Z2'), set('G6')]


def proches(lu, attendu):
    """Égaux, à des confusions de l'OCR près : une pour 5 à 9 signes, deux à partir de 10.
    Un vrai autre signe (« TCHONDA » pour « TCHONA », 4 pour 7) ne passe jamais."""
    if lu == attendu:
        return True
    if len(lu) != len(attendu) or len(attendu) < 5:
        return False
    permises = 2 if len(attendu) >= 10 else 1
    ecarts = 0
    for x, y in zip(lu, attendu):
        if x == y:
            continue
        if not any(x in c and y in c for c in CONFUSIONS):
            return False
        ecarts += 1
        if ecarts > permises:
            return False
    return True


def mots_sur_piece(attendus, lignes):
    """Les mots déclarés, à la lettre près, dans le texte imprimé : chacun en
    entier sur une ligne, ou tous collés (dans n'importe quel ordre) formant des
    morceaux entiers voisins d'une ligne — l'OCR lit « AYESSANSAMUEL » pour
    « AYESSAN SAMUEL ». « TCHONDA » ne passe pas pour « TCHONA »."""
    import itertools
    jetons = [normaliser(l).split() for l in lignes]
    tous = set(j for js in jetons for j in js)
    if all(w in tous or any(proches(t, w) for t in tous) for w in attendus):
        return True
    ordres = itertools.permutations(attendus) if len(attendus) <= 4 else [attendus]
    for ordre in ordres:
        cible = ''.join(ordre)
        for js in jetons:
            for i in range(len(js)):
                suite = ''
                for j in range(i, len(js)):
                    suite += js[j]
                    if proches(suite, cible):
                        return True
                    if len(suite) >= len(cible):
                        break
    return False


def noms_dans_mrz(nom, prenoms, lignes):
    """Nom et prénoms dans la ligne des noms de la MRZ (« TCHONA<<AYESSAN<SAMUEL »),
    lettre pour lettre. Seul le remplissage « < » peut avoir été lu « K » ou « « » :
    la MRZ n'a pas de chiffre de contrôle pour les noms, et l'OCR confond.
    Une ligne pleine (30 ou 44 signes) peut couper la fin du nom."""
    import itertools
    if not nom or not prenoms:
        return False
    for ordre in (itertools.permutations(prenoms) if len(prenoms) <= 4 else [prenoms]):
        attendu = '<'.join(nom) + '<<' + '<'.join(ordre)
        for ligne in lignes:
            brute = sans_accents(ligne).upper().replace(' ', '')
            for depart in (0, 5):          # TD1 : la ligne entière ; TD3 : après « P<TGO »
                l = brute[depart:]
                n = min(len(attendu), len(l))
                if n < len(attendu) and len(brute) < 28:
                    continue                # coupé, mais ce n'est pas une ligne MRZ pleine
                motif = ''.join('[<K«]' if c == '<' else re.escape(c) for c in attendu[:n])
                if re.fullmatch(motif, l[:n]) and (n == len(l) or l[n] in '<K«'):
                    return True
    return False


def numero_sur_piece(numero, lignes, zone):
    """Le numéro déclaré, EXACTEMENT : égal à celui de la MRZ, ou formé de
    morceaux entiers et voisins d'une ligne lue (« N° 142 1936 6059 »). Un numéro
    tronqué ou à un chiffre près ne passe pas."""
    if zone and zone['valide'] and alnum(zone['numero']) == numero:
        return True
    for ligne in lignes:
        jetons = [alnum(t) for t in re.split(r'[^A-Za-z0-9]+', sans_accents(ligne))]
        jetons = [t for t in jetons if t]
        for i in range(len(jetons)):
            suite = ''
            for j in range(i, len(jetons)):
                suite += jetons[j]
                if proches(suite, numero):
                    return True
                # « N°CI007130534 » lu d'un seul tenant : le « N » ou « NO » de « N° » devant.
                for avant in ('N', 'NO', 'N0'):
                    if suite.startswith(avant) and proches(suite[len(avant):], numero):
                        return True
                if len(suite) >= len(numero) + 2:
                    break
    return False


def proportions(visage):
    """Les proportions d'un visage à partir de ses 5 points, en distance entre les yeux."""
    import numpy as np
    od, og, nez, bd, bg = [np.array(visage[i:i + 2], dtype=float) for i in (4, 6, 8, 10, 12)]
    angle = np.arctan2(og[1] - od[1], og[0] - od[0])
    rot = np.array([[np.cos(-angle), -np.sin(-angle)], [np.sin(-angle), np.cos(-angle)]])
    od, og, nez, bd, bg = [rot @ p for p in (od, og, nez, bd, bg)]
    yeux = max(1e-6, float(np.linalg.norm(og - od)))
    milieu_yeux, milieu_bouche = (od + og) / 2, (bd + bg) / 2
    return {
        'yeux_bouche': (milieu_bouche[1] - milieu_yeux[1]) / yeux,
        'bouche': float(np.linalg.norm(bg - bd)) / yeux,
        'nez_haut': (nez[1] - milieu_yeux[1]) / yeux,
        'nez_centre': (nez[0] - milieu_yeux[0]) / yeux,
        'nez_milieu': (nez[1] - milieu_yeux[1]) / max(1e-6, milieu_bouche[1] - milieu_yeux[1]),
    }


def points_differents(a, b):
    """Les points du visage qui ne concordent pas entre deux visages (liste vide : tous concordent)."""
    pa, pb = proportions(a), proportions(b)
    return [NOMS_POINTS[k] for k, tol in TOLERANCE_POINTS.items() if abs(pa[k] - pb[k]) > tol]


def empreinte(img, visage):
    import cv2
    reco = cv2.FaceRecognizerSF.create(SFACE, '')
    return reco, reco.feature(reco.alignCrop(img, visage))


# ------------------------------------------------------------------ lecture
_ocr = None


def lire(img):
    global _ocr
    if img is None:
        return []
    if _ocr is None:
        from rapidocr_onnxruntime import RapidOCR
        _ocr = RapidOCR()
    resultat, _ = _ocr(reduire(img, 1600))
    return [ligne[1] for ligne in (resultat or []) if ligne and len(ligne) > 1]


def dates_dans(texte):
    """Toutes les dates lisibles d'un texte : 12/03/1990, 1990-03-12, 12 MARS 1990…"""
    trouvees = set()
    t = normaliser(texte)
    brut = sans_accents(texte).upper()
    for j, m, a in re.findall(r'\b(\d{1,2})[./\- ](\d{1,2})[./\- ](\d{4})\b', brut):
        trouvees.add((int(a), int(m), int(j)))
    for a, m, j in re.findall(r'\b(\d{4})[./\- ](\d{1,2})[./\- ](\d{1,2})\b', brut):
        trouvees.add((int(a), int(m), int(j)))
    for j, mot, a in re.findall(r'\b(\d{1,2}) ([A-Z]{3,9}) (\d{4})\b', t):
        if mot in MOIS:
            trouvees.add((int(a), MOIS[mot], int(j)))
    return trouvees


# ------------------------------------------------------------------ MRZ
def plus_mois(d, n):
    m = d.month - 1 + n
    a, m = d.year + m // 12, m % 12 + 1
    return datetime.date(a, m, min(d.day, calendar.monthrange(a, m)[1]))


def chiffre_controle(chaine):
    poids = (7, 3, 1)
    total = 0
    for i, c in enumerate(chaine):
        if c.isdigit():
            v = int(c)
        elif 'A' <= c <= 'Z':
            v = ord(c) - 55
        else:
            v = 0
        total += v * poids[i % 3]
    return str(total % 10)


def date_mrz(aammjj, siecle_futur=False):
    try:
        a, m, j = int(aammjj[:2]), int(aammjj[2:4]), int(aammjj[4:6])
        annee_courante = datetime.date.today().year % 100
        if siecle_futur:
            a += 2000
        else:
            a += 1900 if a > annee_courante else 2000
        return datetime.date(a, m, j)
    except (ValueError, TypeError):
        return None


def mrz(lignes):
    """La bande MRZ (TD3 : passeport, 2 × 44 ; TD1 : carte, 3 × 30), si elle se lit."""
    propres = []
    for l in lignes:
        l = sans_accents(l).upper().replace('«', '<').replace(' ', '')
        if l.count('<') >= 2 and re.fullmatch(r'[A-Z0-9<]{25,46}', l):
            propres.append(l)
    for i in range(len(propres) - 1):
        l1, l2 = propres[i], propres[i + 1]
        if len(l1) >= 42 and len(l2) >= 42:           # TD3
            l1, l2 = l1.ljust(44, '<')[:44], l2.ljust(44, '<')[:44]
            numero, naissance, expiration = l2[0:9], l2[13:19], l2[21:27]
            valide = (chiffre_controle(numero) == l2[9] and chiffre_controle(naissance) == l2[19]
                      and chiffre_controle(expiration) == l2[27])
            noms = l1[5:].split('<<', 1)
            return {'type': 'TD3', 'valide': valide, 'numero': numero.replace('<', ''),
                    'naissance': date_mrz(naissance), 'expiration': date_mrz(expiration, True),
                    'nom': noms[0].replace('<', ' ').strip(),
                    'prenoms': (noms[1] if len(noms) > 1 else '').replace('<', ' ').strip()}
        if 28 <= len(l1) <= 31 and i + 2 < len(propres):  # TD1
            l1, l2, l3 = l1.ljust(30, '<')[:30], l2.ljust(30, '<')[:30], propres[i + 2].ljust(30, '<')[:30]
            numero, naissance, expiration = l1[5:14], l2[0:6], l2[8:14]
            valide = (chiffre_controle(numero) == l1[14] and chiffre_controle(naissance) == l2[6]
                      and chiffre_controle(expiration) == l2[14])
            noms = l3.split('<<', 1)
            return {'type': 'TD1', 'valide': valide, 'numero': numero.replace('<', ''),
                    'naissance': date_mrz(naissance), 'expiration': date_mrz(expiration, True),
                    'nom': noms[0].replace('<', ' ').strip(),
                    'prenoms': (noms[1] if len(noms) > 1 else '').replace('<', ' ').strip()}
    return None


# ------------------------------------------------------------------ le dossier
def verifier(d):
    aujourdhui = datetime.date.today()
    limite = plus_mois(aujourdhui, MOIS_AVANT_EXPIRATION)

    # 1. Les photos : présentes, assez grandes, nettes, ni trop sombres ni brûlées.
    images = {k: charger(d.get(k)) for k in ('recto', 'verso', 'selfie', 'doc_entreprise')}
    illisibles = []
    for cle, libelle in (('recto', 'Recto'), ('verso', 'Verso'), ('selfie', 'Selfie')):
        if not d.get(cle):
            continue
        img = images[cle]
        if img is None:
            illisibles.append(libelle)
            continue
        if cle == 'selfie':
            continue    # jugé sur le visage (plus bas) : un mur uni derrière le rendait « flou »
        q = qualite(img)
        detail = 'netteté {:.0f}, lumière {:.0f}, {} px'.format(q['nettete'], q['lumiere'], q['cote'])
        if q['nettete'] < NETTETE_ILLISIBLE or q['lumiere'] < 25 or q['lumiere'] > 245:
            illisibles.append(libelle)
            noter('qualite_' + cle, libelle + ' lisible', 'echec', detail)
        elif q['nettete'] < NETTETE_FLOUE or (cle != 'selfie' and q['cote'] < COTE_MIN):
            noter('qualite_' + cle, libelle + ' lisible', 'alerte', 'photo floue ou petite — ' + detail)
        else:
            noter('qualite_' + cle, libelle + ' lisible', 'ok', detail)
    for libelle in illisibles:
        if not any(c['libelle'] == libelle + ' lisible' for c in controles):
            noter('qualite_' + libelle.lower(), libelle + ' lisible', 'echec', 'fichier absent ou illisible')

    # 2. Le visage du selfie, puis celui de la pièce, puis leur ressemblance.
    selfie_img, selfie_visages = (None, [])
    if images['selfie'] is not None:
        selfie_img, selfie_visages = visages(images['selfie'])
    if not selfie_visages:
        noter('visage_selfie', 'Visage sur le selfie', 'echec', 'aucun visage trouvé')
    elif len(selfie_visages) > 1 and selfie_visages[1][2] * selfie_visages[1][3] > 0.35 * selfie_visages[0][2] * selfie_visages[0][3]:
        noter('visage_selfie', 'Visage sur le selfie', 'alerte', '{} visages'.format(len(selfie_visages)))
    else:
        noter('visage_selfie', 'Visage sur le selfie', 'ok', 'confiance {:.2f}'.format(float(selfie_visages[0][14])))

    selfie_net = True
    if selfie_visages:
        n = nettete_visage(selfie_img, selfie_visages[0])
        lum = qualite(images['selfie'])['lumiere']
        detail = 'netteté du visage {:.0f}, lumière {:.0f}'.format(n, lum)
        if n < SELFIE_ILLISIBLE or lum < 25 or lum > 245:
            noter('qualite_selfie', 'Selfie lisible', 'echec', detail)
        elif n < SELFIE_FLOU:
            noter('qualite_selfie', 'Selfie lisible', 'alerte', 'visage flou — ' + detail)
        else:
            noter('qualite_selfie', 'Selfie lisible', 'ok', detail)
        selfie_net = n >= SELFIE_FLOU
    elif images['selfie'] is not None:
        noter('qualite_selfie', 'Selfie lisible', 'echec', 'pas de visage à juger')

    piece_img, piece_visages = (None, [])
    if images['recto'] is not None:
        piece_img, piece_visages = visages_piece(images['recto'])
    if not piece_visages:
        noter('visage_piece', 'Photo sur la pièce', 'alerte', 'aucun visage trouvé sur le recto')
    else:
        noter('visage_piece', 'Photo sur la pièce', 'ok', 'confiance {:.2f}'.format(float(piece_visages[0][14])))

    # La photo d'identité imprimée sur la pièce doit être nette : floue, la
    # comparaison ne vaut rien (même personne à 0,19 le 24 sept.).
    piece_nette = True
    if piece_visages:
        n = nettete_visage(piece_img, piece_visages[0])
        piece_nette = n >= PHOTO_PIECE_FLOUE
        noter('photo_piece_nette', 'Photo de la pièce nette', 'ok' if piece_nette else 'alerte',
              'netteté {:.0f}'.format(n) + ('' if piece_nette else ' — trop floue pour comparer les visages'))

    ressemblance = None
    if selfie_visages and piece_visages:
        import cv2
        reco, a = empreinte(selfie_img, selfie_visages[0])
        _, b = empreinte(piece_img, piece_visages[0])
        ressemblance = float(reco.match(a, b, cv2.FaceRecognizerSF_FR_COSINE))
        detail = 'score {:.2f}'.format(ressemblance)
        ecarts = points_differents(selfie_visages[0], piece_visages[0])
        if ressemblance >= MEME_PERSONNE:
            noter('ressemblance', 'Même personne', 'ok', detail)
        elif ressemblance >= PROBABLE and piece_nette and selfie_net and not ecarts:
            # Score moyen : les points du visage (yeux, nez, bouche) tranchent.
            noter('ressemblance', 'Même personne', 'ok', detail + ', points du visage concordants')
        elif ressemblance < AUTRE_PERSONNE and piece_nette and selfie_net:
            noter('ressemblance', 'Même personne', 'echec', 'visages différents — ' + detail)
        elif not (piece_nette and selfie_net):
            # Une photo floue : on ne conclut pas à deux personnes différentes.
            noter('ressemblance', 'Même personne', 'alerte', 'photo floue — ' + detail)
        else:
            noter('ressemblance', 'Même personne', 'alerte', detail + ' — points différents : ' + ', '.join(ecarts))
    else:
        noter('ressemblance', 'Même personne', 'ignore', 'visages non comparables')

    # 3. Ce qui se lit sur la pièce.
    lignes = lire(images['recto']) + lire(images['verso'])
    texte = ' '.join(lignes)
    mots = set(normaliser(texte).split())
    if len(normaliser(texte)) < 15:
        noter('lecture', 'Texte de la pièce', 'alerte', 'presque rien de lisible')
    else:
        noter('lecture', 'Texte de la pièce', 'ok', '{} mots lus'.format(len(mots)))

    zone = mrz(lignes)

    # Le nom et les prénoms, à la lettre près : dans la ligne des noms de la MRZ
    # (ses « < » souvent lus « K »), ou tels quels dans le texte imprimé.
    noms_mrz = noms_dans_mrz(normaliser(d.get('nom')).split(), normaliser(d.get('prenom')).split(), lignes)
    for cle, libelle, valeur in (('nom', 'Nom sur la pièce', d.get('nom')), ('prenom', 'Prénom sur la pièce', d.get('prenom'))):
        attendus = normaliser(valeur).split()
        if not attendus:
            noter(cle, libelle, 'ignore', 'non déclaré')
            continue
        if noms_mrz:
            noter(cle, libelle, 'ok', normaliser(valeur) + ' (MRZ)')
        elif mots_sur_piece(attendus, lignes):
            noter(cle, libelle, 'ok', normaliser(valeur))
        else:
            noter(cle, libelle, 'alerte', '« {} » ne se lit pas tel quel sur la pièce'.format(normaliser(valeur)))

    numero = alnum(d.get('doc_numero'))
    if not numero:
        noter('numero', 'Numéro de la pièce', 'ignore', 'non déclaré')
    elif numero_sur_piece(numero, lignes, zone):
        noter('numero', 'Numéro de la pièce', 'ok', numero)
    else:
        noter('numero', 'Numéro de la pièce', 'alerte', numero + ' ne se lit pas tel quel sur la pièce')

    naissance = None
    try:
        naissance = datetime.date.fromisoformat(d.get('date_naissance') or '')
    except ValueError:
        pass
    if naissance:
        age = aujourdhui.year - naissance.year - ((aujourdhui.month, aujourdhui.day) < (naissance.month, naissance.day))
        noter('age', 'Âge du titulaire', 'ok' if age >= AGE_MIN else 'echec', '{} ans'.format(age))
        lues = dates_dans(texte)
        if zone and zone['valide'] and zone['naissance']:
            lues.add((zone['naissance'].year, zone['naissance'].month, zone['naissance'].day))
        if (naissance.year, naissance.month, naissance.day) in lues:
            noter('naissance', 'Date de naissance sur la pièce', 'ok', naissance.strftime('%d/%m/%Y'))
        else:
            noter('naissance', 'Date de naissance sur la pièce', 'alerte', naissance.strftime('%d/%m/%Y') + ' non retrouvée')
    else:
        noter('age', 'Âge du titulaire', 'ignore', 'date non déclarée')

    if zone is None:
        noter('mrz', 'Bande MRZ', 'ignore', 'absente ou illisible')
    elif not zone['valide']:
        noter('mrz', 'Bande MRZ', 'alerte', 'lue, mais les chiffres de contrôle ne concordent pas')
    elif zone['expiration'] and zone['expiration'] < limite:
        noter('mrz', 'Bande MRZ', 'echec', 'la pièce expire le ' + zone['expiration'].strftime('%d/%m/%Y') + ' : moins de 3 mois')
    else:
        noter('mrz', 'Bande MRZ', 'ok', zone['type'] + ', valide' + (' jusqu’au ' + zone['expiration'].strftime('%d/%m/%Y') if zone['expiration'] else ''))

    # La date d'expiration : la pièce doit rester valable au moins 3 mois.
    expiration = None
    try:
        expiration = datetime.date.fromisoformat(d.get('doc_expiration') or '')
    except ValueError:
        pass
    if not expiration:
        noter('expiration', 'Validité de la pièce', 'ignore', 'date d’expiration non déclarée')
    elif expiration < limite:
        noter('expiration', 'Validité de la pièce', 'echec', 'expire le ' + expiration.strftime('%d/%m/%Y') + ' : moins de 3 mois')
    elif zone and zone['valide'] and zone['expiration'] and zone['expiration'] != expiration:
        noter('expiration', 'Validité de la pièce', 'alerte', 'déclarée ' + expiration.strftime('%d/%m/%Y') + ', la MRZ dit ' + zone['expiration'].strftime('%d/%m/%Y'))
    elif (expiration.year, expiration.month, expiration.day) in dates_dans(texte) or (zone and zone['valide'] and zone['expiration'] == expiration):
        noter('expiration', 'Validité de la pièce', 'ok', 'jusqu’au ' + expiration.strftime('%d/%m/%Y') + ', retrouvée sur la pièce')
    else:
        noter('expiration', 'Validité de la pièce', 'alerte', 'jusqu’au ' + expiration.strftime('%d/%m/%Y') + ', non retrouvée sur la pièce')

    # La vivacité : les gestes réussis devant la caméra (tourner la tête, ouvrir la bouche).
    gestes = [g for g in (d.get('vivacite') or '').split(',') if g in ('gauche', 'droite', 'bouche')]
    noms_gestes = {'gauche': 'tête à gauche', 'droite': 'tête à droite', 'bouche': 'bouche ouverte'}
    if len(gestes) >= 2:
        noter('vivacite', 'Personne bien présente', 'ok', ', '.join(noms_gestes[g] for g in gestes))
    else:
        noter('vivacite', 'Personne bien présente', 'alerte', 'gestes non contrôlés')

    # 4. L'entreprise (compte business) : son nom sur le document joint.
    if d.get('type_compte') == 'business':
        chemin = d.get('doc_entreprise') or ''
        doc = pdf_en_image(chemin) if chemin.lower().endswith('.pdf') else images['doc_entreprise']
        if doc is None:
            noter('entreprise', 'Document de l’entreprise', 'echec', 'absent ou illisible')
        else:
            lus = set(normaliser(' '.join(lire(doc))).split())
            attendus = normaliser(d.get('entreprise')).split()
            if attendus and all(w in lus for w in attendus):
                noter('entreprise', 'Document de l’entreprise', 'ok', 'nom de l’entreprise retrouvé')
            else:
                noter('entreprise', 'Document de l’entreprise', 'alerte', 'nom de l’entreprise non retrouvé')

    return decider(ressemblance, d)


def raisons_a_corriger(ressemblance, d):
    """Tout ce qui empêche d'approuver, dit à la personne avec ce qu'elle doit
    faire (mode strict) — tout d'un coup, pour qu'elle corrige en une fois.
    Le texte déclaré « introuvable tel quel » couvre la faute de frappe comme la
    photo illisible : dans les deux cas, il faut recopier ou reprendre."""
    date = lambda cle: '/'.join(reversed((d.get(cle) or '').split('-')))
    raisons = []
    photos_en_cause = False
    if etat_de('visage_selfie') == 'alerte':
        raisons.append('plusieurs visages sur le selfie : refaites-le seul devant la caméra')
        photos_en_cause = True
    if etat_de('visage_piece') == 'alerte':
        raisons.append('votre photo n’a pas été trouvée sur la pièce : photographiez le recto en entier, sans reflet')
        photos_en_cause = True
    if etat_de('qualite_recto') == 'alerte':
        raisons.append('photo du recto floue ou trop petite : reprenez-la en remplissant le cadre')
        photos_en_cause = True
    if etat_de('photo_piece_nette') == 'alerte':
        raisons.append('photo de votre visage sur la pièce floue : reprenez le recto de plus près, bien net')
        photos_en_cause = True
    if etat_de('qualite_selfie') == 'alerte':
        raisons.append('selfie flou : refaites-le bien éclairé, sans bouger')
        photos_en_cause = True
    if not photos_en_cause and etat_de('ressemblance') == 'alerte':
        raisons.append('visage du selfie trop différent de la photo de la pièce : reprenez le recto de très près, la photo bien nette et sans reflet, puis refaites le selfie de face, bien éclairé')
    if etat_de('nom') == 'alerte':
        raisons.append('nom « {} » introuvable tel quel sur la pièce : recopiez-le lettre pour lettre'.format(normaliser(d.get('nom'))))
    if etat_de('prenom') == 'alerte':
        raisons.append('prénoms « {} » introuvables tels quels sur la pièce : recopiez-les tous, lettre pour lettre'.format(normaliser(d.get('prenom'))))
    if etat_de('numero') == 'alerte':
        raisons.append('numéro « {} » introuvable tel quel sur la pièce : recopiez-le chiffre pour chiffre'.format(re.sub(r'[^A-Za-z0-9]', '', d.get('doc_numero') or '').upper()))
    if etat_de('naissance') == 'alerte':
        raisons.append('date de naissance ({}) introuvable sur la pièce : vérifiez-la'.format(date('date_naissance')))
    if etat_de('expiration') == 'alerte':
        raisons.append('date d’expiration ({}) introuvable sur la pièce : vérifiez-la'.format(date('doc_expiration')))
    if etat_de('vivacite') == 'alerte':
        raisons.append('gestes du selfie non contrôlés : refaites le selfie en suivant les consignes')
    if etat_de('entreprise') == 'alerte':
        raisons.append('nom de l’entreprise « {} » introuvable sur le document joint : joignez un document où il apparaît'.format(normaliser(d.get('entreprise'))))
    return raisons


LIMITES_DU_MOTEUR = {
    'visage_piece': 'photo de la carte non trouvée',
    'photo_piece_nette': 'photo de la carte floue',
    'ressemblance': 'ressemblance incertaine',
    'vivacite': 'gestes non contrôlés',
    'mrz': 'bande MRZ mal lue',
}


def limites_du_moteur_seules():
    """Les seuls doutes viennent du moteur, et tout le reste concorde : la liste de
    ces doutes (vide sinon). Le texte déclaré doit se lire sur la pièce, le selfie être
    net avec un seul visage : sinon c'est à la personne de corriger."""
    doutes = [c for c in controles if c['etat'] in ('alerte', 'echec')]
    if not doutes or any(c['etat'] == 'echec' for c in doutes):
        return []
    if any(c['cle'] not in LIMITES_DU_MOTEUR for c in doutes):
        return []
    if etat_de('ressemblance') == 'alerte' and etat_de('photo_piece_nette') != 'alerte' and 'points différents' in next(
            (c['detail'] for c in controles if c['cle'] == 'ressemblance'), ''):
        return []      # deux photos nettes qui ne se ressemblent pas : à refaire, pas une limite du moteur
    if etat_de('nom') != 'ok' or etat_de('numero') != 'ok' or etat_de('qualite_selfie') != 'ok' or etat_de('visage_selfie') != 'ok':
        return []
    return [LIMITES_DU_MOTEUR[c['cle']] for c in doutes]


def decider(ressemblance, d):
    echecs = {c['cle'] for c in controles if c['etat'] == 'echec'}
    motifs = {
        'visage_selfie': 'aucun visage sur le selfie : reprenez-le, le visage bien dans l’ovale',
        'ressemblance': 'le visage du selfie ne correspond pas à la photo de la pièce',
        'age': 'le titulaire doit avoir au moins {} ans'.format(AGE_MIN),
        'expiration': 'la pièce d’identité expire dans moins de 3 mois : utilisez une pièce valable plus longtemps',
        'mrz': 'la pièce d’identité expire dans moins de 3 mois : utilisez une pièce valable plus longtemps',
        'qualite_recto': 'photo du recto illisible : reprenez-la, bien éclairée et sans reflet',
        'qualite_verso': 'photo du verso illisible : reprenez-la, bien éclairée et sans reflet',
        'qualite_selfie': 'selfie illisible : reprenez-le, bien éclairé',
        'entreprise': 'document de l’entreprise illisible : joignez-en une photo nette',
    }

    # Le score : pour l'équipe, à titre indicatif.
    poids = {'ressemblance': 35, 'nom': 15, 'prenom': 10, 'numero': 15, 'naissance': 10, 'mrz': 5,
             'qualite_recto': 4, 'qualite_selfie': 3, 'visage_selfie': 3}
    valeur = {'ok': 1.0, 'alerte': 0.4, 'ignore': 0.5, 'echec': 0.0}
    score = round(sum(p * valeur[etat_de(k)] for k, p in poids.items()) / sum(poids.values()) * 100)

    tout_concorde = (
        not echecs
        and etat_de('ressemblance') == 'ok'
        and etat_de('visage_selfie') == 'ok'
        # Tout ce qui est déclaré se lit tel quel sur la pièce : nom, prénoms,
        # numéro (qui empêche une même pièce de vérifier deux comptes), dates.
        and etat_de('nom') == 'ok'
        and etat_de('prenom') in ('ok', 'ignore')
        and etat_de('numero') == 'ok'
        and etat_de('naissance') in ('ok', 'ignore')
        and etat_de('expiration') == 'ok'
        and etat_de('photo_piece_nette') in ('ok', 'ignore')
        and etat_de('qualite_recto') == 'ok'
        and etat_de('qualite_selfie') == 'ok'
        and etat_de('entreprise') in ('ok', 'ignore')
        and etat_de('vivacite') == 'ok'
    )
    if tout_concorde:
        return {'decision': 'approuver', 'score': score, 'motif': None, 'controles': controles}

    # Les fautes nettes d'abord (dans l'ordre de `motifs`), puis, en mode
    # strict, tout ce qu'il y a à corriger ; au plus quatre raisons.
    raisons = []
    for cle, texte in motifs.items():
        if cle in echecs and texte not in raisons:
            raisons.append(texte)
    if echecs and not raisons:
        raisons.append('dossier non conforme')
    if d.get('strict') and not raisons and limites_du_moteur_seules():
        # Tout ce que la personne a déclaré se lit sur la pièce ; seul le moteur n'a pas pu
        # conclure sur les photos (photo de carte non trouvée ou floue, gestes non contrôlés
        # parce que le détecteur du téléphone n'a pas chargé). Ce n'est pas sa faute :
        # l'équipe regarde, on ne lui fait pas tout recommencer (17 oct. 2026).
        return {'decision': 'manuel', 'score': score, 'motif': 'à vérifier par l’équipe : ' + ', '.join(limites_du_moteur_seules()), 'controles': controles}
    if d.get('strict'):
        raisons += [r for r in raisons_a_corriger(ressemblance, d) if r not in raisons]
        raisons = raisons or ['dossier non confirmé : reprenez les photos, bien éclairées']
    if raisons:
        return {'decision': 'refuser', 'score': score, 'motif': ' ; '.join(raisons[:4]), 'controles': controles}

    return {'decision': 'manuel', 'score': score, 'motif': 'à vérifier par l’équipe', 'controles': controles}


def main():
    try:
        dossier = json.loads(sys.stdin.read() or '{}')
    except ValueError:
        print(json.dumps({'erreur': 'entrée JSON invalide'}))
        return 2
    try:
        import cv2  # noqa: F401
        import numpy  # noqa: F401
        if not (os.path.exists(YUNET) and os.path.exists(SFACE)):
            raise ImportError('modèles de visage absents de ' + MODELES)
    except ImportError as e:
        print(json.dumps({'erreur': 'moteur incomplet : ' + str(e)}, ensure_ascii=False))
        return 3
    try:
        resultat = verifier(dossier)
    except Exception as e:  # jamais de plantage muet : l'équipe tranchera
        resultat = {'decision': 'manuel', 'score': 0, 'motif': 'erreur du moteur : ' + str(e)[:200], 'controles': controles}
    print(json.dumps(resultat, ensure_ascii=False))
    return 0


if __name__ == '__main__':
    sys.exit(main())
