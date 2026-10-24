import re

# 1. Fix checklist
f1 = 'public_html/storage/content/bodies/guides/umrah-packing-checklist.html'
with open(f1, 'r', encoding='utf-8') as fp:
    c1 = fp.read()

c1 = re.sub(r'baggage allowance\s*:\s*\.', 'baggage allowance.', c1)
c1 = re.sub(r'baggage allowance\s*:\s*<span[^>]*>\[VERIFY\]</span>\.', 'baggage allowance <span class="verify" data-fact="F-13">[VERIFY]</span>.', c1)
with open(f1, 'w', encoding='utf-8') as fp:
    fp.write(c1)
print("Updated checklist.")

# 2. Fix umrah-packages comma
f2 = 'public_html/storage/content/bodies/services/umrah-packages.html'
with open(f2, 'r', encoding='utf-8') as fp:
    c2 = fp.read()

c2 = re.sub(r'speeds up to 300 km/h\s*<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>\s*,', 'speeds up to 300 km/h<span class="verify" data-fact="F-18">[VERIFY]</span>,', c2)
with open(f2, 'w', encoding='utf-8') as fp:
    fp.write(c2)
print("Updated umrah-packages.")
