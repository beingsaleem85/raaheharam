#!/usr/bin/env python3
"""
Marvelous Travel Services — Generated Documents Content-Hash Staleness Suite
Verifies that all programmatically generated documentation files match
the actual content, metadata, and database stores on disk using cryptographic
SHA-256 source hashes instead of filesystem modification times.
"""

import glob
import hashlib
import os
import re
import sys
import subprocess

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

def compute_zip_listing_hash(root_dir):
    zips = sorted(glob.glob(os.path.join(root_dir, 'dist/mts-deploy-*.zip')))
    if not zips:
        return None
    with open(zips[-1], 'rb') as f:
        return hashlib.sha256(f.read()).hexdigest()

def compute_docs_index_hash(root_dir):
    h = hashlib.sha256()
    docs_dir = os.path.join(root_dir, 'docs')
    for p in sorted(glob.glob(os.path.join(docs_dir, '*.md'))):
        if os.path.basename(p) not in ('README.md', 'content-audit.md'):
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
        m = re.search(r'<!--\s*source-hash:\s*([a-fA-F0-9]{64})\s*-->', line)
        if m:
            return m.group(1).lower()
    return None

def test_staleness():
    sys.stdout.reconfigure(encoding='utf-8')
    root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
    
    print("======================================================================")
    print("  MARVELOUS TRAVEL SERVICES — GENERATED DOCS CONTENT-HASH STALENESS SUITE")
    print("======================================================================")

    failures = []

    # 1. Verify single source of truth for facts & counts
    res = subprocess.run([sys.executable, 'tools/test-fact-subjects.py'], cwd=root, capture_output=True, text=True, encoding='utf-8')
    if res.returncode != 0:
        failures.append(f"Fact subjects / counts audit failed:\n{res.stdout.strip()}")
    else:
        print("  ✓ Fact subjects & counts single source of truth verified.")

    # 2. Content-hash verified documents
    content_hash = compute_content_hash(root)
    todo_hash = compute_morning_todo_hash(root)
    layout_hash = compute_deploy_layout_hash(root)
    zip_hash = compute_zip_listing_hash(root)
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
            print(f"  ✓ {doc_rel} matches current source hash ({expected_hash[:12]}...).")

    # 3. Test deploy package listing vs live zip
    res = subprocess.run([sys.executable, 'tools/test_zip_listing_match.py'], cwd=root, capture_output=True, text=True, encoding='utf-8')
    if res.returncode != 0:
        failures.append(f"Deploy package listing check failed:\n{res.stdout.strip()}")
    else:
        print("  ✓ Deploy package listing matches live release ZIP.")

    print("----------------------------------------------------------------------")
    if failures:
        print(f"❌ FAIL: {len(failures)} generated doc(s) stale or failing validation:")
        for f in failures:
            print(f"  • {f}")
        sys.exit(1)
    else:
        print("✓ PASS: All generated documentation strictly matches cryptographic source hashes.")
        sys.exit(0)

if __name__ == '__main__':
    test_staleness()
