import os
import glob
import re

services_dir = "public_html/storage/content/bodies/services"
files = sorted(glob.glob(os.path.join(services_dir, "*.html")))
print(f"Total service files: {len(files)}")

h2_sequences = {}
closing_sentences = {}
faq_questions = {}

for f in files:
    slug = os.path.splitext(os.path.basename(f))[0]
    with open(f, "r", encoding="utf-8") as fp:
        html = fp.read()
    
    # Check H2s
    h2s = tuple(re.findall(r'<h2[^>]*>(.*?)</h2>', html, re.IGNORECASE))
    h2_clean = tuple(re.sub(r'<[^>]+>', '', h).strip() for h in h2s)
    h2_sequences[slug] = h2_clean
    
    # Check closing sentence / paragraph
    p_tags = re.findall(r'<p[^>]*>(.*?)</p>', html, re.DOTALL | re.IGNORECASE)
    if p_tags:
        last_p = re.sub(r'<[^>]+>', '', p_tags[-1]).strip()
        closing_sentences[slug] = last_p
    else:
        closing_sentences[slug] = ""
        
    # Check FAQs
    faqs = re.findall(r'<summary[^>]*>(.*?)</summary>', html, re.DOTALL | re.IGNORECASE)
    faqs_clean = [re.sub(r'<[^>]+>', '', q).strip() for q in faqs]
    faq_questions[slug] = faqs_clean

# Check H2 uniqueness
print("\n--- Checking H2 Sequence Uniqueness ---")
h2_counts = {}
for slug, seq in h2_sequences.items():
    h2_counts[seq] = h2_counts.get(seq, []) + [slug]

for seq, slugs in h2_counts.items():
    if len(slugs) > 1:
        print(f"DUPLICATE H2 SEQUENCE across {slugs}: {seq}")
    else:
        print(f"OK H2 Sequence for {slugs[0]} ({len(seq)} H2s)")

# Check closing sentences uniqueness
print("\n--- Checking Closing Sentences Uniqueness ---")
close_counts = {}
for slug, sentence in closing_sentences.items():
    close_counts[sentence] = close_counts.get(sentence, []) + [slug]

for sentence, slugs in close_counts.items():
    if len(slugs) > 1:
        print(f"DUPLICATE Closing Sentence across {slugs}: {sentence[:60]}...")
    else:
        print(f"OK Closing Sentence for {slugs[0]}: {sentence[:60]}...")

# Check FAQ uniqueness (at least 3 unique per page)
print("\n--- Checking FAQ Uniqueness ---")
all_faqs = []
for qlist in faq_questions.values():
    all_faqs.extend(qlist)

faq_freq = {}
for q in all_faqs:
    faq_freq[q] = faq_freq.get(q, 0) + 1

for slug, qlist in faq_questions.items():
    unique_count = sum(1 for q in qlist if faq_freq[q] == 1)
    print(f"Service [{slug}]: {len(qlist)} FAQs, {unique_count} completely unique to this page")
    if unique_count < 3:
        print(f"  WARNING: Fewer than 3 unique FAQs in {slug}!")

print("\nAudit check completed.")
