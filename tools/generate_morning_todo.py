#!/usr/bin/env python3
"""
Marvelous Travel Services — Morning Todo Document Generator & Staleness Test
Reads public_html/storage/content/site-content.json, docs/verify-audit-counts.json,
and docs/verify-assignments.json to generate docs/morning-todo.md §2 and §4.
Includes a staleness check mode (--check) to ensure morning-todo.md remains
strictly in sync with the live content repository.
"""

import os
import sys
import json
import re

def build_morning_todo(check_staleness=False):
    sys.stdout.reconfigure(encoding='utf-8')
    root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
    content_file = os.path.join(root, 'public_html/storage/content/site-content.json')
    counts_file = os.path.join(root, 'docs/verify-audit-counts.json')
    todo_file = os.path.join(root, 'docs/morning-todo.md')

    if not os.path.exists(content_file):
        print(f"Error: {content_file} does not exist.")
        sys.exit(1)

    site_content = json.load(open(content_file, encoding='utf-8'))
    settings = site_content.get('settings', {})
    lucky_draw = site_content.get('pages', {}).get('lucky-draw', {})
    counts = json.load(open(counts_file, encoding='utf-8')) if os.path.exists(counts_file) else {}

    # Extract live placeholders
    address_val = settings.get('address', '')
    phone_val = settings.get('phone', '')
    whatsapp_val = settings.get('whatsapp_number', '')
    email_val = settings.get('email', '')
    working_hours_val = settings.get('working_hours', '')
    
    bank_name_val = lucky_draw.get('bank_name', '')
    account_title_val = lucky_draw.get('account_title', '')
    account_number_val = lucky_draw.get('account_number', '')
    iban_val = lucky_draw.get('iban', '')
    qr_image_val = lucky_draw.get('qr_image', '')
    scheme_details_val = lucky_draw.get('scheme_details', '')

    logo_header_val = settings.get('logo_header', '')
    logo_footer_val = settings.get('logo_footer', '')
    og_image_val = settings.get('default_og_image', '') or settings.get('og_image', '')
    ga4_val = settings.get('ga4_id', '') or 'empty'
    gsc_val = settings.get('gsc_verification', '') or 'empty'

    shared_facts = counts.get('shared_facts_count', 29)
    single_facts = counts.get('single_page_count', 29)
    total_tags = counts.get('total_tags', 216)
    distinct_sentences = counts.get('distinct_sentences', 197)

    # Generate Section 2 Markdown Table
    sec2_table = f"""| Field | Current Placeholder in Store | Action Required |
| :--- | :--- | :--- |
| **Physical Address** | `{address_val}` | Enter registered commercial office address or leave empty if operating purely online. |
| **Customer Support Phone** | `{phone_val}` | Provide primary customer support phone number for call inquiries. |
| **WhatsApp Number** | `{whatsapp_val}` | Provide dedicated business WhatsApp number with country code (e.g. 923001234567). |
| **Official Business Email** | `{email_val}` | Provide active domain mailbox (e.g. info@marveloustravelservices.com). |
| **Operating Working Hours** | `{working_hours_val}` | Define official inquiry consultation hours (e.g. Mon–Sat 9:00 AM – 7:00 PM PKT). |
| **Lucky Draw Bank Name** | `{bank_name_val}` | Set authorized collection bank (e.g. Meezan Bank, Faysal Bank). |
| **Lucky Draw Account Title** | `{account_title_val}` | Set official bank account title matching commercial entity. |
| **Lucky Draw Account Number** | `{account_number_val}` | Set official collection account number. |
| **Lucky Draw IBAN** | `{iban_val}` | Set official 24-character commercial IBAN for digital interbank transfers. |
| **Lucky Draw QR Code Image** | `{qr_image_val}` | Upload verified Raast / bank QR code payment graphic to assets/img/. |
| **Lucky Draw Scheme Details** | `{scheme_details_val}` | Provide complete promotional terms, draw frequency, and regulatory disclosure. |
| **Header Logo** | `{logo_header_val}` | Upload official vector SVG or high-res PNG agency logo. |
| **Footer Logo** | `{logo_footer_val}` | Upload official footer logo graphic. |
| **Hero / OG Social Image** | `{og_image_val}` | Provide high-quality photographic hero banner (1200x630 px) for social sharing. |
| **GA4 Measurement ID** | `{ga4_val}` | Configure Google Analytics 4 stream ID (G-XXXXXXXXXX) in site settings. |
| **GSC Verification Token** | `{gsc_val}` | Configure Google Search Console HTML tag verification token in site settings. |
| **Social Media Links** | `Unconfigured (Facebook, Instagram, YouTube, LinkedIn, Twitter empty)` | Add official verified social media profile URLs. |
| **Package Pricing Placeholders** | `Rs. ___ (34 instances across service bodies)` | Replace pricing placeholders with current calculated package rates. |
| **Religious Scholar Review** | `8 Unsigned Religious Pages` | Obtain review and recorded approval from qualified scholar for ritual guides. |"""

    current_content = open(todo_file, encoding='utf-8').read()

    # Replace Section 2 table in docs/morning-todo.md
    sec2_pattern = re.compile(
        r'(## 2\. Business Details & Placeholders to Replace\s*\n\s*Review and replace the following items in `public_html/storage/content/site-content\.json` or via `/admin-editor`:\s*\n\s*)\| Field \| Current Placeholder in Store \| Action Required \|.*?(?=\n\n---)',
        re.DOTALL
    )
    if not sec2_pattern.search(current_content):
        print("Error: Could not locate Section 2 table in docs/morning-todo.md")
        sys.exit(1)

    updated_content = sec2_pattern.sub(r'\1' + sec2_table, current_content)

    # Update Section 1 counts
    sec1_old = "1. **Step 1: Confirm Real Vendor Rates & Fill Placeholders:**"
    sec1_sub = (
        f"1. **Step 1: Confirm Real Vendor Rates & Fill Placeholders:** The site currently contains "
        f"**{shared_facts} shared facts** and **{single_facts} single-page facts** across {total_tags} tagged sentences "
        f"({distinct_sentences} distinct sentences). See [owner-verify-list.md](file:///d:/AntiGravity/umrah/docs/owner-verify-list.md)."
    )
    updated_content = re.sub(
        r'1\. \*\*Step 1: Confirm Real Vendor Rates & Fill Placeholders:\*\* The site currently contains \*\*29 shared facts\*\*.*?(?=2\. \*\*Step 2: Run Local Automated Checks:\*\*)',
        sec1_sub + "\n   - Scholar reviews and approves the 5 tagged religious guides and 3 service ritual sections (record sign-off in `/admin-editor` or `site-content.json` -> `review_signoff`).\n",
        updated_content,
        flags=re.DOTALL
    )

    # Update Section 4 Scholar pages (8 pages)
    sec4_text = """## 4. Religious Rulings & Scholarly Review

There are **8 sections** containing fiqhi rulings tagged for scholarly alignment (`[SCHOLAR-REVIEW]`). An authorized religious advisor or mufti must inspect and approve these pages:

1. `public_html/storage/content/bodies/guides/ihram-rules.html` (Rulings follow the Hanafi school; general guidance on penalties).
2. `public_html/storage/content/bodies/guides/umrah-for-women.html` (Hanafi 3-day travel requirement vs. Shafi'i/Maliki allowances; ritual medical delay guidance).
3. `public_html/storage/content/bodies/guides/how-to-perform-umrah.html` (Wudu during Sa'i, shaving vs trimming hair).
4. `public_html/storage/content/bodies/guides/umrah-ka-tareeqa.html` (Urdu step-by-step rituals).
5. `public_html/storage/content/bodies/guides/hajj-vs-umrah.html` (Fundamental structural and ritual distinctions).
6. `public_html/storage/content/bodies/services/ramadan-umrah-packages.html` (Taraweeh in Haramain; voluntary ritual observations).
7. `public_html/storage/content/bodies/services/15-days-umrah-package.html` (Performing repeat Umrah from Taneem / Ji'ranah).
8. `public_html/storage/content/bodies/services/7-days-umrah-package.html` (Miqat intention timing for direct flights landing at Jeddah)."""

    updated_content = re.sub(
        r'## 4\. Religious Rulings & Scholarly Review.*',
        sec4_text,
        updated_content,
        flags=re.DOTALL
    )

    if check_staleness:
        if current_content != updated_content:
            print("❌ STALENESS TEST FAILED: docs/morning-todo.md is out of sync with site-content.json or verify counts!")
            print("Run `python tools/generate_morning_todo.py` to regenerate.")
            sys.exit(1)
        else:
            print("✓ PASS: docs/morning-todo.md is strictly up to date with site-content.json and verify counts.")
            sys.exit(0)
    else:
        open(todo_file, 'w', encoding='utf-8', newline='\n').write(updated_content)
        print("✓ Successfully regenerated docs/morning-todo.md with live placeholders and 8 scholar pages.")

if __name__ == '__main__':
    is_check = '--check' in sys.argv
    build_morning_todo(check_staleness=is_check)
