import re

# 1. umrah-ka-tareeqa: complete sentence
f1 = 'public_html/storage/content/bodies/guides/umrah-ka-tareeqa.html'
with open(f1, 'r', encoding='utf-8') as f:
    c1 = f.read()
c1 = c1.replace(
    'Jahaz ka pilot Miqat ka ailan karta hai:</p>',
    'Jahaz ka pilot Miqat se qabal parwaz mein ailan karta hai, jis ke baad musafir ko parwaz ke dauran hi apni niyat aur Talbiyah mukammal karni hoti hai.</p>'
)
with open(f1, 'w', encoding='utf-8') as f:
    f.write(c1)
print("Fixed umrah-ka-tareeqa.")

# 2. hajj-vs-umrah: remove leading digits from H2
f2 = 'public_html/storage/content/bodies/guides/hajj-vs-umrah.html'
with open(f2, 'r', encoding='utf-8') as f:
    c2 = f.read()
c2 = re.sub(r'<h2>\s*\d+\.\s*(.*?)</h2>', r'<h2>\1</h2>', c2)
with open(f2, 'w', encoding='utf-8') as f:
    f.write(c2)
print("Fixed hajj-vs-umrah.")

# 3. best-time-to-perform-umrah: replace 'ultimate' and remove leading digits from H2
f3 = 'public_html/storage/content/bodies/guides/best-time-to-perform-umrah.html'
with open(f3, 'r', encoding='utf-8') as f:
    c3 = f.read()
c3 = c3.replace('the ultimate spiritual aspiration', 'a deeply cherished spiritual aspiration')
c3 = re.sub(r'<h2>\s*\d+\.\s*(.*?)</h2>', r'<h2>\1</h2>', c3)
with open(f3, 'w', encoding='utf-8') as f:
    f.write(c3)
print("Fixed best-time-to-perform-umrah.")
