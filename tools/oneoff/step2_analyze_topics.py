import re
from collections import defaultdict

with open('extracted_sentences.txt', 'r', encoding='utf-8') as f:
    text = f.read()

entries = re.findall(r'\[(\d+)\] ([^\n]+)\n(.*?)(?=\n\n\[|\Z)', text, re.DOTALL)

print(f"Total entries: {len(entries)}")

# Let's inspect unique sentences
unique_sentences = {}
for num, page, s in entries:
    s_clean = s.strip()
    if s_clean not in unique_sentences:
        unique_sentences[s_clean] = []
    unique_sentences[s_clean].append(page)

print(f"Unique sentences: {len(unique_sentences)}")
