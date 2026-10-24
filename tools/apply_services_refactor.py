# -*- coding: utf-8 -*-
import os, re

BODIES_DIR = r"public_html/storage/content/bodies/services"

# Import services_data from build_services_fix4
import sys
sys.path.insert(0, r"tools")
from build_services_fix4 import services_data

# Update umrah-packages.html in place with the specific Part B fixes
pillar_path = os.path.join(BODIES_DIR, "umrah-packages.html")
with open(pillar_path, "r", encoding="utf-8") as f:
    pillar = f.read()

# Apply pillar specific fixes
pillar = pillar.replace("private sedan/GMC", "private sedan or family vehicle")
pillar = pillar.replace("speeds up to 300 km/h", 'speeds up to 300 km/h <span class="verify">[VERIFY]</span>')
pillar = pillar.replace("free baggage on return.", 'free baggage on return <span class="verify">[VERIFY]</span>.')
pillar = pillar.replace(
    "within the renowned Abraj Al-Bait complex in Makkah and along the northern central area of Masjid an-Nabawi in Madinah, these hotels allow step-out access to prayer carpets. Rooms feature panoramic views of the Holy Ka'bah, personalized concierge assistance, 24-hour room service, and tailored transportation via private executive vehicles.",
    "within the central courtyard-adjacent tower complexes in Makkah and along the northern central area of Masjid an-Nabawi in Madinah, these hotels allow step-out access to prayer plazas. Rooms feature views of the Holy Sanctuaries, concierge assistance, and tailored transportation via private vehicles."
)
pillar = pillar.replace(
    "<h2>Plan Your Sacred Pilgrimage With Confidence</h2>\n<p>Embarking on Umrah is a life-changing spiritual journey that warrants meticulous planning and honest guidance. Whether you are traveling for the first time or returning to the Holy Sanctuaries, our team provides transparent consultation, confirmed hotel vouchers, and reliable visa assistance.</p>\n<p>Contact our advisory team today through our <a href=\"/contact\">Inquiry Desk</a> or browse our comprehensive guides to begin your pilgrimage preparations.</p>",
    "<h2>Plan Your Sacred Pilgrimage With Informed Guidance</h2>\n<p>Embarking on Umrah is a life-changing spiritual journey that warrants meticulous planning and honest guidance. Whether you are traveling for the first time or returning to the Holy Sanctuaries, our team provides transparent consultation and guidance across all package components.</p>\n<p>To discuss your pilgrimage plans and receive a transparent, itemized quotation tailored to your family's needs, contact our advisory desk through our <a href=\"/contact\">Inquiry Desk</a>.</p>"
)

services_data["umrah-packages.html"] = pillar

# Write all services
for filename, html in services_data.items():
    filepath = os.path.join(BODIES_DIR, filename)
    with open(filepath, "w", encoding="utf-8") as f:
        f.write(html)
    print(f"Written: {filename}")

print("\n--- AUDIT OF WRITTEN SERVICES ---")
BANNED_REGEX = re.compile(
    r"\b(guarantee|guaranteed|guarantees|accredited|licensed guides|vetted|personally inspected|direct contracting|our partner hotels|our ticketing department|peerless|ultimate|24 to 72 hours|Verified Traveler|Registered Umrah|Admin@|GMC|Yukon|Land Cruiser|HiAce|Innova|Fortuner|royal decree|royal decrees)\b",
    re.I
)

h2_sequences = {}
closing_sentences = {}

for filename in sorted(os.listdir(BODIES_DIR)):
    if not filename.endswith(".html"):
        continue
    filepath = os.path.join(BODIES_DIR, filename)
    with open(filepath, "r", encoding="utf-8") as f:
        c = f.read()
    
    # Word count
    plain_text = re.sub(r"<[^>]+>", " ", c)
    words = len(re.findall(r"\b[\w'-]+\b", plain_text))
    
    # Check banned
    banned_matches = BANNED_REGEX.findall(c)
    
    # Check H2s
    h2s = tuple(re.findall(r"<h2>(.*?)</h2>", c))
    h2_sequences[filename] = h2s
    
    # Check closing sentence
    paragraphs = re.findall(r"<p>(.*?)</p>", c)
    closing = paragraphs[-1].strip() if paragraphs else ""
    closing_sentences[filename] = closing
    
    print(f"{filename:35s}: {words:4d} words | H2s: {len(h2s)} | Banned: {banned_matches}")

# Check duplicate H2 sequences
print("\n--- DUPLICATE H2 SEQUENCES CHECK ---")
seq_map = {}
for fn, seq in h2_sequences.items():
    seq_map.setdefault(seq, []).append(fn)

dup_h2 = False
for seq, files in seq_map.items():
    if len(files) > 1:
        dup_h2 = True
        print(f"DUPLICATE H2 sequence between: {files}")
if not dup_h2:
    print("ALL 15 SERVICES HAVE UNIQUE H2 SEQUENCES! (PASS)")

# Check duplicate closing sentences
print("\n--- DUPLICATE CLOSING SENTENCES CHECK ---")
close_map = {}
for fn, close in closing_sentences.items():
    close_map.setdefault(close, []).append(fn)

dup_close = False
for close, files in close_map.items():
    if len(files) > 1:
        dup_close = True
        print(f"DUPLICATE CLOSING between: {files}")
if not dup_close:
    print("ALL 15 SERVICES HAVE UNIQUE CLOSING SENTENCES! (PASS)")
