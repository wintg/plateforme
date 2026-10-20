"""
Le détecteur photo / écran (20 oct. 2026) : une vraie personne devant la caméra, ou une photo
imprimée, un écran, une vidéo tendue devant ?

Deux modèles « Silent-Face » (Minivision, licence Apache 2.0, convertis en ONNX par
github.com/yakhyo/face-anti-spoofing) : MiniFASNetV2 (cadrage 2,7 × le visage) et MiniFASNetV1SE
(cadrage 4 ×), en entrée 80 × 80, BGR, sans normalisation. Sortie : 3 classes, la 1 = vrai visage.
On fait la moyenne des deux probabilités « vrai ». Lancé par OpenCV (cv2.dnn), sans GPU.
"""
import os

import numpy as np

ICI = os.path.dirname(os.path.abspath(__file__))
MODELES = [
    (os.path.join(ICI, 'modeles', 'MiniFASNetV2.onnx'), 2.7),
    (os.path.join(ICI, 'modeles', 'MiniFASNetV1SE.onnx'), 4.0),
]
_reseaux = None


def pret():
    return all(os.path.exists(m) for m, _ in MODELES)


def _charger():
    global _reseaux
    if _reseaux is None:
        import cv2
        _reseaux = [(cv2.dnn.readNetFromONNX(m), s) for m, s in MODELES]
    return _reseaux


def _cadrer(img, visage, echelle):
    import cv2
    h, w = img.shape[:2]
    x, y, bw, bh = [float(v) for v in visage[:4]]
    if bw <= 0 or bh <= 0:
        return None
    s = min((h - 1) / bh, (w - 1) / bw, echelle)
    cx, cy = x + bw / 2, y + bh / 2
    nw, nh = bw * s, bh * s
    x1, y1 = max(0, int(cx - nw / 2)), max(0, int(cy - nh / 2))
    x2, y2 = min(w - 1, int(cx + nw / 2)), min(h - 1, int(cy + nh / 2))
    morceau = img[y1:y2 + 1, x1:x2 + 1]
    if morceau.size == 0:
        return None
    return cv2.resize(morceau, (80, 80))


def score(img, visage):
    """Probabilité (0 à 1) que ce soit une vraie personne ; None si on ne peut pas mesurer."""
    if not pret():
        return None
    probs = []
    for reseau, echelle in _charger():
        morceau = _cadrer(img, visage, echelle)
        if morceau is None:
            return None
        x = np.transpose(morceau.astype(np.float32), (2, 0, 1))[None]
        reseau.setInput(x)
        z = reseau.forward()[0]
        e = np.exp(z - z.max())
        probs.append(float(e[1] / e.sum()))
    return round(sum(probs) / len(probs), 4)
