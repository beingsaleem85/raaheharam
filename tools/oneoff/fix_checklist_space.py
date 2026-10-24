import re

f = 'public_html/storage/content/bodies/guides/umrah-packing-checklist.html'
with open(f, 'r', encoding='utf-8') as fp:
    c = fp.read()

c = re.sub(
    r'baggage allowance\s*<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>\s*\.',
    'baggage allowance<span class="verify" data-fact="F-13">[VERIFY]</span>.',
    c
)

with open(f, 'w', encoding='utf-8') as fp:
    fp.write(c)

print("Fixed checklist trailing space.")
