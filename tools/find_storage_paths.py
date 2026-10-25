import os, re, sys

sys.stdout.reconfigure(encoding='utf-8')

targets = ['public_html', 'tools']
pattern_dirname = re.compile(r"dirname\(__DIR__\)\s*\.\s*['\"]/storage['\"]")
pattern_storage_root = re.compile(r"STORAGE_ROOT")
pattern_raw_storage = re.compile(r"['\"]/storage/[^'\"]+['\"]")

print("=== AUDIT FOR HARDCODED STORAGE PATHS ===")

for t in targets:
    for root, dirs, files in os.walk(t):
        for f in files:
            if f.endswith('.php'):
                p = os.path.join(root, f).replace('\\', '/')
                lines = open(p, 'r', encoding='utf-8', errors='ignore').readlines()
                for i, line in enumerate(lines):
                    # Check for dirname(__DIR__) . '/storage'
                    if "dirname(__DIR__)" in line and "storage" in line:
                        print(f"DIRNAME MATCH: {p}:{i+1}: {line.strip()}")
                    elif "/storage/" in line and not "HTTP" in line and not "href" in line and not "curl" in line and not "robots" in line and not "disallow" in line.lower() and not "preg_match" in line and not "403" in line and not "route" in line.lower():
                        # check if it is file path or web URL
                        if "file_get_contents" in line or "file_put_contents" in line or "require" in line or "include" in line or "$storage" in line or "$dir" in line or "$path" in line:
                            print(f"RAW PATH MATCH: {p}:{i+1}: {line.strip()}")

print("=== CHECK COMPLETE ===")
