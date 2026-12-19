#!/usr/bin/env python3
"""
Test Suite: Data Models & Documentation Synchronization
Validates that docs/data-models.md correctly documents real storage files,
top-level site-content keys, counters, and admin user data models.
"""

import sys
import os
import json
import re

sys.stdout.reconfigure(encoding='utf-8')

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DOCS_FILE = os.path.join(ROOT, 'docs', 'data-models.md')
SITE_CONTENT_FILE = os.path.join(ROOT, 'public_html', 'storage', 'content', 'site-content.json')
CONFIG_EXAMPLE_FILE = os.path.join(ROOT, 'config', 'config.example.php')

def run_tests():
    print("Running Data Models Document Verification...")
    errors = []

    if not os.path.exists(DOCS_FILE):
        print("FAIL: docs/data-models.md not found.")
        sys.exit(1)

    with open(DOCS_FILE, 'r', encoding='utf-8') as f:
        doc_content = f.read()

    # 1. Verify counters.json is documented
    if 'counters.json' not in doc_content:
        errors.append("counters.json is not mentioned in docs/data-models.md")
    else:
        for ckey in ['lucky_draw', 'contact']:
            if ckey not in doc_content:
                errors.append(f"Counter key '{ckey}' not found in docs/data-models.md")

    # 2. Verify review_signoff is documented
    if 'review_signoff' not in doc_content:
        errors.append("review_signoff is not mentioned in docs/data-models.md")

    # 3. Verify bodies and versions directories are documented
    if 'bodies' not in doc_content:
        errors.append("bodies directory structure is not documented in docs/data-models.md")
    if 'versions' not in doc_content:
        errors.append("versions snapshot system is not documented in docs/data-models.md")

    # 4. Verify admin user fields
    admin_expected_fields = ['id', 'username', 'email', 'password_hash', 'role', 'created_at']
    for field in admin_expected_fields:
        if field not in doc_content:
            errors.append(f"Admin field '{field}' not documented in docs/data-models.md")

    # 5. Verify top-level keys in site-content.json
    if os.path.exists(SITE_CONTENT_FILE):
        with open(SITE_CONTENT_FILE, 'r', encoding='utf-8') as f:
            sc_data = json.load(f)
        for k in sc_data.keys():
            if k not in doc_content:
                errors.append(f"Top-level site-content key '{k}' is missing from docs/data-models.md")

    # 6. Verify seo_year in docs/seo-keyword-map.md
    seo_map_file = os.path.join(ROOT, 'docs', 'seo-keyword-map.md')
    if os.path.exists(seo_map_file):
        with open(seo_map_file, 'r', encoding='utf-8') as f:
            seo_map_content = f.read()
        settings_block = sc_data.get('settings', {})
        seo_year_val = settings_block.get('seo_year') or settings_block.get('seo_global', {}).get('seo_year', '')
        if seo_year_val not in seo_map_content or 'seo_year' not in seo_map_content:
            errors.append(f"seo_year '{seo_year_val}' not referenced accurately in docs/seo-keyword-map.md")

    if errors:
        print(f"FAILED with {len(errors)} errors:")
        for err in errors:
            print(f"  - {err}")
        sys.exit(1)

    print("PASS: docs/data-models.md accurately documents all active storage structures and keys.")

if __name__ == '__main__':
    run_tests()
