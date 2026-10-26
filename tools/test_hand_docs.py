#!/usr/bin/env python3
"""
Test Suite: Hand-Written Documentation Synchronization & Truth
Validates that:
1. docs/content-sources.md lists the 8 scholar pages matching the prelaunch-gate list,
   lacks the stale phrase 'indicated as `Rs. ___` or `SAR ___`', mentions Registry §2,
   and contains 'Last edited:'.
2. docs/seo-keyword-map.md states the exact seo_year from site-content.json,
   and every primary keyword in its page-wise tables exists in site-content.json.
"""

import os
import sys
import json
import re

sys.stdout.reconfigure(encoding='utf-8')

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
CONTENT_SOURCES_FILE = os.path.join(ROOT, 'docs', 'content-sources.md')
SEO_MAP_FILE = os.path.join(ROOT, 'docs', 'seo-keyword-map.md')
SITE_CONTENT_FILE = os.path.join(ROOT, 'public_html', 'storage', 'content', 'site-content.json')

EXPECTED_SCHOLAR_PAGES = [
    'how-to-perform-umrah',
    'umrah-ka-tareeqa',
    'ihram-rules',
    'umrah-for-women',
    'hajj-vs-umrah',
    'ramadan-umrah-packages',
    '15-days-umrah-package',
    '7-days-umrah-package'
]

def test_hand_docs():
    errors = []
    print("Running Hand-Written Documentation Verification (content-sources.md & seo-keyword-map.md)...")

    # -------------------------------------------------------------
    # 1. content-sources.md Checks
    # -------------------------------------------------------------
    if not os.path.exists(CONTENT_SOURCES_FILE):
        errors.append("docs/content-sources.md does not exist.")
    else:
        with open(CONTENT_SOURCES_FILE, 'r', encoding='utf-8') as f:
            cs_text = f.read()

        # Check 'Last edited:' in header
        if 'Last edited:' not in cs_text:
            errors.append("docs/content-sources.md header is missing 'Last edited:'.")
        if re.search(r'^#\s+.*Verified.*Content Sources', cs_text, re.MULTILINE):
            errors.append("docs/content-sources.md title must not contain the word 'Verified'.")
        # Check prohibited verified sources phrases (Finding K8)
        if re.search(r'with\s+verified\s+sources', cs_text, re.IGNORECASE):
            errors.append("docs/content-sources.md contains prohibited claim 'with verified sources'.")
        if re.search(r'verified\s+sources', cs_text, re.IGNORECASE):
            errors.append("docs/content-sources.md contains prohibited claim 'verified sources'.")

        # Check stale phrase is absent
        if 'indicated as `Rs. ___` or `SAR ___`' in cs_text or 'indicated as Rs. ___ or SAR ___' in cs_text:
            errors.append("docs/content-sources.md contains stale phrase 'indicated as `Rs. ___` or `SAR ___`'.")

        # Check Registry §2 is mentioned
        if 'Registry §2' not in cs_text and 'Registry Section 2' not in cs_text:
            errors.append("docs/content-sources.md does not mention Registry §2.")

        # Check all 8 scholar pages are listed
        for page in EXPECTED_SCHOLAR_PAGES:
            if page not in cs_text:
                errors.append(f"docs/content-sources.md is missing scholar review page: '{page}'.")

    # -------------------------------------------------------------
    # 2. seo-keyword-map.md Checks
    # -------------------------------------------------------------
    if not os.path.exists(SEO_MAP_FILE):
        errors.append("docs/seo-keyword-map.md does not exist.")
    elif not os.path.exists(SITE_CONTENT_FILE):
        errors.append("public_html/storage/content/site-content.json does not exist.")
    else:
        with open(SEO_MAP_FILE, 'r', encoding='utf-8') as f:
            seo_text = f.read()
        with open(SITE_CONTENT_FILE, 'r', encoding='utf-8') as f:
            sc_data = json.load(f)

        stored_year = str(sc_data.get('settings', {}).get('seo_year', ''))
        if not stored_year:
            errors.append("seo_year is not configured in site-content.json.")
        else:
            # Check stated year in seo-keyword-map.md matches store
            year_match = re.search(r'currently\s*`?(\d{4})`?', seo_text)
            if not year_match:
                errors.append("Could not find 'currently `YYYY`' year declaration in docs/seo-keyword-map.md.")
            elif year_match.group(1) != stored_year:
                errors.append(f"docs/seo-keyword-map.md year '{year_match.group(1)}' != stored seo_year '{stored_year}'.")

        # Parse table lines in seo-keyword-map.md
        table_rows_checked = 0
        for line in seo_text.splitlines():
            sline = line.strip()
            if sline.startswith('|') and ('/services/' in sline or '/guides/' in sline):
                parts = [p.strip() for p in sline.split('|')]
                cols = parts[1:-1]
                if len(cols) >= 3:
                    raw_url = cols[1].strip('` ')
                    raw_kw = cols[2].strip()
                    clean_kw = raw_kw.replace('{{seo_year}}', stored_year).replace('{{short_name}}', 'MTS').strip().lower()
                    raw_kw_clean = raw_kw.strip().lower()
                    slug = raw_url.split('/')[-1]

                    found_in_sc = False
                    if raw_url.startswith('/services/') and slug in sc_data.get('services', {}):
                        sc_kw = sc_data['services'][slug].get('seo', {}).get('primary_keyword', '').strip().lower()
                        sc_kw_resolved = sc_kw.replace('{{seo_year}}', stored_year)
                        if sc_kw == clean_kw or sc_kw == raw_kw_clean or sc_kw_resolved == clean_kw:
                            found_in_sc = True
                    elif raw_url.startswith('/guides/') and slug in sc_data.get('guides', {}):
                        sc_kw = sc_data['guides'][slug].get('seo', {}).get('primary_keyword', '').strip().lower()
                        sc_kw_resolved = sc_kw.replace('{{seo_year}}', stored_year)
                        if sc_kw == clean_kw or sc_kw == raw_kw_clean or sc_kw_resolved == clean_kw:
                            found_in_sc = True

                    if not found_in_sc:
                        errors.append(f"docs/seo-keyword-map.md primary keyword '{clean_kw}' for '{raw_url}' not found in site-content.json!")
                    else:
                        table_rows_checked += 1

        if table_rows_checked != 29:
            errors.append(f"Expected exactly 29 page rows checked in seo-keyword-map.md, checked {table_rows_checked}.")

    if errors:
        print(f"❌ FAIL: {len(errors)} error(s) in hand-written docs:")
        for err in errors:
            print(f"  • {err}")
        return 1

    print("✓ PASS: docs/content-sources.md and docs/seo-keyword-map.md strictly verified against repository stores.")
    return 0

if __name__ == '__main__':
    sys.exit(test_hand_docs())
