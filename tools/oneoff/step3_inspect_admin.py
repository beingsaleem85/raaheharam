import re, sys
sys.stdout.reconfigure(encoding='utf-8')

with open('public_html/admin-editor/dashboard.php', 'r', encoding='utf-8') as f:
    text = f.read()

nav_items = re.findall(r'<a href="#([^"]+)"[^>]*class="nav-tab"[^>]*>(.*?)</a>', text)
for href, label in nav_items:
    clean_label = re.sub(r'<[^>]+>', '', label).strip()
    print(f"#{href}: {clean_label}")
