import glob
import re

files = sorted(glob.glob('public_html/storage/content/bodies/*/*.html'))

for f in files:
    with open(f, 'r', encoding='utf-8') as fp:
        c = fp.read()
    for m in re.finditer(r':\s*<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>', c):
        start = max(0, m.start() - 50)
        end = min(len(c), m.end() + 50)
        snippet = c[start:end].replace('\n', ' ')
        print(f"[{f}] {snippet}")
