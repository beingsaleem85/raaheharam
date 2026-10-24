# Diagnostic script to list all lint-render errors in detail
import subprocess
import sys

sys.stdout.reconfigure(encoding='utf-8')
res = subprocess.run(['D:/xamp/php/php.exe', 'tools/lint-render.php'], capture_output=True, text=True, encoding='utf-8', errors='replace')
output = res.stdout

errors = [line.strip() for line in output.split('\n') if line.strip().startswith('- ❌')]
print(f"Total lint-render errors: {len(errors)}")

# Group errors by file
by_file = {}
for e in errors:
    # extract [file]
    start = e.find('[')
    end = e.find(']')
    if start != -1 and end != -1:
        f = e[start+1:end].split(':')[0]
        by_file[f] = by_file.get(f, []) + [e]

for f, errs in sorted(by_file.items()):
    print(f"\n{f} ({len(errs)} errors):")
    for err in errs[:5]:
        print(f"  {err}")
    if len(errs) > 5:
        print(f"  ... and {len(errs)-5} more")
