"""
Marvelous Travel Services — Documentation Index Generator
Rewritten in Fix Round 14 with dynamic recovery pairs, header timestamps, and strict purpose descriptions.
"""
import os
import sys
import re
import glob
import hashlib
import subprocess
from datetime import datetime, timezone, timedelta

workspace = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
docs_dir = os.path.join(workspace, "docs")
readme_path = os.path.join(docs_dir, "README.md")

tz = timezone(timedelta(hours=5))
now_dt = datetime.now(tz)
now_str = now_dt.strftime('%Y-%m-%d %H:%M:%S PKT')

# 1. Total suites count
run_checks_file = os.path.join(workspace, "tools", "run-checks.ps1")
total_suites_count = 16
if os.path.exists(run_checks_file):
    with open(run_checks_file, "r", encoding="utf-8") as f:
        m = re.search(r'\$TOTAL_SUITES\s*=\s*(\d+)', f.read())
        if m:
            total_suites_count = int(m.group(1))

# 2. Total blockers count
total_blockers_count = 18
prelaunch_file = os.path.join(workspace, "tools", "prelaunch-gate.php")
if os.path.exists(prelaunch_file):
    with open(prelaunch_file, "r", encoding="utf-8") as f:
        matches = re.findall(r"'BLOCKER_[A-Z0-9_]+'\s*=>", f.read())
        if matches:
            total_blockers_count = len(matches)

# 3. Dynamically collect pre-cleanup tags from git
try:
    tag_proc = subprocess.run(['git', 'tag', '-l', 'pre-cleanup-r*'], cwd=workspace, capture_output=True, text=True, encoding='utf-8')
    pre_tags = sorted([t.strip() for t in tag_proc.stdout.splitlines() if t.strip()])
    if not pre_tags:
        pre_tags = ['pre-cleanup-r10', 'pre-cleanup-r11', 'pre-cleanup-r12', 'pre-cleanup-r13', 'pre-cleanup-r14']
except Exception:
    pre_tags = ['pre-cleanup-r10', 'pre-cleanup-r11', 'pre-cleanup-r12', 'pre-cleanup-r13', 'pre-cleanup-r14']

pre_tags_str = ", ".join(f"`{t}`" for t in pre_tags)
sample_recovery_tag = pre_tags[-1]

# 4. Static base documentation metadata
doc_metadata = [
    {
        "file": "README.md",
        "audience": "All Developers & Stakeholders",
        "generator": "tools/generate_docs_index.py",
        "purpose": "Master documentation map and repository recovery index."
    },
    {
        "file": "morning-todo.md",
        "audience": "Business Owner & Site Administrator",
        "generator": "tools/generate_morning_todo.py",
        "purpose": "Actionable checklist for replacing remaining placeholders, banking details, scholar reviews, vendor rates, and operational go-live checks."
    },
    {
        "file": "owner-verify-list.md",
        "audience": "Business Owner & Operations",
        "generator": "tools/reclassify_verify_tags.py",
        "purpose": "Itemized human-review document grouping all verify tags by canonical fact ID with >=8-word fact-specific verification actions."
    },
    {
        "file": "verify-review.csv",
        "audience": "Data Auditors & Operations",
        "generator": "tools/reclassify_verify_tags.py",
        "purpose": "Tabular CSV export of all verify tags, sentences, page paths, facts, and review instructions."
    },
    {
        "file": "facts-registry.md",
        "audience": "Operations & Content Editors",
        "generator": "tools/reclassify_verify_tags.py",
        "purpose": "Master fact catalogue defining all 64 canonical fact IDs, categories, and benchmark sources."
    },
    {
        "file": "deploy-layout.md",
        "audience": "DevOps & Server Administrators",
        "generator": "tools/generate_deploy_layout.py",
        "purpose": "Full specification of server directory layout (Option A vs Option B), Apache hosting rules, and Admin Provisioning Routes A & B."
    },
    {
        "file": "deploy-package-listing.md",
        "audience": "DevOps & Release Engineers",
        "generator": "tools/generate_zip_listing.py",
        "purpose": "File-by-file audit of the latest clean production deployment ZIP (dist/*.zip), verifying zero leaked admin hashes and zero test data."
    },
    {
        "file": "content-audit.md",
        "audience": "SEO & Content Quality Auditors",
        "generator": "tools/content-audit.php",
        "purpose": "Complete metrics on all 29 public bodies: word counts, keyword densities, cross-links, readability, percentage audits, and SAR/currency audit table."
    },
    {
        "file": "repetition-report.md",
        "audience": "Editorial & Content Quality",
        "generator": "tools/generate_repetition_report.py (5-gram + skeleton + H2)",
        "purpose": "5-gram, structural skeleton, and H2 heading overlap audit confirming uniqueness and zero boilerplate spam across service packages and guides."
    },
    {
        "file": "data-models.md",
        "audience": "Developers & Architects",
        "generator": "Hand-authored / tested by tools/test_data_models_doc.py",
        "purpose": "Storage schema definitions for admin_users.json, lucky_draw_entries.json, contact_messages.json, counters.json, versions, bodies, and site-content.json."
    },
    {
        "file": "content-sources.md",
        "audience": "Compliance & Regulatory Auditors",
        "generator": "Hand-authored / tested by tools/test_hand_docs.py",
        "purpose": "Regulatory citations, Nusuk rules, Saudi ministry decrees, the 8 religious-review pages, and the register of unverified facts."
    },
    {
        "file": "seo-keyword-map.md",
        "audience": "SEO Specialists & Marketing",
        "generator": "Hand-authored / tested by tools/test_hand_docs.py",
        "purpose": "Pakistan-level countrywide keyword architecture, target pillars, clusters, and search intent mappings synchronized with seo_year."
    }
]

# Check if active summary document exists in docs/
for fname in sorted(os.listdir(docs_dir)):
    m = re.match(r'fix(\d+)-summary\.md', fname)
    if m:
        rnum = m.group(1)
        doc_metadata.append({
            "file": fname,
            "audience": "Project Stakeholders & Code Reviewers",
            "generator": "hand-written (agent report)",
            "purpose": f"Comprehensive report for Fix Round {rnum}: contradiction resolutions, raw command evidence, and git log history."
        })
        break

# Dynamically derive generator and PKT timestamp for each file
rows = []
for item in doc_metadata:
    fpath = os.path.join(docs_dir, item["file"])
    generator_str = item["generator"]
    time_str = ""
    
    if item["file"] == "README.md":
        time_str = now_str[:16] + " PKT"
    elif os.path.exists(fpath):
        # Read header for generated timestamp
        with open(fpath, "r", encoding="utf-8", errors="ignore") as f:
            head = f.read(600)
        m_gen = re.search(r'Generated by\s+([^\s]+)\s+at\s+([0-9]{4}-[0-9]{2}-[0-9]{2}\s+[0-9]{2}:[0-9]{2})', head)
        if m_gen:
            gen_script = m_gen.group(1)
            time_str = m_gen.group(2) + " PKT"
            if "generate_repetition_report" not in item["generator"]:
                generator_str = f"`{gen_script}`"
            elif not generator_str.startswith("`") and not generator_str.startswith("Hand") and not generator_str.startswith("hand"):
                generator_str = f"`{generator_str}`"
        else:
            # Hand-written: read git log -1 format=%cd
            res = subprocess.run(['git', 'log', '-1', '--format=%cd', '--date=format:%Y-%m-%d %H:%M', fpath], cwd=workspace, capture_output=True, text=True, encoding='utf-8')
            git_date = res.stdout.strip()
            if git_date:
                time_str = git_date + " PKT"
            else:
                mtime = os.path.getmtime(fpath)
                dt = datetime.fromtimestamp(mtime, tz)
                time_str = dt.strftime('%Y-%m-%d %H:%M PKT')
    else:
        time_str = now_str[:16] + " PKT"
        
    if not generator_str.startswith("`") and not generator_str.startswith("Hand") and not generator_str.startswith("hand"):
        generator_str = f"`{generator_str}`"

    rows.append(f"| [`{item['file']}`]({item['file']}) | {item['audience']} | {generator_str} | {time_str} | {item['purpose']} |")

rows_block = "\n".join(rows)

# Dynamic recovery pairs: for summaries that existed in an earlier tag but not in working tree
existing_docs = set(os.listdir(docs_dir))
recovery_pairs = []
for r in range(10, 20):
    sfile = f"fix{r}-summary.md"
    if sfile in existing_docs:
        continue
    best_tag = None
    for tag in reversed(pre_tags):
        res = subprocess.run(['git', 'cat-file', '-e', f'{tag}:docs/{sfile}'], cwd=workspace, capture_output=True)
        if res.returncode == 0:
            best_tag = tag
            break
    if best_tag:
        recovery_pairs.append((sfile, best_tag))

recovery_lines = [f"- `docs/{sf}` -> `git checkout {tg} -- docs/{sf}`" for sf, tg in recovery_pairs]
recovery_block = "\n".join(recovery_lines)

# Compute README content hash
h_idx = hashlib.sha256()
for p in sorted(glob.glob(os.path.join(docs_dir, '*.md'))):
    if os.path.basename(p) not in ('README.md', 'content-audit.md', 'repetition-report.md'):
        with open(p, 'rb') as fp:
            h_idx.update(fp.read())
for p in [run_checks_file, os.path.join(workspace, "tools", "prelaunch-gate.php")]:
    if os.path.exists(p):
        with open(p, 'rb') as fp:
            h_idx.update(fp.read())
docs_index_source_hash = h_idx.hexdigest()

content = f"""<!-- Generated by tools/generate_docs_index.py at {now_str}. Do not hand-edit. -->
<!-- source-hash: {docs_index_source_hash} -->
# Marvelous Travel Services — Documentation Index & Repository Guide

> **Master Repository Index**  
> **Last Synchronized:** {now_str}  
> **Single Source of Truth:** All active project records, schemas, operational checklists, and deployment manifests.

---

## 1. Active Documentation Registry

| File | Primary Audience | Generator / Source Tool | Last Generated / Verified (PKT) | Purpose & Contents |
|---|---|---|---|---|
{rows_block}

---

## 2. Historical & Archived Documents Recovery Note

> [!NOTE]
> Older rounds' audit summaries (`fix2-summary.md` through `fix10-summary.md`), transitional checkpoint reports (`round9-checkpoint.md`), and historical phase milestone logs (`phase1-verification.md` through `phase6-verification.md`) were pruned from the active tree during cleanup passes to ensure documentation integrity and prevent stale contradictory metrics.
>
> **Available Recovery Tags:** {pre_tags_str}
>
> **To recover any archived documentation file:**
> ```bash
> git checkout {sample_recovery_tag} -- docs/<filename>
> ```
> Archived summaries and their exact recovery tags:
{recovery_block}

---

## 3. Automated Check & Test Harness Entrypoints

All documentation and codebase assertions are continuously validated by our automated test suites:
- **Master Automated Check Suite:** `powershell -ExecutionPolicy Bypass -File tools/run-checks.ps1` ({total_suites_count} comprehensive suites).
- **Pre-Launch Gate Enforcer:** `php tools/prelaunch-gate.php` (blocks release until all {total_blockers_count} launch actions are satisfied).
- **Documentation Staleness Suite:** `python tools/test_generated_docs_staleness.py` (guarantees documentation matches content stores).
- **Hand-Written Documentation Truth Suite:** `python tools/test_hand_docs.py` (guarantees hand-written docs match repository data).
- **Admin Provisioning Suite:** `python tools/test_admin_provisioning_routes.py` (verifies Route A and Route B in isolated environments).
"""

with open(readme_path, 'w', encoding='utf-8') as f:
    f.write(content)

print(f"Generated {readme_path} successfully.")
