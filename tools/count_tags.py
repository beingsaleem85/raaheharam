import glob, os, re

files = sorted(glob.glob('public_html/storage/content/bodies/*/*.html'))
tag_pat = re.compile(r'<span class=["\']verify["\'](?:\s+data-fact=["\']([^"\']*)["\'])?>\s*\[VERIFY\]\s*</span>')

total = 0
for f in files:
    content = open(f, 'r', encoding='utf-8').read()
    matches = list(tag_pat.finditer(content))
    total += len(matches)

print(f"Total verify tags across 29 bodies: {total}")
