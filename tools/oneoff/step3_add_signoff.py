import json

p = 'public_html/storage/content/site-content.json'
with open(p, 'r', encoding='utf-8') as f:
    d = json.load(f)

if 'review_signoff' not in d:
    d['review_signoff'] = {
        'how-to-perform-umrah': {'name': '', 'date': ''},
        'umrah-ka-tareeqa': {'name': '', 'date': ''},
        'ihram-rules': {'name': '', 'date': ''},
        'umrah-for-women': {'name': '', 'date': ''},
        'hajj-vs-umrah': {'name': '', 'date': ''},
        'ramadan-umrah-packages': {'name': '', 'date': ''},
        '15-days-umrah-package': {'name': '', 'date': ''}
    }

with open(p, 'w', encoding='utf-8') as f:
    json.dump(d, f, indent=2, ensure_ascii=False)

print("Added review_signoff to site-content.json")
