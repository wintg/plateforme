#!/usr/bin/env python3
"""
L'enregistrement du visage pour le paiement par visage (17 oct. 2026).

Entrée (JSON sur stdin) :
  { "vues": {"face1": chemin, "gauche": chemin, "droite": chemin, "face2": chemin},
    "references": {"selfie": chemin|null, "recto": chemin|null} }

Sortie (JSON) : pour chaque vue, le nombre de visages, la netteté du visage, l'angle de
la tête (« tour » : 0,5 de face, les points des yeux et du nez de YuNet), l'empreinte
SFace (128 nombres) ; pour les références (le selfie et la pièce de la vérification
d'identité), l'empreinte. Les décisions sont prises en PHP (App\\Services\\EnrolementVisage),
qui compare aussi aux visages des autres comptes.

Même moteur que la vérification d'identité (verifier.py : YuNet + SFace, OpenCV, sur le
serveur, sans IA en ligne).
"""
import json
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import verifier as v  # noqa: E402


def tour(visage):
    """L'angle de la tête : où tombe le nez entre les deux yeux (0,5 de face).
    Sur l'image de la caméra (non retournée), tourner la tête change nettement ce rapport."""
    od_x, og_x, nez_x = float(visage[4]), float(visage[6]), float(visage[8])
    ecart = og_x - od_x
    return (nez_x - od_x) / ecart if abs(ecart) > 1e-6 else 0.5


def analyser(chemin, piece=False):
    img = v.charger(chemin)
    if img is None:
        return {'lisible': False}
    if piece:
        base, trouves = v.visages_piece(img)
    else:
        base = v.reduire(img, 1280)
        _, trouves = v.visages(base)
    sortie = {'lisible': True, 'visages': len(trouves)}
    if not trouves:
        return sortie
    principal = trouves[0]
    # Un second visage compte s'il fait plus du tiers du premier (un passant au fond ne compte pas).
    sortie['visages'] = 1 + sum(1 for f in trouves[1:] if f[2] * f[3] > 0.35 * principal[2] * principal[3])
    _, emp = v.empreinte(base, principal)
    sortie.update({
        'confiance': round(float(principal[14]), 3),
        'nettete': round(v.nettete_visage(base, principal), 1),
        'tour': round(tour(principal), 3),
        'taille': round(float(principal[2]) / base.shape[1], 3),
        'empreinte': [round(float(x), 6) for x in emp.flatten()],
    })
    return sortie


def main():
    try:
        d = json.loads(sys.stdin.read() or '{}')
    except ValueError:
        print(json.dumps({'erreur': 'entrée JSON invalide'}))
        return 2
    if not (os.path.exists(v.YUNET) and os.path.exists(v.SFACE)):
        print(json.dumps({'erreur': 'modèles de visage absents'}))
        return 3
    try:
        vues = {cle: analyser(chemin) for cle, chemin in (d.get('vues') or {}).items()}
        refs = d.get('references') or {}
        references = {
            'selfie': analyser(refs['selfie']) if refs.get('selfie') else None,
            'recto': analyser(refs['recto'], piece=True) if refs.get('recto') else None,
        }
        print(json.dumps({'vues': vues, 'references': references}))
    except Exception as e:  # jamais de plantage muet
        print(json.dumps({'erreur': 'moteur : ' + str(e)[:200]}))
    return 0


if __name__ == '__main__':
    sys.exit(main())
