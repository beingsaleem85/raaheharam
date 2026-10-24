import glob
import re

files = sorted(glob.glob('public_html/storage/content/bodies/*/*.html'))
for f in files:
    with open(f, 'r', encoding='utf-8') as fp:
        c = fp.read()
    spans = list(re.finditer(r'<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>', c))
    for i in range(len(spans) - 1):
        dist = spans[i+1].start() - spans[i].end()
        if dist < 40:
            print(f"[{f}] dist={dist}")
            print("  Context:", repr(c[max(0, spans[i].start()-30):min(len(c), spans[i+1].end()+30)]))
