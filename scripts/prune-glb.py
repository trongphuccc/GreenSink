"""Cắt bớt node thừa của 1 tệp .glb (mảng tường, khung âm tường, tủ...) mà giữ nguyên byte lưới/texture gốc.

Chạy: python scripts/prune-glb.py <vào.glb> <ra.glb> "<regex tên node cần bỏ>" "<ghi công/giấy phép>"
Regex rỗng = giữ nguyên. Chỉ dùng thư viện chuẩn. (Đợt 6 – xem assets/models/CREDITS.md)
"""
import json, re, struct, sys


def read(path):
    b = open(path, 'rb').read()
    assert b[:4] == b'glTF', 'not a GLB'
    n = struct.unpack('<I', b[12:16])[0]
    j = json.loads(b[20:20 + n])
    o = 20 + n
    bn = struct.unpack('<I', b[o:o + 4])[0]
    return j, b[o + 8:o + 8 + bn]


def prune(j, bin_, drop):
    rx = re.compile(drop, re.I) if drop else None
    nodes = j['nodes']
    keep = set()

    def walk(i):
        if rx and rx.search(nodes[i].get('name', '')) and not nodes[i].get('children'):
            return
        keep.add(i)
        for c in nodes[i].get('children', []):
            walk(c)
    for r in j['scenes'][j.get('scene', 0)]['nodes']:
        walk(r)

    remap = {}
    out = {k: [] for k in ('nodes', 'meshes', 'accessors', 'bufferViews', 'materials', 'textures', 'images', 'samplers')}
    blob = bytearray()

    def view(i):
        key = ('bufferViews', i)
        if key in remap:
            return remap[key]
        v = dict(j['bufferViews'][i])
        data = bin_[v.get('byteOffset', 0):v.get('byteOffset', 0) + v['byteLength']]
        while len(blob) % 4:
            blob.append(0)
        v['byteOffset'] = len(blob)
        v['buffer'] = 0
        blob.extend(data)
        remap[key] = len(out['bufferViews'])
        out['bufferViews'].append(v)
        return remap[key]

    def acc(i):
        key = ('accessors', i)
        if key in remap:
            return remap[key]
        a = dict(j['accessors'][i])
        if 'bufferView' in a:
            a['bufferView'] = view(a['bufferView'])
        remap[key] = len(out['accessors'])
        out['accessors'].append(a)
        return remap[key]

    def tex(i):
        key = ('textures', i)
        if key in remap:
            return remap[key]
        t = dict(j['textures'][i])
        if 'source' in t:
            s = ('images', t['source'])
            if s not in remap:
                im = dict(j['images'][t['source']])
                if 'bufferView' in im:
                    im['bufferView'] = view(im['bufferView'])
                remap[s] = len(out['images'])
                out['images'].append(im)
            t['source'] = remap[s]
        if 'sampler' in t:
            s = ('samplers', t['sampler'])
            if s not in remap:
                remap[s] = len(out['samplers'])
                out['samplers'].append(j['samplers'][t['sampler']])
            t['sampler'] = remap[s]
        remap[key] = len(out['textures'])
        out['textures'].append(t)
        return remap[key]

    def fix_tex(o):
        if isinstance(o, dict):
            for k, v in o.items():
                if isinstance(v, dict) and 'index' in v and k.endswith('Texture'):
                    v['index'] = tex(v['index'])
                fix_tex(v)
        elif isinstance(o, list):
            for v in o:
                fix_tex(v)

    def mat(i):
        key = ('materials', i)
        if key in remap:
            return remap[key]
        m = json.loads(json.dumps(j['materials'][i]))
        fix_tex(m)
        remap[key] = len(out['materials'])
        out['materials'].append(m)
        return remap[key]

    def mesh(i):
        key = ('meshes', i)
        if key in remap:
            return remap[key]
        m = json.loads(json.dumps(j['meshes'][i]))
        for p in m['primitives']:
            p['attributes'] = {k: acc(v) for k, v in p['attributes'].items()}
            if 'indices' in p:
                p['indices'] = acc(p['indices'])
            if 'material' in p:
                p['material'] = mat(p['material'])
            assert 'targets' not in p, 'morph targets not supported'
        remap[key] = len(out['meshes'])
        out['meshes'].append(m)
        return remap[key]

    nmap = {i: k for k, i in enumerate(sorted(keep))}
    for i in sorted(keep):
        n = dict(nodes[i])
        if 'children' in n:
            n['children'] = [nmap[c] for c in n['children'] if c in keep]
            if not n['children']:
                del n['children']
        if 'mesh' in n:
            n['mesh'] = mesh(n['mesh'])
        assert 'skin' not in n, 'skins not supported'
        out['nodes'].append(n)

    res = {k: v for k, v in j.items() if k not in out and k not in ('scenes', 'buffers', 'animations')}
    res.update({k: v for k, v in out.items() if v})
    res['scenes'] = [{'nodes': [nmap[r] for r in j['scenes'][j.get('scene', 0)]['nodes'] if r in keep]}]
    res['scene'] = 0
    while len(blob) % 4:
        blob.append(0)
    res['buffers'] = [{'byteLength': len(blob)}]
    return res, bytes(blob)


def write(path, j, bin_):
    js = json.dumps(j, separators=(',', ':'), ensure_ascii=False).encode()
    js += b' ' * (-len(js) % 4)
    total = 12 + 8 + len(js) + 8 + len(bin_)
    with open(path, 'wb') as f:
        f.write(struct.pack('<4sII', b'glTF', 2, total))
        f.write(struct.pack('<I4s', len(js), b'JSON') + js)
        f.write(struct.pack('<I4s', len(bin_), b'BIN\x00') + bin_)


if __name__ == '__main__':
    src, dst, drop, credit = sys.argv[1:5]
    j, b = read(src)
    j2, b2 = prune(j, b, drop)
    j2.setdefault('asset', {})['copyright'] = credit
    write(dst, j2, b2)
    print(dst, len(open(dst, 'rb').read()), 'bytes,', len(j2['nodes']), 'nodes:', [n.get('name') for n in j2['nodes']])
