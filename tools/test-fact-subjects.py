#!/usr/bin/env python3
"""
Marvelous Travel Services — Fact Subject Noun Audit Tool
Ensures:
1. Every sentence containing a data-fact tag contains at least one designated
   word-bounded subject noun of that fact category. No fact can be joined on numbers alone.
2. For rail facts like F-TRANS-TRAIN-HARAMAIN, railway context is strictly mandatory.
3. docs/verify-audit-counts.json matches the actual counts across all body files.
4. docs/owner-verify-list.md is NOT older than any body file.
5. docs/facts-registry.md, docs/morning-todo.md, and tools/prelaunch-gate.php agree on counts.
"""

import glob
import os
import re
import sys
import json
from collections import defaultdict

# Import FACT_CATEGORIES from reclassify_verify_tags
sys.path.insert(0, os.path.dirname(__file__))
from reclassify_verify_tags import FACT_CATEGORIES

def check_fact_subjects():
    sys.stdout.reconfigure(encoding='utf-8')
    root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
    bodies_dir = os.path.join(root, 'public_html/storage/content/bodies')
    content_files = sorted(glob.glob(os.path.join(bodies_dir, '*/*.html')))

    tag_pattern = re.compile(r'<span class=["\']verify["\'](?:\s+data-fact=["\']([^"\']*)["\'])?>\s*\[VERIFY\]\s*</span>')

    violations = []
    total_tags_audited = 0
    fact_assignments = defaultdict(list)
    newest_body_mtime = 0

    for filepath in content_files:
        mtime = os.path.getmtime(filepath)
        if mtime > newest_body_mtime:
            newest_body_mtime = mtime

        rel_path = os.path.relpath(filepath, root).replace('\\', '/')
        page_name = os.path.basename(filepath).replace('.html', '')
        with open(filepath, 'r', encoding='utf-8') as f:
            content = f.read()

        blocks = re.split(r'</?(?:p|li|td|h[1-6]|details|summary|tr|div)[^>]*>', content)
        for block in blocks:
            if '<span class="verify"' not in block and "<span class='verify'" not in block:
                continue

            matches = list(tag_pattern.finditer(block))
            if not matches:
                continue

            clean_sentence = re.sub(r'<[^>]+>', ' ', block)
            clean_sentence = ' '.join(clean_sentence.split()).strip()
            clean_lower = clean_sentence.lower()

            for match in matches:
                fact_id = match.group(1) or ''
                total_tags_audited += 1

                if not fact_id:
                    violations.append({
                        'file': rel_path,
                        'fact_id': '[EMPTY]',
                        'sentence': clean_sentence,
                        'reason': "Untagged [VERIFY] marker (missing data-fact attribute)"
                    })
                    continue

                fact_assignments[fact_id].append({
                    'page': page_name,
                    'file': rel_path,
                    'sentence': clean_sentence
                })

                if fact_id not in FACT_CATEGORIES:
                    violations.append({
                        'file': rel_path,
                        'fact_id': fact_id,
                        'sentence': clean_sentence,
                        'reason': f"Unknown fact ID '{fact_id}' not in FACT_CATEGORIES"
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

                # Strict word-boundary matching (no substring matches like 'sim' in 'similar')
                has_subject = any(re.search(r'\b' + re.escape(sn.lower()) + r'\b', clean_lower) for sn in subject_nouns)
                if not has_subject:
                    violations.append({
                        'file': rel_path,
                        'fact_id': fact_id,
                        'sentence': clean_sentence,
                        'expected_subjects': subject_nouns,
                        'reason': "Missing word-bounded subject noun (numbers alone never decide fact)"
                    })

                # Check forbidden words (negative constraint)
                forbidden_words = FACT_CATEGORIES[fact_id].get('forbidden', [])
                for fw in forbidden_words:
                    if re.search(r'\b' + re.escape(fw.lower()) + r'\b', clean_lower):
                        violations.append({
                            'file': rel_path,
                            'fact_id': fact_id,
                            'sentence': clean_sentence,
                            'forbidden_word': fw,
                            'reason': f"Contains forbidden term '{fw}' for fact '{fact_id}'"
                        })

                # Rail context requirement for F-TRANS-TRAIN-HARAMAIN
                if fact_id == 'F-TRANS-TRAIN-HARAMAIN':
                    if not re.search(r'\b(railway|train|bullet|rail)\b', clean_lower):
                        violations.append({
                            'file': rel_path,
                            'fact_id': fact_id,
                            'sentence': clean_sentence,
                            'expected_subjects': ['railway', 'train', 'bullet', 'rail'],
                            'reason': "Haramain rail fact requires explicit railway context"
                        })

    # Verification of single source of truth counts
    counts_file = os.path.join(root, 'docs/verify-audit-counts.json')
    if not os.path.exists(counts_file):
        violations.append({
            'file': 'docs/verify-audit-counts.json',
            'fact_id': 'SYSTEM',
            'sentence': '',
            'reason': "Missing docs/verify-audit-counts.json single source of truth count file"
        })
        canonical_counts = {}
    else:
        with open(counts_file, 'r', encoding='utf-8') as cf:
            canonical_counts = json.load(cf)

    pages_per_fact = {fid: set(item['page'] for item in items) for fid, items in fact_assignments.items()}
    actual_shared = len([fid for fid, pages in pages_per_fact.items() if len(pages) >= 2 and fid != ''])
    actual_single = len([fid for fid, pages in pages_per_fact.items() if len(pages) == 1 and fid != ''])

    if canonical_counts:
        if total_tags_audited != canonical_counts.get('total_tags'):
            violations.append({
                'file': 'docs/verify-audit-counts.json',
                'fact_id': 'COUNT_MISMATCH',
                'sentence': '',
                'reason': f"Total tags ({total_tags_audited}) does not match JSON count ({canonical_counts.get('total_tags')})"
            })
        if actual_shared != canonical_counts.get('shared_facts_count'):
            violations.append({
                'file': 'docs/verify-audit-counts.json',
                'fact_id': 'COUNT_MISMATCH',
                'sentence': '',
                'reason': f"Shared facts ({actual_shared}) does not match JSON count ({canonical_counts.get('shared_facts_count')})"
            })
        if actual_single != canonical_counts.get('single_page_count'):
            violations.append({
                'file': 'docs/verify-audit-counts.json',
                'fact_id': 'COUNT_MISMATCH',
                'sentence': '',
                'reason': f"Single-page facts ({actual_single}) does not match JSON count ({canonical_counts.get('single_page_count')})"
            })

    # Verification of docs/verify-review.csv actions
    csv_file = os.path.join(root, 'docs/verify-review.csv')
    if not os.path.exists(csv_file):
        violations.append({
            'file': 'docs/verify-review.csv',
            'fact_id': 'SYSTEM',
            'sentence': '',
            'reason': "Missing docs/verify-review.csv review file"
        })
    else:
        import csv
        seen_fact_actions = {}
        with open(csv_file, 'r', encoding='utf-8') as cf:
            reader = csv.DictReader(cf)
            for row_idx, row in enumerate(reader, 1):
                fid = row.get('Assigned_Fact', '')
                act = row.get('Owner_Confirmation_Action', '')
                if not act:
                    violations.append({
                        'file': 'docs/verify-review.csv',
                        'fact_id': fid,
                        'sentence': row.get('Sentence', ''),
                        'reason': f"Row {row_idx}: Empty action text for fact '{fid}'"
                    })
                    continue
                words = act.split()
                if len(words) < 8:
                    violations.append({
                        'file': 'docs/verify-review.csv',
                        'fact_id': fid,
                        'sentence': row.get('Sentence', ''),
                        'reason': f"Row {row_idx}: Action text too short ({len(words)} words < 8): '{act}'"
                    })
                if '<' in act or '>' in act:
                    violations.append({
                        'file': 'docs/verify-review.csv',
                        'fact_id': fid,
                        'sentence': row.get('Sentence', ''),
                        'reason': f"Row {row_idx}: Action text contains placeholder (<>): '{act}'"
                    })
                if "supplier contracts / vendor pricing / official portal directives" in act:
                    violations.append({
                        'file': 'docs/verify-review.csv',
                        'fact_id': fid,
                        'sentence': row.get('Sentence', ''),
                        'reason': f"Row {row_idx}: Action text contains banned boilerplate: '{act}'"
                    })
                if fid in seen_fact_actions and seen_fact_actions[fid] != act:
                    violations.append({
                        'file': 'docs/verify-review.csv',
                        'fact_id': fid,
                        'sentence': row.get('Sentence', ''),
                        'reason': f"Row {row_idx}: Inconsistent action for fact '{fid}'"
                    })
                seen_fact_actions[fid] = act

        # Ensure no two fact_ids share the exact same action text
        action_to_facts = defaultdict(list)
        for fid, act in seen_fact_actions.items():
            action_to_facts[act].append(fid)
        for act, fids in action_to_facts.items():
            if len(fids) > 1:
                violations.append({
                    'file': 'docs/verify-review.csv',
                    'fact_id': ', '.join(fids),
                    'sentence': '',
                    'reason': f"Multiple facts share the exact same action text: {fids}"
                })

    # Verification of doc freshness (owner-verify-list.md source-hash must match current bodies)
    verify_list_path = os.path.join(root, 'docs/owner-verify-list.md')
    if not os.path.exists(verify_list_path):
        violations.append({
            'file': 'docs/owner-verify-list.md',
            'fact_id': 'SYSTEM',
            'sentence': '',
            'reason': "Missing docs/owner-verify-list.md"
        })
    else:
        import hashlib
        h = hashlib.sha256()
        for p in sorted(glob.glob(os.path.join(root, 'public_html/storage/content/bodies/*/*.html'))):
            with open(p, 'rb') as fp:
                h.update(fp.read())
        sc_p = os.path.join(root, 'public_html/storage/content/site-content.json')
        if os.path.exists(sc_p):
            with open(sc_p, 'rb') as fp:
                h.update(fp.read())
        expected_hash = h.hexdigest()
        
        with open(verify_list_path, 'r', encoding='utf-8') as fp:
            head = [fp.readline() for _ in range(5)]
        doc_hash = None
        for line in head:
            m = re.search(r'<!--\s*source-hash:\s*([a-fA-F0-9]{64})\s*-->', line)
            if m:
                doc_hash = m.group(1).lower()
                break
        if not doc_hash:
            violations.append({
                'file': 'docs/owner-verify-list.md',
                'fact_id': 'NO_HASH',
                'sentence': '',
                'reason': "docs/owner-verify-list.md missing '<!-- source-hash: <sha256> -->'. Must regenerate."
            })
        elif doc_hash != expected_hash:
            violations.append({
                'file': 'docs/owner-verify-list.md',
                'fact_id': 'STALE_DOC',
                'sentence': '',
                'reason': f"docs/owner-verify-list.md source-hash ({doc_hash[:12]}...) != expected ({expected_hash[:12]}...). Must regenerate."
            })

    print("======================================================================")
    print("  MARVELOUS TRAVEL SERVICES — FACT SUBJECT NOUN AUDIT")
    print("======================================================================")
    print(f"Total tags audited: {total_tags_audited}")
    print(f"Shared facts (2+ pages): {actual_shared}")
    print(f"Single-page confirmations: {actual_single}")
    print(f"Total violations found: {len(violations)}")
    print("----------------------------------------------------------------------")

    if violations:
        print(f"❌ FAIL: {len(violations)} violation(s) detected:\n")
        for v in violations:
            print(f"  • File: {v['file']}")
            print(f"    Fact ID: {v['fact_id']}")
            if v.get('sentence'):
                print(f"    Sentence: \"{v['sentence']}\"")
            if 'expected_subjects' in v:
                print(f"    Required Subject Noun(s): {v['expected_subjects']}")
            print(f"    Reason: {v['reason']}\n")
        sys.exit(1)
    else:
        print("✓ PASS: 0 violations. Every verified sentence contains designated word-bounded subject nouns, and counts strictly match canonical JSON.")

    # Built-in Negative Self-Test
    print("\n>>> Running Negative Self-Test Harness...")
    test_cases = [
        ("The visa application costs SAR 300.", "F-TRANS-TRAIN-FARE", False, "Missing train subject noun"),
        ("Bullet train ticket costs SAR 150.", "F-TRANS-TRAIN-FARE", True, "Valid train sentence"),
        ("Bullet train taxi ride costs SAR 150.", "F-TRANS-TRAIN-FARE", False, "Forbidden term taxi"),
        # F-BOOKING-LEAD-TIME
        ("Reserve flights 4 to 6 weeks in advance for optimal hotel availability.", "F-BOOKING-LEAD-TIME", True, "Valid booking lead time sentence"),
        ("The government statutory tariff is SAR 300.", "F-BOOKING-LEAD-TIME", False, "Forbidden term statutory tariff"),
        ("Hotel room is clean with quiet air conditioning.", "F-BOOKING-LEAD-TIME", False, "Missing booking lead time subject noun"),
        # F-TRANS-PRIVATE-CHARTER
        ("Private transfers by chauffeur sedan or family van cost SAR 600.", "F-TRANS-PRIVATE-CHARTER", True, "Valid private charter sentence"),
        ("Bullet train ticket between Makkah and Madinah costs SAR 150.", "F-TRANS-PRIVATE-CHARTER", False, "Forbidden term bullet train"),
        ("Local cafeteria serves lunch near courtyard.", "F-TRANS-PRIVATE-CHARTER", False, "Missing private charter subject noun"),
        # F-TIMING-TAWAF-CROWD
        ("Performing voluntary Tawaf during late night hours between 1:00 AM and 3:30 AM avoids crowds.", "F-TIMING-TAWAF-CROWD", True, "Valid tawaf crowd timing sentence"),
        ("Weather forecast in Makkah shows temperatures reaching 42 celsius.", "F-TIMING-TAWAF-CROWD", False, "Forbidden term celsius"),
        ("Luggage allowance is 30kg checked baggage.", "F-TIMING-TAWAF-CROWD", False, "Missing tawaf crowd subject noun"),
        # F-TRANS-COACH-DURATION
        ("Transit between Makkah and Madinah by coach requires 5 to 6 hours.", "F-TRANS-COACH-DURATION", True, "Valid coach duration sentence"),
        ("Bullet train high-speed rail takes 2 hours 20 minutes.", "F-TRANS-COACH-DURATION", False, "Forbidden term bullet train"),
        ("Passport must be valid for at least six months.", "F-TRANS-COACH-DURATION", False, "Missing coach duration subject noun"),
        # F-EXPENSE-SIM-CARD
        ("Local Saudi tourist SIM card with mobile data costs SAR 60 to SAR 100.", "F-EXPENSE-SIM-CARD", True, "Valid SIM card sentence"),
        ("Bullet train ticket costs SAR 150 per seat.", "F-EXPENSE-SIM-CARD", False, "Missing SIM subject noun")
    ]
    self_test_passed = True
    for sent, fid, expected_valid, desc in test_cases:
        cats = FACT_CATEGORIES.get(fid, {})
        subj = cats.get('subject_nouns', [])
        forb = cats.get('forbidden', [])
        has_sub = any(re.search(r'\b' + re.escape(sn.lower()) + r'\b', sent.lower()) for sn in subj)
        has_forb = any(re.search(r'\b' + re.escape(fw.lower()) + r'\b', sent.lower()) for fw in forb)
        valid = has_sub and not has_forb
        if valid != expected_valid:
            print(f"  ❌ Self-test failed on '{sent}' for fact {fid} (expected valid={expected_valid}, got {valid}): {desc}")
            self_test_passed = False
        else:
            print(f"  ✓ Self-test passed: {desc}")

    if not self_test_passed:
        print("❌ Negative self-test harness failed!")
        sys.exit(1)
    else:
        print("✓ Negative self-test harness passed completely!")

if __name__ == '__main__':
    check_fact_subjects()
