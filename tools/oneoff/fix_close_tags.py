import glob
import re

# 1. Fix umrah-packing-checklist.html
# Context: 'scissors, nail clippers, and razors (check-in baggage only [VERIFY]) in cabin hand luggage.'
f1 = 'public_html/storage/content/bodies/guides/umrah-packing-checklist.html'
with open(f1, 'r', encoding='utf-8') as fp:
    c1 = fp.read()

pattern1 = r'scissors \(check-in baggage only\)<span[^>]*>\[VERIFY\]</span>,\s*nail clippers \(check-in baggage only\)<span[^>]*>\[VERIFY\]</span>,\s*and razors \(check-in baggage only\)\s*<span[^>]*>\[VERIFY\]</span>'
repl1 = 'scissors, nail clippers, and razors (check-in baggage only <span class="verify" data-fact="F-13">[VERIFY]</span>)'
c1 = re.sub(pattern1, repl1, c1)

# Also fix dangling colon ':.' in checklist
c1 = c1.replace(':.', '.')
c1 = c1.replace(': .', '.')

with open(f1, 'w', encoding='utf-8') as fp:
    fp.write(c1)
print("Fixed umrah-packing-checklist.html")

# 2. Fix 15-days-umrah-package.html
# Context: 'SAR 150 to SAR 250 per seat [VERIFY] (SAR 300 to SAR 500 for the pair [VERIFY]).'
# Put one tag on the claim:
f2 = 'public_html/storage/content/bodies/services/15-days-umrah-package.html'
with open(f2, 'r', encoding='utf-8') as fp:
    c2 = fp.read()

c2 = re.sub(
    r'SAR 150 to SAR 250 per seat\s*<span[^>]*>\[VERIFY\]</span>\s*\(SAR 300 to SAR 500 for the pair<span[^>]*>\[VERIFY\]</span>\)',
    'SAR 150 to SAR 250 per seat (SAR 300 to SAR 500 for the pair <span class="verify" data-fact="F-18">[VERIFY]</span>)',
    c2
)
with open(f2, 'w', encoding='utf-8') as fp:
    fp.write(c2)
print("Fixed 15-days-umrah-package.html")

# 3. Fix umrah-packages.html
# Remove duplicate adjacent tag:
f3 = 'public_html/storage/content/bodies/services/umrah-packages.html'
with open(f3, 'r', encoding='utf-8') as fp:
    c3 = fp.read()

c3 = re.sub(
    r'<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>\s*<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>',
    '<span class="verify" data-fact="F-18">[VERIFY]</span>',
    c3
)
with open(f3, 'w', encoding='utf-8') as fp:
    fp.write(c3)
print("Fixed umrah-packages.html")
