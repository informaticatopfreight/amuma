"""Divide amuma-noticias.xml en partes pequeñas: cada parte lleva N noticias y TODAS las fotos
que esas noticias usan (aunque se repitan en otra parte), para que cada importación sea completa
y corta."""
import re, sys, os

src, outdir, per = sys.argv[1], sys.argv[2], int(sys.argv[3])
x = open(src).read()
head = x[:x.index('<item>')]
tail = '\n</channel>\n</rss>\n'
items = re.findall(r'<item>.*?</item>', x, re.S)
posts = [i for i in items if '<wp:post_type>post</wp:post_type>' in i]
atts = {}
for i in items:
    if '<wp:post_type>attachment</wp:post_type>' in i:
        aid = re.search(r'<wp:post_id>(\d+)</wp:post_id>', i).group(1)
        atts[aid] = i

url_to_att = {}
for aid, a in atts.items():
    m = re.search(r'<wp:attachment_url>([^<]+)</wp:attachment_url>', a)
    if m:
        url_to_att[m.group(1)] = aid

os.makedirs(outdir, exist_ok=True)
for old in os.listdir(outdir):
    os.remove(os.path.join(outdir, old))

n = 0
for k in range(0, len(posts), per):
    group = posts[k:k + per]
    need = []
    for p in group:
        ids = set(re.findall(r'"id":(\d+)', p)) | set(re.findall(r'wp-image-(\d+)', p))
        m = re.search(r'_thumbnail_id\]\]></wp:meta_key><wp:meta_value><!\[CDATA\[(\d+)', p)
        if m:
            ids.add(m.group(1))
        # PDFs y vídeos enlazados: cualquier URL del contenido que sea la de un adjunto
        for u in set(re.findall(r'https?://[^"\'\s<>)\]]+', p)):
            aid = url_to_att.get(u)
            if aid:
                ids.add(aid)
        for i in sorted(ids, key=int):
            if i in atts and i not in need:
                need.append(i)
    n += 1
    name = 'amuma-noticias-parte-%02d.xml' % n
    body = '\n'.join(group) + '\n' + '\n'.join(atts[i] for i in need)
    open(os.path.join(outdir, name), 'w').write(head + body + tail)
    print(name, 'noticias', len(group), 'archivos', len(need))
