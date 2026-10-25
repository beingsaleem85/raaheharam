with open('tools/test-apache-deploy-modes.php', 'r', encoding='utf-8') as f:
    c = f.read()

target = "$uploadSuccess = !empty($jsonUp['success']) && !empty($jsonUp['name']) && file_exists($pkgDir . '/public_html/assets/img/' . $jsonUp['name']);"
replacement = """$uploadedFilename = $jsonUp['filename'] ?? ($jsonUp['name'] ?? '');
$uploadedFile = $pkgDir . '/public_html/assets/img/' . $uploadedFilename;
$uploadSuccess = !empty($jsonUp['success']) && !empty($uploadedFilename) && file_exists($uploadedFile);"""

assert target in c, "target not found"
c = c.replace(target, replacement, 1)

with open('tools/test-apache-deploy-modes.php', 'w', encoding='utf-8', newline='') as f:
    f.write(c)

print("Fixed filename check in test-apache-deploy-modes.php")
