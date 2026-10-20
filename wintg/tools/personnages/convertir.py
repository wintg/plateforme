"""
Convertit les personnages Rocketbox (FBX, MIT) en GLB pour le web, avec leurs animations.
Lancer avec Blender 5.1 :
  blender -b --python convertir.py -- <source> <textures> <anims> <sortie> [noms]
<textures> : sortie de textures.py (un dossier par rôle). Ensuite, alleger.py sur chaque GLB.
Les animations viennent de Assets/Animations/all_animations_max_motextr_static (et _xy pour les
marches, déjà « sur place ») ; le fichier X.max.fbx est rangé sous <anims>/X.fbx.
"""
import bpy, bmesh, sys, os

args = sys.argv[sys.argv.index('--') + 1:]
src, textures, anims, sortie = args[:4]
SEULEMENT = set(args[4].split(',')) if len(args) > 4 else None

F_PARLE = ['f_gestic_talk_neutral_01', 'f_gestic_listen_neutral_01']
M_PARLE = ['m_gestic_talk_neutral_01', 'm_gestic_listen_accept_01']
# rôle : (modèle, fichier FBX (None = <modèle>.fbx), animations)
PERSOS = {
    # Yawa : attente, salut discret (hochement), parler, écouter, présenter, inviter à s'asseoir.
    'hotesse':   ('Business_Female_01', 'Business_Female_01_facial.fbx',
                  ['f_idle_neutral_01', 'f_gestic_listen_accept_01', 'f_wave_01', *F_PARLE,
                   'f_gestic_presentation_right_01', 'f_invite_sit']),
    # Kossi (et l'agent de dépose) : uniforme bleu nuit, visage de Male_Adult_12.
    'garde':     ('Security_Male_01', None,
                  ['m_idle_neutral_04', 'm_idle_waiting_01', *M_PARLE, 'm_gestic_presentation_right_01']),
    # Le chauffeur : costume sombre, chemise blanche, visage de Male_Adult_18.
    'chauffeur': ('Business_Male_05', None, ['m_sit_chair_idle_neutral_01']),
    # Le visiteur du salon, le coursier : tenue de ville, visage de Business_Male_05.
    'visiteur':  ('Male_Adult_12', None, ['m_sit_chair_idle_neutral_01', 'm_idle_waiting_01', 'm_walk_neutral']),
    'employe':   ('Male_Adult_18', None,
                  ['m_work_table', 'm_sit_table_idle_neutral_01', 'm_idle_neutral_04', *M_PARLE, 'm_walk_neutral']),
    'employee':  ('Female_Adult_11', None, ['f_work_table', 'f_idle_neutral_01', *F_PARLE, 'f_walk_neutral']),
    # Afi, l'assistante de direction : chemisier anthracite, pantalon noir (casquette retirée).
    'afi':       ('Pilot_Female_02', 'Pilot_Female_02_facial.fbx',
                  ['f_idle_neutral_01', 'f_walk_neutral', 'f_gestic_listen_accept_01', 'f_wave_02', *F_PARLE,
                   'f_gestic_presentation_right_01', 'f_knock_door']),
}
# Dossier de textures (textures.py) de chaque rôle.
TEXTURES = {'garde': 'kossi'}
# Les expressions gardées (le reste alourdirait le fichier) : visèmes, clignements, mâchoire, sourire.
GARDER = ('AA_VI_', 'AK_09_EyeBlinkLeft', 'AK_10_EyeBlinkRight', 'AK_25_JawOpen', 'AK_44_MouthSmileLeft', 'AK_45_MouthSmileRight', 'AK_03_BrowInnerUp')


def importer(chemin):
    avant = set(bpy.data.objects)
    bpy.ops.import_scene.fbx(filepath=chemin)
    return [o for o in bpy.data.objects if o not in avant]


def retirer_materiau(meshes, mot):
    """Supprime les faces d'un matériau (la casquette du modèle de pilote, par exemple)."""
    for o in meshes:
        idx = [i for i, m in enumerate(o.data.materials) if m and mot in m.name]
        if not idx:
            continue
        bm = bmesh.new(); bm.from_mesh(o.data)
        faces = [f for f in bm.faces if f.material_index in idx]
        bmesh.ops.delete(bm, geom=faces, context='FACES')
        bm.to_mesh(o.data); bm.free()
        for i in sorted(idx, reverse=True):
            o.data.materials.pop(index=i)
        print('  retiré :', mot, len(faces), 'faces')


def refaire_materiaux(role):
    dossier = os.path.join(textures, TEXTURES.get(role, role))
    for m in bpy.data.materials:
        if not m.use_nodes:
            continue
        cle = 'opacity' if 'opacity' in m.name else 'head' if 'head' in m.name else 'equipment' if 'equipment' in m.name else 'body'
        fichier = next((f for f in os.listdir(dossier) if cle in f), None)
        nt = m.node_tree
        nt.nodes.clear()
        sortie_mat = nt.nodes.new('ShaderNodeOutputMaterial')
        bsdf = nt.nodes.new('ShaderNodeBsdfPrincipled')
        bsdf.inputs['Roughness'].default_value = 0.62
        if 'Specular IOR Level' in bsdf.inputs:
            bsdf.inputs['Specular IOR Level'].default_value = 0.35
        nt.links.new(bsdf.outputs['BSDF'], sortie_mat.inputs['Surface'])
        if fichier:
            img = bpy.data.images.load(os.path.join(dossier, fichier))
            n = nt.nodes.new('ShaderNodeTexImage'); n.image = img
            nt.links.new(n.outputs['Color'], bsdf.inputs['Base Color'])
            if cle == 'opacity':
                nt.links.new(n.outputs['Alpha'], bsdf.inputs['Alpha'])
                try:
                    m.blend_method = 'HASHED'
                except Exception:
                    pass
        print('  matériau', m.name, '->', fichier)


def alleger_expressions(meshes):
    for o in meshes:
        sk = o.data.shape_keys
        if not sk:
            continue
        bpy.context.view_layer.objects.active = o
        for i in range(len(sk.key_blocks) - 1, 0, -1):
            k = sk.key_blocks[i]
            if not k.name.startswith(GARDER):
                o.active_shape_key_index = i
                bpy.ops.object.shape_key_remove()
        print('  expressions gardées', len(o.data.shape_keys.key_blocks) - 1)


def assigner(arm, action, piste):
    ad = arm.animation_data or arm.animation_data_create()
    t = ad.nla_tracks.new()
    t.name = piste
    s = t.strips.new(piste, int(action.frame_range[0]), action)
    if hasattr(s, 'action_slot') and action.slots:
        try:
            s.action_slot = action.slots[0]
        except Exception:
            pass
    t.mute = False


for nom, (perso, fbx, liste) in PERSOS.items():
    if SEULEMENT and nom not in SEULEMENT:
        continue
    print('==', nom, perso)
    bpy.ops.wm.read_factory_settings(use_empty=True)
    objets = importer(os.path.join(src, perso, 'Export', fbx or perso + '.fbx'))
    arm = next(o for o in objets if o.type == 'ARMATURE')
    meshes = [o for o in objets if o.type == 'MESH']
    # La pose de liaison importée ne sert pas.
    for a in list(bpy.data.actions):
        bpy.data.actions.remove(a)
    if arm.animation_data:
        arm.animation_data.action = None
    retirer_materiau(meshes, 'hat')
    refaire_materiaux(nom)
    alleger_expressions(meshes)
    for anim in liste:
        nouveaux = importer(os.path.join(anims, anim + '.fbx'))
        a_arm = next((o for o in nouveaux if o.type == 'ARMATURE'), None)
        action = a_arm.animation_data.action if a_arm and a_arm.animation_data else None
        if not action:
            for o in nouveaux:
                bpy.data.objects.remove(o, do_unlink=True)
            continue
        debut, fin = int(action.frame_range[0]), int(action.frame_range[1])
        # Reciblage : chaque os de l'avatar copie l'orientation (et le bassin la position)
        # de l'os du même nom, dans l'espace du monde ; puis on « cuit » le résultat.
        for pb in arm.pose.bones:
            if pb.name not in a_arm.pose.bones:
                continue
            c = pb.constraints.new('COPY_ROTATION')
            c.target = a_arm; c.subtarget = pb.name
            if pb.name == 'Bip01 Pelvis':
                c2 = pb.constraints.new('COPY_LOCATION')
                c2.target = a_arm; c2.subtarget = pb.name
        bpy.ops.object.select_all(action='DESELECT')
        arm.select_set(True)
        bpy.context.view_layer.objects.active = arm
        bpy.ops.object.mode_set(mode='POSE')
        bpy.ops.pose.select_all(action='SELECT')
        bpy.ops.nla.bake(frame_start=debut, frame_end=fin, step=2, only_selected=False, visual_keying=True,
                         clear_constraints=True, use_current_action=False, bake_types={'POSE'})
        bpy.ops.object.mode_set(mode='OBJECT')
        cuite = arm.animation_data.action
        cuite.name = anim
        cuite.use_fake_user = True
        arm.animation_data.action = None
        assigner(arm, cuite, anim)
        print('  animation', anim, (debut, fin))
        for o in nouveaux:
            bpy.data.objects.remove(o, do_unlink=True)
        bpy.data.actions.remove(action)
    os.makedirs(sortie, exist_ok=True)
    bpy.ops.export_scene.gltf(
        filepath=os.path.join(sortie, nom + '.glb'), export_format='GLB',
        export_image_format='JPEG', export_jpeg_quality=82,
        export_animations=True, export_animation_mode='NLA_TRACKS',
        export_morph=True, export_morph_normal=False, export_try_sparse_sk=True,
        export_skins=True, export_yup=True, export_apply=False, export_extras=False,
        export_force_sampling=True, export_optimize_animation_size=True,
    )
    print('  ->', os.path.getsize(os.path.join(sortie, nom + '.glb')) // 1024, 'Ko')
