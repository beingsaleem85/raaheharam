#!/usr/bin/env python3
"""
Marvelous Travel Services — Fact Subject Noun Audit Tool
Ensures every sentence containing a data-fact tag contains at least one
designated subject noun of that fact category. No fact can be joined on numbers alone.
"""

import glob
import os
import re
import sys

# Import FACT_CATEGORIES from reclassify_verify_tags
sys.path.insert(0, os.path.dirname(__file__))
from reclassify_verify_tags import FACT_CATEGORIES

def check_fact_subjects():
    sys.stdout.reconfigure(encoding='utf-8')
    root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
    bodies_dir = os.path.join(root, 'public_html/storage/content/bodies')
    content_files = glob.glob(os.path.join(bodies_dir, '*/*.html'))

    tag_pattern = re.compile(r'<span class="verify" data-fact="([^"]+)">\[VERIFY\]</span>')

    violations = []
    total_tags_audited = 0

    for filepath in content_files:
        rel_path = os.path.relpath(filepath, root).replace('\\', '/')
        with open(filepath, 'r', encoding='utf-8') as f:
            content = f.read()

        # Split into blocks (p, li, td, headings)
        blocks = re.split(r'<(?:p|li|td|h[1-6]|details|summary)[^>]*>', content)
        for block in blocks:
            if '<span class="verify"' not in block:
                continue

            matches = list(tag_pattern.finditer(block))
            if not matches:
                continue

            # Strip inner HTML tags to get pure sentence text
            clean_sentence = re.sub(r'<[^>]+>', ' ', block)
            clean_sentence = ' '.join(clean_sentence.split()).strip()
            clean_lower = clean_sentence.lower()

            for match in matches:
                fact_id = match.group(1)
                total_tags_audited += 1

                if fact_id not in FACT_CATEGORIES:
                    violations.append({
                        'file': rel_path,
                        'fact_id': fact_id,
                        'sentence': clean_sentence,
                        'reason': f"Unknown fact ID '{fact_id}'"
                    })
                    continue

                subject_nouns = FACT_CATEGORIES[fact_id].get('subject_nouns', [])
                if not subject_nouns:
                    violations.append({
                        'file': rel_path,
                        'fact_id': fact_id,
                        'sentence': clean_sentence,
                        'reason': f"Fact '{fact_id}' has no defined subject nouns"
                    })
                    continue

                # Check if at least one subject noun is present in the sentence
                has_subject = any(sn.lower() in clean_lower for sn in subject_nouns)
                if not has_subject:
                    violations.append({
                        'file': rel_path,
                        'fact_id': fact_id,
                        'sentence': clean_sentence,
                        'expected_subjects': subject_nouns,
                        'reason': "Missing subject noun (numbers alone never decide fact)"
                    })

    print("======================================================================")
    print("  MARVELOUS TRAVEL SERVICES — FACT SUBJECT NOUN AUDIT")
    print("======================================================================")
    print(f"Total tags audited: {total_tags_audited}")
    print(f"Total violations found: {len(violations)}")
    print("----------------------------------------------------------------------")

    if violations:
        print(f"❌ FAIL: {len(violations)} tag(s) lack required subject noun(s):\n")
        for v in violations:
            print(f"  • File: {v['file']}")
            print(f"    Fact ID: {v['fact_id']}")
            print(f"    Sentence: \"{v['sentence']}\"")
            if 'expected_subjects' in v:
                print(f"    Required Subject Noun(s): {v['expected_subjects']}")
            print(f"    Reason: {v['reason']}\n")
        sys.exit(1)
    else:
        print("✓ PASS: 0 violations. Every verified sentence contains at least one designated subject noun.")
        sys.exit(0)

if __name__ == '__main__':
    check_fact_subjects()
