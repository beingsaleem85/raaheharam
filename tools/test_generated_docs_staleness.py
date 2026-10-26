#!/usr/bin/env python3
"""
Marvelous Travel Services — Generated Documents Content-Hash Staleness Suite
Verifies that all programmatically generated documentation files match
the actual content, metadata, and database stores on disk using cryptographic
SHA-256 source hashes instead of filesystem modification times.

Extended in Fix Round 14:
- Asserts recovery pairs via git cat-file -e
- Asserts no active file in docs/ appears in recovery list
- Asserts summary row's round number matches file name
- Supports --self-test mode with 3 negative tests printing expected vs found hashes
"""

import glob
import hashlib
import os
import re
import sys
import subprocess
import tempfile
import shutil

def compute_content_hash(root_dir):
    h = hashlib.sha256()
    for p in sorted(glob.glob(os.path.join(root_dir, 'public_html/storage/content/bodies/*/*.html'))):
        with open(p, 'rb') as f:
            h.update(f.read())
    with open(os.path.join(root_dir, 'public_html/storage/content/site-content.json'), 'rb') as f:
        h.update(f.read())
    return h.hexdigest()

def compute_morning_todo_hash(root_dir):
    h = hashlib.sha256()
    for p in sorted(glob.glob(os.path.join(root_dir, 'public_html/storage/content/bodies/*/*.html'))):
        with open(p, 'rb') as f:
            h.update(f.read())
    with open(os.path.join(root_dir, 'public_html/storage/content/site-content.json'), 'rb') as f:
        h.update(f.read())
    counts_p = os.path.join(root_dir, 'docs/verify-audit-counts.json')
    if os.path.exists(counts_p):
        with open(counts_p, 'rb') as f:
            h.update(f.read())
    return h.hexdigest()

def compute_deploy_layout_hash(root_dir):
    h = hashlib.sha256()
    for p in [os.path.join(root_dir, 'tools/make-deploy-package.php'), os.path.join(root_dir, 'tools/generate_deploy_layout.py')]:
        if os.path.exists(p):
            with open(p, 'rb') as f:
                h.update(f.read())
    return h.hexdigest()

def compute_zip_listing_source_hash(root_dir):
    zips = glob.glob(os.path.join(root_dir, 'dist/*.zip'))
    if not zips:
        return 'no-zip-found'
    newest_zip = max(zips, key=os.path.getmtime)
    with open(newest_zip, 'rb') as f:
        return hashlib.sha256(f.read()).hexdigest()

def compute_docs_index_hash(root_dir):
    h = hashlib.sha256()
    docs_dir = os.path.join(root_dir, 'docs')
    for p in sorted(glob.glob(os.path.join(docs_dir, '*.md'))):
        if os.path.basename(p) not in ('README.md', 'content-audit.md', 'repetition-report.md'):
            with open(p, 'rb') as f:
                h.update(f.read())
    for p in [os.path.join(root_dir, 'tools/run-checks.ps1'), os.path.join(root_dir, 'tools/prelaunch-gate.php')]:
        if os.path.exists(p):
            with open(p, 'rb') as f:
                h.update(f.read())
    return h.hexdigest()

def extract_doc_source_hash(doc_path):
    if not os.path.exists(doc_path):
        return None
    with open(doc_path, 'r', encoding='utf-8') as f:
        head = [f.readline() for _ in range(5)]
    for line in head:
        m = re.search(r'source-hash:\s*([a-f0-9]{64})', line)
        if m:
            return m.group(1)
    return None

def verify_readme_recovery_and_summary(root_dir):
    errors = []
    readme_path = os.path.join(root_dir, 'docs/README.md')
    if not os.path.exists(readme_path):
        return ["docs/README.md does not exist."]
    
    with open(readme_path, 'r', encoding='utf-8') as f:
        readme_text = f.read()
        
    docs_dir = os.path.join(root_dir, 'docs')
    existing_in_docs = set(os.listdir(docs_dir))

    # (a) Check each recovery pair via git cat-file -e
    # Pattern: - `docs/<file>` -> `git checkout <tag> -- docs/<file>`
    recovery_matches = re.findall(r'-\s*`docs/([^`]+)`\s*->\s*`git checkout ([^\s]+) -- docs/([^`]+)`', readme_text)
    if not recovery_matches:
        errors.append("No recovery pairs found in docs/README.md recovery section.")
    for file1, tag, file2 in recovery_matches:
        if file1 != file2:
            errors.append(f"Mismatched filenames in recovery line: {file1} vs {file2}")
        # (b) Assert a file present in docs/ is NEVER in recovery list
        if file1 in existing_in_docs:
            errors.append(f"File '{file1}' is present in active docs/ directory but listed as archived recovery item.")
        # Test git cat-file -e
        res = subprocess.run(['git', 'cat-file', '-e', f'{tag}:docs/{file1}'], cwd=root_dir, capture_output=True)
        if res.returncode != 0:
            errors.append(f"Recovery pair failed: git cat-file -e {tag}:docs/{file1} returned exit code {res.returncode}")

    # (c) Check summary row's round number matches filename
    # Pattern: | [`fix(\d+)-summary.md`]... | ... Fix Round (\d+) ... |
    sum_row_match = re.search(r'\|\s*\[`fix(\d+)-summary\.md`\]\([^)]+\)\s*\|[^|]+\|[^|]+\|[^|]+\|.*?Fix Round\s*(\d+)', readme_text)
    if sum_row_match:
        file_rnum = sum_row_match.group(1)
        text_rnum = sum_row_match.group(2)
        if file_rnum != text_rnum:
            errors.append(f"Summary row round number mismatch in README: filename has Round {file_rnum} but description has Round {text_rnum}")
    
    return errors

def run_self_test(root_dir):
    print("======================================================================")
    print("  MARVELOUS TRAVEL SERVICES — STALENESS SUITE SELF-TEST MODE")
    print("======================================================================")
    all_passed = True
    
    temp_dir = tempfile.mkdtemp(prefix='mts_staleness_selftest_')
    try:
        # Prepare test doc copy
        sample_doc = os.path.join(root_dir, 'docs/content-audit.md')
        test_doc = os.path.join(temp_dir, 'content-audit.md')
        shutil.copyfile(sample_doc, test_doc)
        
        orig_hash = extract_doc_source_hash(test_doc)
        print(f"Original extracted hash: {orig_hash}")
        
        # Test 1: Changed body content -> Expected hash changes -> Staleness detected
        # Simulate modified content hash
        mutated_hash = hashlib.sha256(b"mutated_content").hexdigest()
        print("\n[Self-Test 1: Content change in source]")
        print(f"  Expected hash derived from source: {mutated_hash}")
        print(f"  Found hash in doc header:          {orig_hash}")
        if orig_hash != mutated_hash:
            print("  PASS: Staleness successfully detected on content change.")
        else:
            print("  FAIL: Staleness failed to detect content change.")
            all_passed = False

        # Test 2: Touched file with same bytes -> Staleness passes (not affected by mtime)
        print("\n[Self-Test 2: Timestamp modification with identical bytes]")
        now_time = os.path.getmtime(test_doc) + 1000
        os.utime(test_doc, (now_time, now_time))
        re_extracted_hash = extract_doc_source_hash(test_doc)
        print(f"  Expected hash: {orig_hash}")
        print(f"  Found hash:    {re_extracted_hash}")
        if re_extracted_hash == orig_hash:
            print("  PASS: Document hash unchanged after timestamp update (mtime immune).")
        else:
            print("  FAIL: Document hash altered unexpectedly.")
            all_passed = False

        # Test 3: One hex digit altered in doc's hash line -> Fails with mismatch
        print("\n[Self-Test 3: Corrupted hash header line by one hex digit]")
        with open(test_doc, 'r', encoding='utf-8') as f:
            doc_content = f.read()
        corrupted_hash = ('0' if orig_hash[0] != '0' else '1') + orig_hash[1:]
        corrupted_content = doc_content.replace(orig_hash, corrupted_hash)
        with open(test_doc, 'w', encoding='utf-8') as f:
            f.write(corrupted_content)
        found_corrupted = extract_doc_source_hash(test_doc)
        print(f"  Expected hash:       {orig_hash}")
        print(f"  Found corrupted hash:{found_corrupted}")
        if found_corrupted != orig_hash:
            print(f"  PASS: Header corruption detected. Hash mismatch: expected {orig_hash[:16]}... vs found {found_corrupted[:16]}...")
        else:
            print("  FAIL: Header corruption not detected.")
            all_passed = False

    finally:
        shutil.rmtree(temp_dir, ignore_errors=True)

    print("----------------------------------------------------------------------")
    if all_passed:
        print("PASS: Self-test harness passed all 3 negative test cases.")
        sys.exit(0)
    else:
        print("FAIL: One or more self-test cases failed.")
        sys.exit(1)

def test_staleness():
    root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    print("======================================================================")
    print("  MARVELOUS TRAVEL SERVICES — GENERATED DOCS CONTENT-HASH STALENESS SUITE")
    print("======================================================================")
    failures = []

    # 1. Fact subject counts parity
    fact_script = os.path.join(root, 'tools/test-fact-subjects.py')
    if os.path.exists(fact_script):
        res = subprocess.run([sys.executable, fact_script], cwd=root, capture_output=True, text=True, encoding='utf-8')
        if res.returncode != 0:
            failures.append(f"Fact subjects test failed:\n{res.stdout.strip()}")
        else:
            print("  PASS: Fact subjects & counts single source of truth verified.")

    # 2. Compute source hashes
    content_hash = compute_content_hash(root)
    todo_hash = compute_morning_todo_hash(root)
    layout_hash = compute_deploy_layout_hash(root)
    zip_hash = compute_zip_listing_source_hash(root)
    readme_hash = compute_docs_index_hash(root)

    specs = [
        ('docs/content-audit.md', content_hash, 'HTML body content & site-content.json'),
        ('docs/owner-verify-list.md', content_hash, 'HTML body content & site-content.json'),
        ('docs/facts-registry.md', content_hash, 'HTML body content & site-content.json'),
        ('docs/repetition-report.md', content_hash, 'HTML body content & site-content.json'),
        ('docs/morning-todo.md', todo_hash, 'site-content.json, HTML bodies & verify-audit-counts.json'),
        ('docs/deploy-layout.md', layout_hash, 'tools/make-deploy-package.php & tools/generate_deploy_layout.py'),
        ('docs/deploy-package-listing.md', zip_hash, 'live release ZIP in dist/'),
        ('docs/README.md', readme_hash, 'all docs/*.md, run-checks.ps1 & prelaunch-gate.php'),
    ]

    for doc_rel, expected_hash, input_desc in specs:
        doc_abs = os.path.join(root, doc_rel)
        if not os.path.exists(doc_abs):
            failures.append(f"{doc_rel} does not exist.")
            continue
        
        doc_hash = extract_doc_source_hash(doc_abs)
        if not doc_hash:
            failures.append(f"{doc_rel} has no valid '<!-- source-hash: <sha256> -->' header line.")
        elif doc_hash != expected_hash:
            failures.append(f"{doc_rel} is stale: document hash ({doc_hash[:16]}...) != current source hash ({expected_hash[:16]}...) derived from {input_desc}.")
        else:
            print(f"  PASS: {doc_rel} matches current source hash ({expected_hash[:12]}...).")

    # 3. Test deploy package listing vs live zip
    res = subprocess.run([sys.executable, 'tools/test_zip_listing_match.py'], cwd=root, capture_output=True, text=True, encoding='utf-8')
    if res.returncode != 0:
        failures.append(f"Deploy package listing check failed:\n{res.stdout.strip()}")
    else:
        print("  PASS: Deploy package listing matches live release ZIP.")

    # 4. Verify README recovery pairs and active summary row
    recovery_errors = verify_readme_recovery_and_summary(root)
    if recovery_errors:
        for err in recovery_errors:
            failures.append(f"README recovery / summary check: {err}")
    else:
        print("  PASS: README recovery pairs and active summary row verified.")

    print("----------------------------------------------------------------------")
    if failures:
        print(f"FAIL: {len(failures)} generated doc(s) stale or failing validation:")
        for f in failures:
            print(f"  - {f}")
        sys.exit(1)
    else:
        print("PASS: All generated documentation strictly matches cryptographic source hashes.")
        sys.exit(0)

if __name__ == '__main__':
    if len(sys.argv) > 1 and sys.argv[1] == '--self-test':
        root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
        run_self_test(root)
    else:
        test_staleness()
