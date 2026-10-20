import bpy, sys
args = sys.argv[sys.argv.index('--') + 1:]
bpy.ops.wm.read_factory_settings(use_empty=True)
bpy.ops.import_scene.fbx(filepath=args[0])
for o in bpy.data.objects:
    print('OBJ', o.name, o.type, tuple(round(d, 3) for d in o.dimensions), 'parent=', o.parent.name if o.parent else None)
    if o.type == 'MESH':
        print('   polys', len(o.data.polygons), 'mats', [m.name for m in o.data.materials])
        if o.data.shape_keys:
            print('   shapekeys', [k.name for k in o.data.shape_keys.key_blocks][:80])
    if o.type == 'ARMATURE':
        print('   bones', len(o.data.bones), [b.name for b in o.data.bones][:12])
for m in bpy.data.materials:
    imgs = [n.image.filepath for n in m.node_tree.nodes if n.type == 'TEX_IMAGE' and n.image] if m.use_nodes else []
    print('MAT', m.name, imgs)
print('ACTIONS', [a.name for a in bpy.data.actions])
