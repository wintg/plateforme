"""
Allège un GLB de personnage sortie de convertir.py, sans perte visible :
  - animations ramenées à 15 images/s (la dernière image est gardée : la boucle reste juste) ;
  - canaux immobiles retirés (os qui ne bougent pas) ou réduits à deux clés ;
  - clés superflues retirées (interpolation linéaire, tolérance très faible) ;
  - rotations stockées en entiers 16 bits normalisés (permis par glTF 2.0 pour les rotations) ;
  - textures ramenées à une taille maximale (JPEG ; PNG en palette s'il y a de la transparence).
python -I alleger.py <entree.glb> <sortie.glb> [--texture 1024] [--fps 15]
"""
import sys, json, struct, io
import numpy as np
from PIL import Image

TYPES = {'SCALAR': 1, 'VEC2': 2, 'VEC3': 3, 'VEC4': 4, 'MAT4': 16}
COMPOSANTES = {5126: np.float32, 5123: np.uint16, 5125: np.uint32, 5121: np.uint8, 5122: np.int16, 5120: np.int8}


def lire(chemin):
    b = open(chemin, 'rb').read()
    _, _, lon = struct.unpack('<III', b[:12])
    off, j, binaire = 12, None, b''
    while off < lon:
        l, t = struct.unpack('<II', b[off:off + 8])
        data = b[off + 8:off + 8 + l]
        if t == 0x4E4F534A:
            j = json.loads(data)
        elif t == 0x004E4942:
            binaire = data
        off += 8 + l
    return j, binaire


def ecrire(chemin, j, binaire):
    js = json.dumps(j, separators=(',', ':')).encode()
    js += b' ' * ((4 - len(js) % 4) % 4)
    binaire += b'\0' * ((4 - len(binaire) % 4) % 4)
    total = 12 + 8 + len(js) + 8 + len(binaire)
    with open(chemin, 'wb') as f:
        f.write(struct.pack('<III', 0x46546C67, 2, total))
        f.write(struct.pack('<II', len(js), 0x4E4F534A)); f.write(js)
        f.write(struct.pack('<II', len(binaire), 0x004E4942)); f.write(binaire)


def main():
    args = sys.argv[1:]
    entree, sortie = args[0], args[1]
    taille = int(args[args.index('--texture') + 1]) if '--texture' in args else 1024
    fps = float(args[args.index('--fps') + 1]) if '--fps' in args else 15.0
    j, binaire = lire(entree)
    vues = [binaire[v.get('byteOffset', 0):v.get('byteOffset', 0) + v['byteLength']] for v in j['bufferViews']]

    def tableau(i):
        a = j['accessors'][i]
        v = j['bufferViews'][a['bufferView']]
        n = TYPES[a['type']]
        dt = COMPOSANTES[a['componentType']]
        brut = np.frombuffer(vues[a['bufferView']], dtype=dt, offset=a.get('byteOffset', 0), count=a['count'] * n)
        x = brut.reshape(a['count'], n).astype(np.float64)
        if a.get('normalized'):
            x /= {np.int16: 32767.0, np.int8: 127.0, np.uint16: 65535.0, np.uint8: 255.0}[dt]
        return x

    def ajouter(x, composante, type_, normalise=False, bornes=False):
        dt = COMPOSANTES[composante]
        if normalise:
            x = np.round(np.clip(x, -1, 1) * 32767)
        donnees = np.ascontiguousarray(x.astype(dt)).tobytes()
        vues.append(donnees)
        j['bufferViews'].append({'buffer': 0, 'byteLength': len(donnees)})
        acc = {'bufferView': len(j['bufferViews']) - 1, 'componentType': composante, 'count': len(x), 'type': type_}
        if normalise:
            acc['normalized'] = True
        if bornes:
            acc['min'] = [float(v) for v in x.min(axis=0)]
            acc['max'] = [float(v) for v in x.max(axis=0)]
        j['accessors'].append(acc)
        return len(j['accessors']) - 1

    noeuds = j.get('nodes', [])
    repos = {'translation': [0, 0, 0], 'rotation': [0, 0, 0, 1], 'scale': [1, 1, 1]}
    avant_cles = apres_cles = 0
    for anim in j.get('animations', []):
        canaux, echant = [], []
        cache_temps = {}
        for c in anim['channels']:
            s = anim['samplers'][c['sampler']]
            if s.get('interpolation', 'LINEAR') == 'CUBICSPLINE':
                canaux.append(c); echant.append(s); continue
            t = tableau(s['input'])[:, 0]
            v = tableau(s['output'])
            chemin = c['target']['path']
            n = TYPES[{'rotation': 'VEC4', 'translation': 'VEC3', 'scale': 'VEC3'}.get(chemin, 'SCALAR')]
            if chemin == 'weights':
                canaux.append(c); echant.append(s); continue
            avant_cles += len(t)
            # 1. Grille à `fps` images/s (première et dernière clé gardées).
            pas = 1.0 / fps
            garde = [0]
            for i in range(1, len(t) - 1):
                if t[i] - t[garde[-1]] >= pas - 1e-4:
                    garde.append(i)
            if len(t) > 1:
                garde.append(len(t) - 1)
            t2, v2 = t[garde], v[garde]
            if chemin == 'rotation':
                # Même hémisphère d'une clé à l'autre (interpolation propre).
                for i in range(1, len(v2)):
                    if np.dot(v2[i], v2[i - 1]) < 0:
                        v2[i] = -v2[i]
            tol = 4e-4 if chemin == 'rotation' else 2e-4
            noeud = noeuds[c['target']['node']]
            base = np.array(noeud.get(chemin, repos[chemin]), dtype=np.float64)
            immobile = np.abs(v2 - v2[0]).max() < tol
            if immobile:
                ecart = min(np.abs(v2[0] - base).max(), np.abs(-v2[0] - base).max() if chemin == 'rotation' else 9)
                if ecart < tol:
                    continue                      # l'os reste au repos : canal inutile
                cle = ('2', float(t2[0]), float(t2[-1]))
                if cle not in cache_temps:
                    cache_temps[cle] = ajouter(np.array([[t2[0]], [t2[-1]]]), 5126, 'SCALAR', bornes=True)
                entree_i = cache_temps[cle]
                v3 = np.vstack([v2[0], v2[0]])
            else:
                # 2. Clés superflues : on retire celles que l'interpolation linéaire retrouve.
                garde2 = [0]
                for i in range(1, len(t2) - 1):
                    a, b = garde2[-1], i + 1
                    f = ((t2[a + 1:b] - t2[a]) / (t2[b] - t2[a]))[:, None]
                    if np.abs(v2[a] + (v2[b] - v2[a]) * f - v2[a + 1:b]).max() > tol:
                        garde2.append(i)
                garde2.append(len(t2) - 1)
                t3, v3 = t2[garde2], v2[garde2]
                cle = tuple(np.round(t3, 4))
                if cle not in cache_temps:
                    cache_temps[cle] = ajouter(t3.reshape(-1, 1), 5126, 'SCALAR', bornes=True)
                entree_i = cache_temps[cle]
            apres_cles += len(v3)
            if chemin == 'rotation':
                v3 = v3 / np.linalg.norm(v3, axis=1, keepdims=True)
                sortie_i = ajouter(v3, 5122, 'VEC4', normalise=True)
            else:
                sortie_i = ajouter(v3, 5126, 'VEC3')
            echant.append({'input': entree_i, 'output': sortie_i, 'interpolation': 'LINEAR'})
            canaux.append({'sampler': len(echant) - 1, 'target': c['target']})
        # Les échantillonneurs gardés tels quels (rares) : réindexer.
        for k, c in enumerate(canaux):
            c['sampler'] = k
        anim['channels'], anim['samplers'] = canaux, echant

    # Textures.
    for img in j.get('images', []):
        if 'bufferView' not in img:
            continue
        im = Image.open(io.BytesIO(vues[img['bufferView']]))
        alpha = im.mode in ('RGBA', 'LA') or 'transparency' in im.info
        im = im.convert('RGBA' if alpha else 'RGB')
        if max(im.size) > taille:
            im = im.resize((taille, taille), Image.LANCZOS)
        tampon = io.BytesIO()
        if alpha:
            im.quantize(colors=256, method=Image.Quantize.FASTOCTREE, dither=Image.Dither.NONE).save(tampon, 'PNG', optimize=True)
            img['mimeType'] = 'image/png'
        else:
            im.save(tampon, 'JPEG', quality=84, optimize=True, progressive=False)
            img['mimeType'] = 'image/jpeg'
        vues[img['bufferView']] = tampon.getvalue()
        j['bufferViews'][img['bufferView']]['byteLength'] = len(tampon.getvalue())

    # Accesseurs encore utilisés, puis vues, puis tampon reconstruit.
    utilises = set()
    for m in j.get('meshes', []):
        for p in m['primitives']:
            utilises.update(p['attributes'].values())
            if 'indices' in p:
                utilises.add(p['indices'])
            for cible in p.get('targets', []):
                utilises.update(cible.values())
    for s in j.get('skins', []):
        if 'inverseBindMatrices' in s:
            utilises.add(s['inverseBindMatrices'])
    for a in j.get('animations', []):
        for s in a['samplers']:
            utilises.update((s['input'], s['output']))
    ordre = sorted(utilises)
    carte_a = {a: i for i, a in enumerate(ordre)}
    j['accessors'] = [j['accessors'][a] for a in ordre]
    for m in j.get('meshes', []):
        for p in m['primitives']:
            p['attributes'] = {k: carte_a[v] for k, v in p['attributes'].items()}
            if 'indices' in p:
                p['indices'] = carte_a[p['indices']]
            if 'targets' in p:
                p['targets'] = [{k: carte_a[v] for k, v in c.items()} for c in p['targets']]
    for s in j.get('skins', []):
        if 'inverseBindMatrices' in s:
            s['inverseBindMatrices'] = carte_a[s['inverseBindMatrices']]
    for a in j.get('animations', []):
        for s in a['samplers']:
            s['input'], s['output'] = carte_a[s['input']], carte_a[s['output']]

    vues_utilisees = set()
    for a in j['accessors']:
        if 'bufferView' in a:
            vues_utilisees.add(a['bufferView'])
        sp = a.get('sparse')
        if sp:
            vues_utilisees.update((sp['indices']['bufferView'], sp['values']['bufferView']))
    for img in j.get('images', []):
        if 'bufferView' in img:
            vues_utilisees.add(img['bufferView'])
    ordre_v = sorted(vues_utilisees)
    carte_v = {v: i for i, v in enumerate(ordre_v)}
    nouveau = bytearray()
    bvs = []
    for v in ordre_v:
        while len(nouveau) % 8:
            nouveau += b'\0'
        bv = dict(j['bufferViews'][v])
        bv['byteOffset'] = len(nouveau)
        bv['byteLength'] = len(vues[v])
        nouveau += vues[v]
        bvs.append(bv)
    j['bufferViews'] = bvs
    for a in j['accessors']:
        if 'bufferView' in a:
            a['bufferView'] = carte_v[a['bufferView']]
        sp = a.get('sparse')
        if sp:
            sp['indices']['bufferView'] = carte_v[sp['indices']['bufferView']]
            sp['values']['bufferView'] = carte_v[sp['values']['bufferView']]
    for img in j.get('images', []):
        if 'bufferView' in img:
            img['bufferView'] = carte_v[img['bufferView']]
    j['buffers'] = [{'byteLength': len(nouveau)}]
    ecrire(sortie, j, bytes(nouveau))
    print(f'{entree} -> {sortie} : {len(binaire) // 1024} Ko -> {len(nouveau) // 1024} Ko ; clés {avant_cles} -> {apres_cles}')


main()
