with open('public_html/includes/content-repository.php', 'r', encoding='utf-8') as f:
    c = f.read()

target = "preg_replace('/<span class=\"verify\"[^>]*>(.*?)<\\/span>/is', '$1', $html);"
repl = "preg_replace('/<span class=\"verify\"[^>]*>.*?<\\/span>/is', '', $html);"

if target in c:
    c = c.replace(target, repl)
    with open('public_html/includes/content-repository.php', 'w', encoding='utf-8') as f:
        f.write(c)
    print("Replaced verify stripping regex successfully.")
else:
    print("Target string not found in content-repository.php")
