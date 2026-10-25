#!/usr/bin/env python3
"""
Documentation and CSV/JSON Format Linter (Strict)
Scans docs/*.md, docs/*.csv, docs/*.json for:
- Control characters (\x08 backspace, stray tabs inside words, etc.)
- Literal escaped \n or \t outside fenced code blocks
- Broken markdown table rows (column count != header column count)
- Absolute local links like file:///
"""

import os
import sys
import glob
import re
import json
import csv

sys.stdout.reconfigure(encoding='utf-8')

def lint_docs(target_dir='docs'):
    errors = []
    scanned = 0

    if not os.path.exists(target_dir):
        print(f"Directory {target_dir} does not exist.")
        return 1

    # Scan .md files
    for fpath in sorted(glob.glob(os.path.join(target_dir, '**', '*.md'), recursive=True)):
        scanned += 1
        rel = os.path.relpath(fpath, '.')
        with open(fpath, 'r', encoding='utf-8', errors='replace') as f:
            lines = f.readlines()

        in_code_block = False
        table_cols = None
        table_start_line = 0

        for idx, line in enumerate(lines, 1):
            raw = line.rstrip('\r\n')

            # Code block toggle
            if raw.strip().startswith('```') or raw.strip().startswith('````'):
                in_code_block = not in_code_block
                continue

            if in_code_block:
                continue

            # 1. Control characters check (excluding \t if used as indent, but catch \x08, \x00, \x07, etc.)
            for c in raw:
                if ord(c) < 32 and c not in ('\t', '\n', '\r'):
                    errors.append(f"[{rel}:{idx}] Control character U+{ord(c):04X} detected.")

            # 2. Stray tab inside word
            if re.search(r'\w\t\w', raw):
                errors.append(f"[{rel}:{idx}] Stray TAB character inside word detected.")

            # 3. Literal \\n or \\t outside code blocks
            # Match literal \n or \t (i.e. two characters backslash then n/t)
            if re.search(r'(?<!\\)\\[nt](?!\w)', raw):
                errors.append(f"[{rel}:{idx}] Unescaped literal \\n or \\t escape sequence outside code block.")

            # 4. Check for file:/// absolute links
            if 'file:///' in raw:
                errors.append(f"[{rel}:{idx}] Forbidden absolute 'file:///' link detected. Use relative repository paths.")

            # 5. Table rows column count validation
            stripped = raw.strip()
            if stripped.startswith('|') and stripped.endswith('|'):
                # Split by pipe, ignoring escaped \|
                parts = re.split(r'(?<!\\)\|', stripped)
                # First and last are empty strings due to leading/trailing pipe
                cols = [p.strip() for p in parts[1:-1]]
                
                # Check if separator row
                is_separator = all(re.match(r'^:?-+:?$', c) for c in cols)
                if is_separator:
                    continue

                if table_cols is None:
                    # Header row
                    table_cols = len(cols)
                    table_start_line = idx
                else:
                    if len(cols) != table_cols:
                        errors.append(f"[{rel}:{idx}] Table column count mismatch: header has {table_cols} columns, row has {len(cols)} columns.")
            else:
                table_cols = None

    # Scan .csv files
    for fpath in sorted(glob.glob(os.path.join(target_dir, '**', '*.csv'), recursive=True)):
        scanned += 1
        rel = os.path.relpath(fpath, '.')
        with open(fpath, 'r', encoding='utf-8', errors='replace') as f:
            reader = csv.reader(f)
            header_len = None
            for idx, row in enumerate(reader, 1):
                if not row or (len(row) == 1 and row[0].startswith('#')):
                    continue
                for cell in row:
                    for c in cell:
                        if ord(c) < 32 and c not in ('\t', '\n', '\r'):
                            errors.append(f"[{rel}:{idx}] CSV cell contains control character U+{ord(c):04X}.")
                    if 'file:///' in cell:
                        errors.append(f"[{rel}:{idx}] CSV cell contains forbidden 'file:///' link.")
                if header_len is None:
                    header_len = len(row)
                elif len(row) != header_len:
                    errors.append(f"[{rel}:{idx}] CSV row column count mismatch: expected {header_len}, got {len(row)}.")

    # Scan .json files
    for fpath in sorted(glob.glob(os.path.join(target_dir, '**', '*.json'), recursive=True)):
        scanned += 1
        rel = os.path.relpath(fpath, '.')
        with open(fpath, 'r', encoding='utf-8') as f:
            content = f.read()
        try:
            json.loads(content)
        except Exception as e:
            errors.append(f"[{rel}] Invalid JSON: {e}")

    print("======================================================================")
    print("  MARVELOUS TRAVEL SERVICES — DOCUMENTATION & STORE LINTER")
    print("======================================================================")
    print(f"Audited {scanned} documentation files in '{target_dir}'.")
    print(f"Total violations detected: {len(errors)}")
    print("----------------------------------------------------------------------")

    if errors:
        print(f"❌ FAIL: {len(errors)} documentation format violation(s):")
        for err in errors[:25]:
            print(f"  • {err}")
        if len(errors) > 25:
            print(f"  ... (+{len(errors) - 25} more violations)")
        return 1

    print("✓ PASS: 0 violations. All documentation tables, escape sequences, and links are well-formed.")
    return 0

if __name__ == '__main__':
    target = sys.argv[1] if len(sys.argv) > 1 else 'docs'
    sys.exit(lint_docs(target))
