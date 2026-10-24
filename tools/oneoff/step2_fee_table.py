import re

p = 'public_html/storage/content/bodies/guides/umrah-visa-fee-pakistan.html'
with open(p, 'r', encoding='utf-8') as f:
    text = f.read()

# Replace SAR 80 - 110 and SAR 10 - 15 in the table
text = re.sub(r'<td>SAR 80 [^<]+<span class="verify"[^>]*>\[VERIFY\]</span></td>', '<td>SAR ___ <span class="verify" data-fact="F-05">[VERIFY]</span></td>', text)
text = re.sub(r'<td>SAR 10 [^<]+<span class="verify"[^>]*>\[VERIFY\]</span></td>', '<td>SAR ___ <span class="verify" data-fact="F-17">[VERIFY]</span></td>', text)

with open(p, 'w', encoding='utf-8') as f:
    f.write(text)

print("Replaced fee table entries successfully.")
