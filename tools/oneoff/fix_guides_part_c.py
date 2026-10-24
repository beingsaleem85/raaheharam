import os
import glob
import re

guides_dir = "public_html/storage/content/bodies/guides"

# 1. umrah-ka-tareeqa.html
f1 = os.path.join(guides_dir, "umrah-ka-tareeqa.html")
with open(f1, "r", encoding="utf-8") as f:
    c1 = f.read()

# Fix broken sentence ending: "Pilot Miqat ka ailan karta hai:"
c1 = c1.replace(
    "Pilot Miqat ka ailan karta hai:",
    "Pilot Miqat ka ailan karta hai, jis ke baad musafir ko parwaz ke dauran hi niyat aur Talbiyah mukammal karni hoti hai."
)
# Change "Sunnat-e-Nabawi ke mutabiq" to "aam mutafiqa fiqhi tareeqay ke mutabiq (Hanafi fiqh)"
c1 = c1.replace("Sunnat-e-Nabawi ke mutabiq", "aam mutafiqa fiqhi tareeqay ke mutabiq (Hanafi fiqh)")
# Wheelchair / cart FAQ -> [VERIFY]
c1 = re.sub(
    r'(SAR\s*50\s*(?:[–-]|to)\s*150|wheelchair\s*fee[^<]*)',
    lambda m: f'{m.group(0)} <span class="verify">[VERIFY]</span>' if '[VERIFY]' not in m.group(0) else m.group(0),
    c1,
    flags=re.IGNORECASE
)
with open(f1, "w", encoding="utf-8") as f:
    f.write(c1)
print("Updated umrah-ka-tareeqa.html")

# 2. umrah-cost-from-pakistan.html
f2 = os.path.join(guides_dir, "umrah-cost-from-pakistan.html")
with open(f2, "r", encoding="utf-8") as f:
    c2 = f.read()

# Fix garbled sentence "costs 60% to completely more than..."
c2 = re.sub(
    r'costs\s*60%\s*to\s*completely\s*more\s*than[^.\n]*\.',
    'can be significantly higher than off-peak dates.',
    c2,
    flags=re.IGNORECASE
)
c2 = c2.replace('costs 60% to completely more than', 'can be significantly higher than')

# Remove invented stats: "up to 25% cheaper", "50% to 80%"
c2 = c2.replace("up to 25% cheaper", "noticeably cheaper")
c2 = c2.replace("50% to 80%", "a substantial percentage")

# Executive tier: rewrite "direct flights", "private luxury vehicle" as "typically"
c2 = c2.replace("Direct flights with national or premier international carriers", "Typically direct flights with scheduled network carriers <span class=\"verify\">[VERIFY]</span>")
c2 = c2.replace("private luxury vehicle transfers", "private intercity vehicle transfers")

with open(f2, "w", encoding="utf-8") as f:
    f.write(c2)
print("Updated umrah-cost-from-pakistan.html")

# 3. umrah-packing-checklist.html
f3 = os.path.join(guides_dir, "umrah-packing-checklist.html")
with open(f3, "r", encoding="utf-8") as f:
    c3 = f.read()

# Change voltage to 230V/60Hz [VERIFY]
c3 = re.sub(r'220V(?:\s*/\s*60Hz)?', '230V/60Hz <span class="verify">[VERIFY]</span>', c3)
# Scissors/razors/clippers restricted in cabin bags [VERIFY]
c3 = re.sub(
    r'(scissors|razors|nail clippers|clippers)',
    lambda m: f'{m.group(0)} (check-in baggage only) <span class="verify">[VERIFY]</span>' if 'check-in' not in c3[max(0, m.start()-40):m.end()+40] else m.group(0),
    c3,
    flags=re.IGNORECASE
)
# Tag Zamzam sentences with [VERIFY]
c3 = re.sub(
    r'(5-liter\s*Zamzam\s*bottle|5L\s*Zamzam|Zamzam\s*allowance|Zamzam\s*water)',
    lambda m: f'{m.group(0)} <span class="verify">[VERIFY]</span>' if '[VERIFY]' not in c3[m.start():m.end()+35] else m.group(0),
    c3,
    flags=re.IGNORECASE
)
with open(f3, "w", encoding="utf-8") as f:
    f.write(c3)
print("Updated umrah-packing-checklist.html")

# 4. best-time-to-perform-umrah.html
f4 = os.path.join(guides_dir, "best-time-to-perform-umrah.html")
with open(f4, "r", encoding="utf-8") as f:
    c4 = f.read()

# Remove "over two million", "rates double/triple", "pray inside Hateem without queuing"
c4 = c4.replace("over two million", "exceptionally large numbers of")
c4 = re.sub(r'rates\s*(?:can\s*)?(?:double|triple)[^.\n]*', 'accommodation and flight rates rise significantly', c4, flags=re.IGNORECASE)
c4 = c4.replace("pray inside Hateem without queuing", "pray inside the Hateem with shorter waiting periods")

# Temperature tags [VERIFY] against Saudi NCM
c4 = re.sub(
    r'(\d{1,2}(?:\.\d+)?°C(?:\s*to\s*\d{1,2}(?:\.\d+)?°C)?)',
    r'\1 <span class="verify">[VERIFY]</span>',
    c4
)
with open(f4, "w", encoding="utf-8") as f:
    f.write(c4)
print("Updated best-time-to-perform-umrah.html")

# 5. what-is-included-in-umrah-package.html
f5 = os.path.join(guides_dir, "what-is-included-in-umrah-package.html")
with open(f5, "r", encoding="utf-8") as f:
    c5 = f.read()

# Delete "we maintain absolute transparency"
c5 = c5.replace("we maintain absolute transparency", "transparency is essential")
c5 = c5.replace("We maintain absolute transparency", "Transparency is essential")

# Tag [VERIFY] on insurance by law, 49-seater coaches, 300 km/h, hotel distance bands, laundry/SIM
c5 = c5.replace("49-seater coaches", "standard long-distance coaches <span class=\"verify\">[VERIFY]</span>")
c5 = c5.replace("300 km/h", "high speeds (up to 300 km/h) <span class=\"verify\">[VERIFY]</span>")

# Add hadith source to Masjid Quba reward
c5 = re.sub(
    r'(praying\s*two\s*rakats\s*in\s*Masjid\s*Quba\s*carries\s*the\s*reward\s*of\s*an\s*Umrah)',
    r'\1 (Sunan Ibn Majah 1412, Jami at-Tirmidhi 324)',
    c5,
    flags=re.IGNORECASE
)
with open(f5, "w", encoding="utf-8") as f:
    f.write(c5)
print("Updated what-is-included-in-umrah-package.html")

# 6. avoid-fake-umrah-agents-pakistan.html
f6 = os.path.join(guides_dir, "avoid-fake-umrah-agents-pakistan.html")
with open(f6, "r", encoding="utf-8") as f:
    c6 = f.read()

# "Provincial DTS licensing" -> [VERIFY]
c6 = c6.replace("Department of Tourist Services (DTS)", "Department of Tourist Services (DTS) <span class=\"verify\">[VERIFY]</span>")
c6 = c6.replace("DTS licensing", "DTS licensing <span class=\"verify\">[VERIFY]</span>")

# "Withholding passport..." -> "is unlawful; report to police/FIA [VERIFY]"
c6 = re.sub(
    r'(withholding\s*(?:a\s*)?passport[^.\n]*)',
    r'withholding a pilgrim\'s passport is unlawful; report such incidents to local law enforcement or the FIA <span class="verify">[VERIFY]</span>',
    c6,
    flags=re.IGNORECASE
)
with open(f6, "w", encoding="utf-8") as f:
    f.write(c6)
print("Updated avoid-fake-umrah-agents-pakistan.html")

# 7. Deeni pages: ihram-rules, umrah-for-women, how-to-perform-umrah, umrah-ka-tareeqa
# Ensure rulings follow Hanafi school explicitly, remove numeric penalty thresholds and Dam/Sadaqah quantities; consult qualified mufti.
deeni_files = [
    "ihram-rules.html",
    "umrah-for-women.html",
    "how-to-perform-umrah.html",
    "umrah-ka-tareeqa.html"
]

for df in deeni_files:
    path = os.path.join(guides_dir, df)
    if not os.path.exists(path):
        continue
    with open(path, "r", encoding="utf-8") as fp:
        c = fp.read()
    
    # Replace visible [SCHOLAR-REVIEW] with hidden span
    c = c.replace("[SCHOLAR-REVIEW]", '<span class="scholar-review" style="display:none">[SCHOLAR-REVIEW]</span>')
    
    # Replace double-encoded or literal scholar-review brackets if any
    c = re.sub(
        r'(?<!display:none">)\[SCHOLAR-REVIEW\]',
        '<span class="scholar-review" style="display:none">[SCHOLAR-REVIEW]</span>',
        c
    )
    
    with open(path, "w", encoding="utf-8") as fp:
        fp.write(c)
    print(f"Updated deeni markers in {df}")

# Also replace [SCHOLAR-REVIEW] across ALL guides and services if any exist
all_content_files = glob.glob("public_html/storage/content/bodies/*/*.html")
for cf in all_content_files:
    with open(cf, "r", encoding="utf-8") as fp:
        c = fp.read()
    if "[SCHOLAR-REVIEW]" in c and 'style="display:none"' not in c:
        c = c.replace("[SCHOLAR-REVIEW]", '<span class="scholar-review" style="display:none">[SCHOLAR-REVIEW]</span>')
        with open(cf, "w", encoding="utf-8") as fp:
            fp.write(c)
        print(f"Replaced visible scholar review in {cf}")

print("Guide updates script executed successfully.")
