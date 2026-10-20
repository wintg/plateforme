#!/usr/bin/env python3
"""
Le moteur résident des visages (20 oct. 2026) : pour que le paiement par visage et le contrôle
« un visage = un seul compte » restent rapides avec un million de comptes.

Il tourne en permanence (lancé et surveillé par `php artisan visages:moteur`, chaque minute) et
écoute sur un socket Unix privé (storage/app/private/visages/moteur.sock, droits 600). Il garde :
  - les modèles YuNet + SFace chargés une fois (plus de démarrage de Python à chaque image) ;
  - l'empreinte moyenne de chaque visage ACTIF, normée, dans une matrice float32 en mémoire
    (1 000 000 de visages = 512 Mo ; une recherche = un produit matrice-vecteur, ≈ 50 ms).
Rien n'est écrit sur le disque : les empreintes restent chiffrées en base (Laravel), c'est PHP
qui les déchiffre et les envoie. Au redémarrage, la matrice est vide et PHP la recharge.

Protocole : une ligne JSON par requête, une ligne JSON par réponse.
  {"op": "ping"}                                   -> {"ok": true, "instance": "...", "taille": N}
  {"op": "analyser", "images": [chemin, ...]}      -> {"ok": true, "images": [mesures comme visage.analyser]}
  {"op": "charger", "entrees": [[user, b64], ...]} -> {"ok": true, "taille": N}   (ajoute ou remplace)
  {"op": "retirer", "users": [user, ...]}          -> {"ok": true, "taille": N}
  {"op": "chercher", "vecteur": b64, "k": 3, "exclure": [user]} -> {"ok": true, "resultats": [[user, score], ...]}
b64 = 128 float32 en little-endian, encodés en base64.
"""
import base64
import json
import os
import socketserver
import sys
import threading
import time
import uuid

import numpy as np

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import verifier as v  # noqa: E402

DIM = 128


class Index:
    """Une ligne par compte : l'empreinte moyenne normée. Les lignes libérées sont réutilisées."""

    def __init__(self):
        self.verrou = threading.RLock()
        self.cap = 1024
        self.mat = np.zeros((self.cap, DIM), dtype=np.float32)
        self.users = np.full(self.cap, -1, dtype=np.int64)
        self.ligne = {}          # user -> ligne
        self.libres = []
        self.fin = 0             # première ligne jamais utilisée

    def taille(self):
        return len(self.ligne)

    def _place(self):
        if self.libres:
            return self.libres.pop()
        if self.fin >= self.cap:
            nouv = self.cap * 2
            self.mat = np.vstack([self.mat, np.zeros((nouv - self.cap, DIM), dtype=np.float32)])
            self.users = np.concatenate([self.users, np.full(nouv - self.cap, -1, dtype=np.int64)])
            self.cap = nouv
        self.fin += 1
        return self.fin - 1

    def charger(self, entrees):
        with self.verrou:
            for user, vec in entrees:
                user = int(user)
                x = np.asarray(vec, dtype=np.float32)
                n = float(np.linalg.norm(x))
                if x.shape != (DIM,) or n == 0:
                    continue
                i = self.ligne.get(user)
                if i is None:
                    i = self._place()
                    self.ligne[user] = i
                self.mat[i] = x / n
                self.users[i] = user

    def retirer(self, users):
        with self.verrou:
            for user in users:
                i = self.ligne.pop(int(user), None)
                if i is not None:
                    self.mat[i] = 0
                    self.users[i] = -1
                    self.libres.append(i)

    def chercher(self, vec, k=3, exclure=()):
        x = np.asarray(vec, dtype=np.float32)
        n = float(np.linalg.norm(x))
        if x.shape != (DIM,) or n == 0 or not self.ligne:
            return []
        x = x / n
        with self.verrou:
            scores = self.mat[:self.fin] @ x
            users = self.users[:self.fin]
            scores = np.where(users >= 0, scores, -2.0)
            for u in exclure or ():
                i = self.ligne.get(int(u))
                if i is not None:
                    scores[i] = -2.0
            k = max(1, min(int(k), len(scores)))
            meilleurs = np.argpartition(-scores, k - 1)[:k]
            meilleurs = meilleurs[np.argsort(-scores[meilleurs])]
            return [[int(users[i]), round(float(scores[i]), 4)] for i in meilleurs if users[i] >= 0]


# Les modèles, chargés une fois (verifier.py les recrée à chaque appel).
_reco = None
_detecteurs = {}


def _visages(img):
    import cv2
    petit = v.reduire(img, 1280)
    h, w = petit.shape[:2]
    det = _detecteurs.get((w, h))
    if det is None:
        det = cv2.FaceDetectorYN.create(v.YUNET, '', (w, h), 0.75, 0.3, 5000)
        if len(_detecteurs) > 20:
            _detecteurs.clear()
        _detecteurs[(w, h)] = det
    _, trouves = det.detect(petit)
    if trouves is None:
        return petit, []
    return petit, sorted(list(trouves), key=lambda f: f[2] * f[3], reverse=True)


def _empreinte(img, visage):
    global _reco
    import cv2
    if _reco is None:
        _reco = cv2.FaceRecognizerSF.create(v.SFACE, '')
    return _reco, _reco.feature(_reco.alignCrop(img, visage))


v.visages = _visages
v.empreinte = _empreinte
import visage  # noqa: E402  (après le remplacement : il appelle v.visages / v.empreinte)
import vivant  # noqa: E402  (le détecteur photo / écran)


def analyser_tpe(chemin):
    """Les mesures de visage.analyser, plus « vivant » : vraie personne (1) ou photo / écran (0)."""
    m = visage.analyser(chemin)
    if m.get('visages'):
        img = v.charger(chemin)
        base = v.reduire(img, 1280)
        _, trouves = _visages(base)
        if trouves:
            m['vivant'] = vivant.score(base, trouves[0])
    return m

INDEX = Index()
INSTANCE = uuid.uuid4().hex[:12]
VERROU_MODELES = threading.Lock()


def vecteur(b64):
    return np.frombuffer(base64.b64decode(b64), dtype='<f4')


def traiter(req):
    op = req.get('op')
    if op == 'ping':
        return {'ok': True, 'instance': INSTANCE, 'taille': INDEX.taille()}
    if op == 'analyser':
        with VERROU_MODELES:
            f = analyser_tpe if req.get('vivant') else visage.analyser
            return {'ok': True, 'images': [f(c) for c in (req.get('images') or [])]}
    if op == 'charger':
        INDEX.charger([(u, vecteur(b)) for u, b in (req.get('entrees') or [])])
        return {'ok': True, 'taille': INDEX.taille()}
    if op == 'retirer':
        INDEX.retirer(req.get('users') or [])
        return {'ok': True, 'taille': INDEX.taille()}
    if op == 'chercher':
        t = time.time()
        r = INDEX.chercher(vecteur(req['vecteur']), req.get('k', 3), req.get('exclure') or [])
        return {'ok': True, 'resultats': r, 'ms': round((time.time() - t) * 1000, 1), 'taille': INDEX.taille()}
    return {'ok': False, 'erreur': 'opération inconnue'}


class Gestion(socketserver.StreamRequestHandler):
    def handle(self):
        for ligne in self.rfile:
            try:
                rep = traiter(json.loads(ligne))
            except Exception as e:  # jamais de plantage muet
                rep = {'ok': False, 'erreur': str(e)[:200]}
            self.wfile.write((json.dumps(rep) + '\n').encode())
            self.wfile.flush()


class Serveur(socketserver.ThreadingMixIn, socketserver.UnixStreamServer):
    daemon_threads = True


def main():
    chemin = sys.argv[1]
    if os.path.exists(chemin):
        os.unlink(chemin)
    ancien = os.umask(0o177)
    srv = Serveur(chemin, Gestion)
    os.umask(ancien)
    os.chmod(chemin, 0o600)
    srv.serve_forever()


if __name__ == '__main__':
    main()
