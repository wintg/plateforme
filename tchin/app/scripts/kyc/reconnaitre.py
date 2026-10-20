#!/usr/bin/env python3
"""
Le paiement par visage (20 oct. 2026) : mesurer les images prises au TPE du marchand.

Entrée (JSON sur stdin) : { "images": [chemin, ...] }
Sortie (JSON) : { "images": [ {lisible, visages, confiance, nettete, tour, taille, empreinte}, ... ] }

Même mesure que l'enregistrement du visage (visage.py : YuNet + SFace). La recherche du
compte et la décision se font en PHP (App\\Services\\PaiementsVisage).
"""
import json
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import verifier as v  # noqa: E402
import visage  # noqa: E402
import vivant  # noqa: E402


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
        sortie = []
        for c in (d.get('images') or []):
            m = visage.analyser(c)
            if m.get('visages'):   # le détecteur photo / écran (vivant.py)
                base = v.reduire(v.charger(c), 1280)
                _, trouves = v.visages(base)
                if trouves:
                    m['vivant'] = vivant.score(base, trouves[0])
            sortie.append(m)
        print(json.dumps({'images': sortie}))
    except Exception as e:  # jamais de plantage muet
        print(json.dumps({'erreur': 'moteur : ' + str(e)[:200]}))
    return 0


if __name__ == '__main__':
    sys.exit(main())
