import os, sys

def safe_replace(file_path, old_text, new_text):
    assert os.path.exists(file_path), f"File not found: {file_path}"
    orig_size = os.path.getsize(file_path)
    assert orig_size > 0, f"Original file is 0 bytes: {file_path}"
    
    with open(file_path, 'r', encoding='utf-8') as f:
        content = f.read()
    
    if old_text not in content:
        raise ValueError(f"Target text not found in {file_path}:\n{old_text}")
    
    new_content = content.replace(old_text, new_text, 1)
    
    tmp_path = file_path + '.tmp'
    with open(tmp_path, 'w', encoding='utf-8', newline='') as f:
        f.write(new_content)
    
    new_size = os.path.getsize(tmp_path)
    assert new_size > 0, f"Temporary file is 0 bytes: {tmp_path}"
    
    os.replace(tmp_path, file_path)
    final_size = os.path.getsize(file_path)
    print(f"Successfully updated {file_path}: original {orig_size} bytes -> final {final_size} bytes")

if __name__ == '__main__':
    # Update dashboard.php
    safe_replace(
        'public_html/admin-editor/dashboard.php',
        "$ldFile = dirname(__DIR__) . '/storage/data/lucky_draw_entries.json';",
        "$ldFile = STORAGE_ROOT . '/data/lucky_draw_entries.json';"
    )
    # Update editor-upload.php
    safe_replace(
        'public_html/api/editor-upload.php',
        "$versionsLogoDir = dirname(__DIR__) . '/storage/versions/logos';",
        "$versionsLogoDir = STORAGE_ROOT . '/versions/logos';"
    )
