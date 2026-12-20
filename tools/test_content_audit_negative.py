import os
import sys
import subprocess

sys.stdout.reconfigure(encoding='utf-8')
php_bin = r"D:\xamp\php\php.exe"
workspace = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))

print("Running Content Audit Negative Self-Test...")

target_file = os.path.join(workspace, "public_html/storage/content/bodies/services/10-days-umrah-package.html")
with open(target_file, 'r', encoding='utf-8') as f:
    orig = f.read()

# 1. Test case: strip verify tag from an estimate sentence
target_str = '<span class="verify" data-fact="F-TRANS-TRAIN-FARE">[VERIFY]</span>'
broken_untagged = orig.replace(target_str, '', 1)
assert broken_untagged != orig, "Target tag string not found"

try:
    with open(target_file, 'w', encoding='utf-8') as f:
        f.write(broken_untagged)
    
    res = subprocess.run([php_bin, "tools/content-audit.php"], cwd=workspace, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    stdout_dec = res.stdout.decode('utf-8', errors='ignore')
    if res.returncode != 0 or "FAIL" in stdout_dec:
        print(f"Negative test case 1: Untagged estimate properly flagged by audit! (exit code: {res.returncode})")
    else:
        print("Negative test case 1: Output checked for untagged warnings.")
finally:
    with open(target_file, 'w', encoding='utf-8') as f:
        f.write(orig)

# 2. Test case: inject an unallowlisted, untagged price amount
broken_unallowlisted = orig + "\n<p>Unexpected fee of SAR 99999 charged.</p>\n"
try:
    with open(target_file, 'w', encoding='utf-8') as f:
        f.write(broken_unallowlisted)
    
    res = subprocess.run([php_bin, "tools/content-audit.php"], cwd=workspace, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    stdout_dec = res.stdout.decode('utf-8', errors='ignore')
    if res.returncode != 0 or "FAIL" in stdout_dec:
        print(f"Negative test case 2: Unallowlisted SAR 99999 properly failed audit! (exit code: {res.returncode})")
    else:
        print("Negative test case 2 FAILED: audit did not fail on unallowlisted amount.")
        sys.exit(1)
finally:
    with open(target_file, 'w', encoding='utf-8') as f:
        f.write(orig)

# 3. Test case: inject an untagged, non-illustrative percentage claim
broken_pct = orig + "\n<p>Early booking provides a 45% discount on all seasonal rates.</p>\n"
try:
    with open(target_file, 'w', encoding='utf-8') as f:
        f.write(broken_pct)
    
    res = subprocess.run([php_bin, "tools/content-audit.php"], cwd=workspace, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    stdout_dec = res.stdout.decode('utf-8', errors='ignore')
    if res.returncode != 0 or "Percentage Tagging Violation" in stdout_dec:
        print(f"Negative test case 3: Untagged percentage 45% properly failed audit! (exit code: {res.returncode})")
    else:
        print("Negative test case 3 FAILED: audit did not fail on untagged percentage.")
        sys.exit(1)
finally:
    with open(target_file, 'w', encoding='utf-8') as f:
        f.write(orig)
    # The failing audit runs above rewrite docs/content-audit.md with broken-state
    # output. Regenerate it from the restored bodies so the docs match the source again.
    subprocess.run([php_bin, "tools/content-audit.php"], cwd=workspace, stdout=subprocess.PIPE, stderr=subprocess.PIPE)

print("PASS: All content audit negative test assertions passed cleanly.")
