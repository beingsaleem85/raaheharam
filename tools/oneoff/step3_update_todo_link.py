with open('docs/morning-todo.md', 'r', encoding='utf-8') as f:
    text = f.read()

old_step1 = """1. **Step 1: Confirm Facts & Business Details:**
   - Run `php tools/prelaunch-gate.php` initially and after each batch of content edits to monitor unresolved blockers.
   - Replace business contact placeholders (phone, physical address, banking, official email). Note: Company registration or DTS details should only be displayed if you actively choose to publish them.
   - Note on confirmation markers: Custom `{{CONFIRM:...}}` template placeholders do not exist in the codebase; all unconfirmed items are marked with `<span class="verify" data-fact="F-xx">[VERIFY]</span>`.
   - Upload official brand logos and authentic hero photography (replacing placeholder gradients/SVGs).
   - Configure live social media URLs in site settings.
   - Set up Google Search Console verification token (`gsc_verification`) and GA4 Measurement ID (`ga4_id`) in site settings.
   - Scholar reviews and approves the 5 tagged religious guides and 2 service ritual sections."""

new_step1 = """1. **Step 1: Confirm Facts & Business Details:**
   - Run `php tools/prelaunch-gate.php` initially and after each batch of content edits to monitor unresolved blockers.
   - Review and confirm vendor claims in the [Owner Verification Registry](file:///d:/AntiGravity/umrah/docs/owner-verify-list.md) (`docs/owner-verify-list.md`), which catalogs all 54 granular fact categories and their exact source sentences.
   - Replace business contact placeholders (phone, physical address, banking, official email). Note: Company registration or DTS details should only be displayed if you actively choose to publish them.
   - Note on confirmation markers: Custom `{{CONFIRM:...}}` template placeholders do not exist in the codebase; all unconfirmed items are marked with `<span class="verify" data-fact="F-xx">[VERIFY]</span>` and cataloged in [owner-verify-list.md](file:///d:/AntiGravity/umrah/docs/owner-verify-list.md).
   - Upload official brand logos and authentic hero photography (replacing placeholder gradients/SVGs).
   - Configure live social media URLs in site settings.
   - Set up Google Search Console verification token (`gsc_verification`) and GA4 Measurement ID (`ga4_id`) in site settings.
   - Scholar reviews and approves the 5 tagged religious guides and 2 service ritual sections (record sign-off in `/admin-editor` or `site-content.json` -> `review_signoff`)."""

text = text.replace(old_step1.replace('\r\n', '\n'), new_step1.replace('\r\n', '\n'))
text = text.replace(old_step1.replace('\n', '\r\n'), new_step1.replace('\n', '\r\n'))

with open('docs/morning-todo.md', 'w', encoding='utf-8') as f:
    f.write(text)

print("Updated morning-todo.md Step 1 link successfully.")
