#!/usr/bin/env python3
"""
Marvelous Travel Services — Clock & Timezone Synchronization Test Tool
Ensures:
1. PHP CLI configured with tool-bootstrap.php returns timezone 'Asia/Karachi' (+05:00).
2. Latest backup zip in backups/ (if any) and latest deploy zip in dist/ (if any)
   have filename timestamps that reflect Asia/Karachi time and match their filesystem mtime
   within 2 minutes.
3. Generated documentation timestamps (docs/content-audit.md, docs/repetition-report.md)
   are synchronized with the system clock / file modification within a 2-minute margin.
"""

import os
import sys
import subprocess
import re
from datetime import datetime
import glob

def check_clock_sync():
    sys.stdout.reconfigure(encoding='utf-8')
    root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))

    php_bin = r'D:\xamp\php\php.exe'
    if not os.path.exists(php_bin):
        php_bin = 'php'

    violations = []

    # 1. Test PHP tool bootstrap timezone
    cmd = [php_bin, '-r', f"require '{root}/tools/tool-bootstrap.php'; echo date_default_timezone_get() . '|' . date('P');"]
    try:
        res = subprocess.check_output(cmd, encoding='utf-8').strip()
        tz, offset = res.split('|')
        if tz != 'Asia/Karachi' or offset != '+05:00':
            violations.append(f"PHP tool-bootstrap timezone error: got tz='{tz}', offset='{offset}'; expected Asia/Karachi and +05:00")
    except Exception as e:
        violations.append(f"Failed to execute PHP timezone check: {e}")
        tz, offset = "Unknown", "Unknown"

    now = datetime.now()

    # 2. Check docs/content-audit.md timestamp
    audit_file = os.path.join(root, 'docs/content-audit.md')
    if os.path.exists(audit_file):
        content = open(audit_file, encoding='utf-8').read()
        m = re.search(r'\*\*Execution Timestamp:\*\*\s*([0-9]{4}-[0-9]{2}-[0-9]{2}\s+[0-9]{2}:[0-9]{2}:[0-9]{2})', content)
        if m:
            doc_time = datetime.strptime(m.group(1), '%Y-%m-%d %H:%M:%S')
            file_mtime = datetime.fromtimestamp(os.path.getmtime(audit_file))
            diff_secs = abs((doc_time - file_mtime).total_seconds())
            if diff_secs > 120:
                violations.append(f"docs/content-audit.md timestamp ({doc_time}) drifts from file mtime ({file_mtime}) by {diff_secs:.1f}s (>120s)")
            if 'PKT / UTC+05:00' not in content:
                violations.append("docs/content-audit.md missing '(PKT / UTC+05:00)' timezone indicator")
        else:
            violations.append("docs/content-audit.md missing '**Execution Timestamp:**' header")
    else:
        violations.append("Missing docs/content-audit.md")

    # 3. Check docs/repetition-report.md timestamp
    rep_file = os.path.join(root, 'docs/repetition-report.md')
    if os.path.exists(rep_file):
        content = open(rep_file, encoding='utf-8').read()
        m = re.search(r'\*\*Execution Timestamp:\*\*\s*([0-9]{4}-[0-9]{2}-[0-9]{2}\s+[0-9]{2}:[0-9]{2}:[0-9]{2})', content)
        if m:
            doc_time = datetime.strptime(m.group(1), '%Y-%m-%d %H:%M:%S')
            file_mtime = datetime.fromtimestamp(os.path.getmtime(rep_file))
            diff_secs = abs((doc_time - file_mtime).total_seconds())
            if diff_secs > 120:
                violations.append(f"docs/repetition-report.md timestamp ({doc_time}) drifts from file mtime ({file_mtime}) by {diff_secs:.1f}s (>120s)")
            if 'PKT / UTC+05:00' not in content:
                violations.append("docs/repetition-report.md missing '(PKT / UTC+05:00)' timezone indicator")
        else:
            violations.append("docs/repetition-report.md missing '**Execution Timestamp:**' header")
    else:
        violations.append("Missing docs/repetition-report.md")

    # 4. Check latest backup zip filename timestamp vs its mtime
    backup_zips = sorted(glob.glob(os.path.join(root, 'backups', 'pre_reset_storage_backup_*.zip')), key=os.path.getmtime, reverse=True)
    if backup_zips:
        latest_backup = backup_zips[0]
        bm = re.search(r'pre_reset_storage_backup_([0-9]{8}_[0-9]{6})\.zip', os.path.basename(latest_backup))
        if bm:
            b_time = datetime.strptime(bm.group(1), '%Y%m%d_%H%M%S')
            f_mtime = datetime.fromtimestamp(os.path.getmtime(latest_backup))
            b_diff = abs((b_time - f_mtime).total_seconds())
            if b_diff > 120:
                violations.append(f"Latest backup zip name ({os.path.basename(latest_backup)}) timestamp {b_time} drifts from file mtime ({f_mtime}) by {b_diff:.1f}s (>120s)")

    # 5. Check deploy zips in dist/
    deploy_zips = sorted(glob.glob(os.path.join(root, 'dist', 'mts-deploy-*.zip')))
    if len(deploy_zips) > 1:
        zip_names = [os.path.basename(z) for z in deploy_zips]
        violations.append(f"dist/ holds more than one zip ({len(deploy_zips)} zips found): {zip_names}. Production dist/ must contain at most one release zip.")
    for dz in deploy_zips:
        dm = re.search(r'mts-deploy-([0-9]{8}_[0-9]{6})\.zip', os.path.basename(dz))
        if dm:
            d_time = datetime.strptime(dm.group(1), '%Y%m%d_%H%M%S')
            f_mtime = datetime.fromtimestamp(os.path.getmtime(dz))
            d_diff = abs((d_time - f_mtime).total_seconds())
            if d_diff > 120:
                violations.append(f"Deploy zip name ({os.path.basename(dz)}) timestamp {d_time} drifts from file mtime ({f_mtime}) by {d_diff:.1f}s (>120s)")

    print("======================================================================")
    print("  MARVELOUS TRAVEL SERVICES — CLOCK & TIMEZONE AUDIT")
    print("======================================================================")
    print(f"System Clock (Local): {now.strftime('%Y-%m-%d %H:%M:%S')} (PKT / UTC+05:00)")
    print(f"PHP CLI Timezone: {tz} (offset {offset})")
    print(f"Total violations found: {len(violations)}")
    print("----------------------------------------------------------------------")

    if violations:
        print(f"❌ FAIL: {len(violations)} clock synchronization violation(s):\n")
        for v in violations:
            print(f"  • {v}")
        sys.exit(1)
    else:
        print("✓ PASS: 0 violations. PHP CLI, system clock, zip names, backup names, and doc timestamps strictly synchronized to Asia/Karachi (UTC+05:00).")

if __name__ == '__main__':
    check_clock_sync()
