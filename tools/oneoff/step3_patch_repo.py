p = 'public_html/includes/content-repository.php'
with open(p, 'r', encoding='utf-8') as f:
    text = f.read()

target = "$draftJson['settings']['lucky_draw'] = array_merge($draftJson['settings']['lucky_draw'] ?? [], $data);\n            }"
replacement = """$draftJson['settings']['lucky_draw'] = array_merge($draftJson['settings']['lucky_draw'] ?? [], $data);
            } elseif ($type === 'review_signoff') {
                $draftJson['review_signoff'] = array_merge($draftJson['review_signoff'] ?? [], $data);
            }"""

if target in text:
    text = text.replace(target, replacement, 1)
    with open(p, 'w', encoding='utf-8') as f:
        f.write(text)
    print("Updated content-repository.php successfully")
else:
    print("Target not found")
