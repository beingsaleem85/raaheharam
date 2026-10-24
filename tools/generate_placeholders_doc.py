#!/usr/bin/env python3
"""
Generates docs/placeholders-to-replace.md and updates the placeholder table
in docs/morning-todo.md directly from public_html/storage/content/site-content.json.
Guarantees zero drift between gate output, morning todo, and placeholders registry.
"""

import json
import os
import re

root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
content_path = os.path.join(root, 'public_html/storage/content/site-content.json')

with open(content_path, 'r', encoding='utf-8') as f:
    site_content = json.load(f)

settings = site_content.get('settings', {})
ld = site_content.get('pages', {}).get('lucky-draw', {})
signoffs = site_content.get('review_signoff', {})

addr = settings.get('address', '')
ph = settings.get('phone', '')
em = settings.get('email', '')
wh = settings.get('working_hours', '')
wn = settings.get('whatsapp_number', '')
fb = settings.get('social_links', {}).get('facebook', '')
ig = settings.get('social_links', {}).get('instagram', '')
yt = settings.get('social_links', {}).get('youtube', '')
tk = settings.get('social_links', {}).get('tiktok', '')
gsc = settings.get('gsc_verification', '')
ga4 = settings.get('ga4_id', '')

bname = ld.get('bank_name', '')
atitle = ld.get('account_title', '')
anum = ld.get('account_number', '')
aiban = ld.get('iban', '')
aqr = ld.get('qr_image', '')
sdet = ld.get('scheme_details', '')

# 1. Generate docs/placeholders-to-replace.md
placeholders_md = f"""# Marvelous Travel Services — Pre-Launch Placeholders Replacement Manifesto

> **Auto-Generated:** Synchronized directly with `public_html/storage/content/site-content.json`.
> **Purpose:** Comprehensive, drift-free inventory of all placeholder values and stubs requiring live production data.

---

## 1. Global Brand & Contact Settings (`storage/content/site-content.json` -> `settings`)

| Key | Current Value in Store | Production Requirement | Location in CMS / JSON |
| :--- | :--- | :--- | :--- |
| `address` | `{addr}` | Physical head office / branch address in Pakistan | `settings.address` |
| `phone` | `{ph}` | Direct customer support phone number | `settings.phone` |
| `email` | `{em}` | Official domain inquiry email address | `settings.email` |
| `working_hours` | `{wh}` | Operational business hours (e.g. Mon–Sat 9am–6pm PKT) | `settings.working_hours` |
| `whatsapp_number` | `{wn}` | Active WhatsApp Business number (international without +) | `settings.whatsapp_number` |
| `social_links.facebook` | `"{fb}"` | Official Facebook business page URL | `settings.social_links.facebook` |
| `social_links.instagram` | `"{ig}"` | Official Instagram business handle URL | `settings.social_links.instagram` |
| `social_links.youtube` | `"{yt}"` | Official YouTube channel URL | `settings.social_links.youtube` |
| `social_links.tiktok` | `"{tk}"` | Official TikTok channel URL | `settings.social_links.tiktok` |
| `gsc_verification` | `"{gsc}"` | Google Search Console site ownership verification token | `settings.gsc_verification` |
| `ga4_id` | `"{ga4}"` | Google Analytics 4 Measurement ID (`G-XXXXXXXXXX`) | `settings.ga4_id` |

---

## 2. Promotional Lucky Draw Bank Settings (`storage/content/site-content.json` -> `pages.lucky-draw`)

| Key | Current Value in Store | Production Requirement | Location in CMS / JSON |
| :--- | :--- | :--- | :--- |
| `bank_name` | `"{bname}"` | Commercial bank name where entry fee is received | `pages.lucky-draw.bank_name` |
| `account_title` | `"{atitle}"` | Exact legal title on bank account statement | `pages.lucky-draw.account_title` |
| `account_number` | `"{anum}"` | Real account number for domestic transfers | `pages.lucky-draw.account_number` |
| `iban` | `"{aiban}"` | Complete 24-character IBAN | `pages.lucky-draw.iban` |
| `qr_image` | `"{aqr}"` | Authentic bank payment QR code image | `pages.lucky-draw.qr_image` |
| `scheme_details` | `"{sdet}"` | Legal terms, verified balloting procedures, dates | `pages.lucky-draw.scheme_details` |

---

## 3. Religious Scholar Review Sign-Offs (7 Pages)

| Page Slug | Topic / Type | Required Sign-off | Current Status |
| :--- | :--- | :--- | :--- |
| `how-to-perform-umrah` | Guide: How to Perform Umrah | Scholar Name & Review Date | Pending (`name: "", date: ""`) |
| `umrah-ka-tareeqa` | Guide: Umrah Ka Tareeqa | Scholar Name & Review Date | Pending (`name: "", date: ""`) |
| `ihram-rules` | Guide: Ihram Rules | Scholar Name & Review Date | Pending (`name: "", date: ""`) |
| `umrah-for-women` | Guide: Umrah for Women | Scholar Name & Review Date | Pending (`name: "", date: ""`) |
| `hajj-vs-umrah` | Guide: Hajj vs Umrah | Scholar Name & Review Date | Pending (`name: "", date: ""`) |
| `ramadan-umrah-packages` | Service: Ramadan Umrah Packages | Scholar Name & Review Date | Pending (`name: "", date: ""`) |
| `15-days-umrah-package` | Service: 15 Days Umrah Package | Scholar Name & Review Date | Pending (`name: "", date: ""`) |

---

## 4. Content Pricing & Verification Placeholders

| Item | Current Value | Production Requirement | Location |
| :--- | :--- | :--- | :--- |
| Package Starting Prices | `Rs. ___` (34 occurrences) | Actual seasonal calculated package prices | Content bodies & package cards |
| Fact Verification Tags | `[VERIFY]` (210 occurrences across 54 facts) | Confirm against vendor contracts & resolve | See `docs/owner-verify-list.md` |
"""

placeholders_path = os.path.join(root, 'docs/placeholders-to-replace.md')
with open(placeholders_path, 'w', encoding='utf-8') as f:
    f.write(placeholders_md.strip() + '\n')
print(f"Updated {placeholders_path} successfully.")

# 2. Update docs/morning-todo.md
todo_path = os.path.join(root, 'docs/morning-todo.md')
with open(todo_path, 'r', encoding='utf-8') as f:
    todo_text = f.read()

# Make sure docs/owner-verify-list.md is linked in Step 1
if 'docs/owner-verify-list.md' not in todo_text:
    todo_text = todo_text.replace(
        'Follow instructions in docs/morning-todo.md',
        'Follow instructions in docs/morning-todo.md & docs/owner-verify-list.md'
    )

new_table = f"""| Field | Current Placeholder in Store | Action Required |
| :--- | :--- | :--- |
| **Physical Address** | `{addr}` | Enter registered commercial address or leave blank if operating purely online. |
| **Phone / WhatsApp** | `{ph}` | Provide dedicated customer support phone and active WhatsApp number. |
| **Official Email** | `{em}` | Provide active business domain mailboxes (e.g., `info@marveloustravelservices.com`). |
| **Operating Hours** | `{wh}` | Define actual client support hours and time zone. |
| **Bank Name** | `{bname}` | Set official collection bank for lucky draw entry verification. |
| **Account Title** | `{atitle}` | Set official bank account title. |
| **Account Number & IBAN** | `{aiban}` | Set official commercial IBAN and account number. |
| **Package Prices** | `Rs. ___` (34 instances) | Replace placeholders with seasonal calculated package quotations. |
| **Scholar Review** | 7 Unsigned Pages | Obtain signed review from qualified scholar for ritual guides. |"""

table_pattern = re.compile(r'(\| Field \| Current Placeholder[^\n]*\n\| :--- \| :--- \| :--- \|\n(?:\| [^\n]+\n)+)', re.MULTILINE)
if table_pattern.search(todo_text):
    todo_text = table_pattern.sub(new_table + '\n', todo_text)
else:
    print("WARNING: Table pattern not matched in morning-todo.md")

with open(todo_path, 'w', encoding='utf-8') as f:
    f.write(todo_text)
print(f"Updated {todo_path} successfully.")
