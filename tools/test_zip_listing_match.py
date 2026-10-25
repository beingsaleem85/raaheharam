#!/usr/bin/env python3
"""
Verify docs/deploy-package-listing.md matches the live release ZIP in dist/
Checks:
- Archive name
- Total file count
- Total uncompressed and compressed bytes
- Individual entry paths, sizes, and CRC32
"""

import glob
import os
import sys
import zipfile
import re

sys.stdout.reconfigure(encoding='utf-8')

def verify_zip_listing(manifest_path='docs/deploy-package-listing.md', dist_dir='dist'):
    if not os.path.exists(manifest_path):
        print(f"ERROR: Manifest {manifest_path} does not exist.")
        return 1

    zips = sorted(glob.glob(os.path.join(dist_dir, 'mts-deploy-*.zip')))
    if not zips:
        print(f"ERROR: No release ZIP found in {dist_dir}.")
        return 1

    live_zip = zips[-1]
    live_name = os.path.basename(live_zip)
    live_size = os.path.getsize(live_zip)

    with open(manifest_path, 'r', encoding='utf-8') as f:
        manifest_text = f.read()

    # Check archive name
    name_match = re.search(r'\*\*Archive Name:\*\*\s*`([^`]+)`', manifest_text)
    if not name_match:
        print("ERROR: Archive name not found in manifest.")
        return 1
    manifest_name = name_match.group(1)
    if manifest_name != live_name:
        print(f"MISMATCH: Manifest specifies '{manifest_name}' but live zip is '{live_name}'.")
        return 1

    # Check total size
    size_match = re.search(r'\*\*Archive Size:\*\*\s*[^(]+\(([0-9,]+)\s*bytes\)', manifest_text)
    if not size_match:
        print("ERROR: Archive size in bytes not found in manifest.")
        return 1
    manifest_size = int(size_match.group(1).replace(',', ''))
    if manifest_size != live_size:
        print(f"MISMATCH: Manifest states {manifest_size} bytes, live zip is {live_size} bytes.")
        return 1

    # Check total entries
    entries_match = re.search(r'\*\*Total Entries:\*\*\s*(\d+)', manifest_text)
    if not entries_match:
        print("ERROR: Total entries not found in manifest.")
        return 1
    manifest_entries = int(entries_match.group(1))

    # Read live zip entries
    with zipfile.ZipFile(live_zip, 'r') as zf:
        infolist = zf.infolist()

    if len(infolist) != manifest_entries:
        print(f"MISMATCH: Manifest states {manifest_entries} entries, live zip contains {len(infolist)}.")
        return 1

    # Parse table rows from manifest
    # Format: | `path` | 1,234 B | 567 B | `CRC32` |
    row_pattern = re.compile(r'\|\s*`([^`]+)`\s*\|\s*([0-9,]+)\s*B\s*\|\s*([0-9,]+)\s*B\s*\|\s*`([0-9A-Fa-f]{8})`\s*\|')
    manifest_files = {}
    for line in manifest_text.splitlines():
        m = row_pattern.match(line.strip())
        if m:
            path, uncomp, comp, crc = m.groups()
            manifest_files[path] = {
                'uncomp': int(uncomp.replace(',', '')),
                'comp': int(comp.replace(',', '')),
                'crc': crc.upper()
            }

    if len(manifest_files) != len(infolist):
        print(f"MISMATCH: Manifest table contains {len(manifest_files)} parsed rows, expected {len(infolist)}.")
        return 1

    # Compare every live file
    for info in infolist:
        p = info.filename
        if p not in manifest_files:
            print(f"MISMATCH: Live zip contains '{p}', which is missing from manifest table.")
            return 1
        m_entry = manifest_files[p]
        live_crc = f"{info.CRC:08X}"
        if m_entry['uncomp'] != info.file_size:
            print(f"MISMATCH [{p}]: Manifest uncompressed size {m_entry['uncomp']} != live {info.file_size}.")
            return 1
        if m_entry['comp'] != info.compress_size:
            print(f"MISMATCH [{p}]: Manifest compressed size {m_entry['comp']} != live {info.compress_size}.")
            return 1
        if m_entry['crc'] != live_crc:
            print(f"MISMATCH [{p}]: Manifest CRC {m_entry['crc']} != live {live_crc}.")
            return 1

    print("======================================================================")
    print("  MARVELOUS TRAVEL SERVICES — DEPLOY ZIP MANIFEST VERIFIER")
    print("======================================================================")
    print(f"Manifest File: {manifest_path}")
    print(f"Live ZIP:      {live_zip} ({live_size:,} bytes, {len(infolist)} entries)")
    print("----------------------------------------------------------------------")
    print("✓ PASS: Manifest strictly matches live release ZIP (name, byte size, count, CRCs).")
    return 0

if __name__ == '__main__':
    sys.exit(verify_zip_listing())
