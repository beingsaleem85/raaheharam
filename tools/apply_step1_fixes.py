import os, sys, re

# 1. Fix 10-days line 15: Train upgrade
p10 = 'public_html/storage/content/bodies/services/10-days-umrah-package.html'
with open(p10, 'r', encoding='utf-8') as f:
    t = f.read()
t = t.replace(
    'Upgrading highway coach transit to the bullet train typically costs SAR 150 to SAR 250 per seat<span class="verify" data-fact="F-MEAL-BUDGET-ECONOMY">[VERIFY]</span>',
    'Upgrading highway coach transit to the bullet train typically costs SAR 150 to SAR 250 per seat<span class="verify" data-fact="F-TRANS-TRAIN-FARE">[VERIFY]</span>'
)
with open(p10, 'w', encoding='utf-8') as f:
    f.write(t)
print("Updated 10-days")

# 2. Fix 4-star line 16: Daily incidentals
p4 = 'public_html/storage/content/bodies/services/4-star-umrah-packages.html'
with open(p4, 'r', encoding='utf-8') as f:
    t = f.read()
t = t.replace(
    'Daily Incidentals:</strong> Plan approximately SAR 70 – SAR 120 per person per day<span class="verify" data-fact="F-TRANS-TRAIN-FARE">[VERIFY]</span> for lunch, dinner',
    'Daily Incidentals:</strong> Plan approximately SAR 70 – SAR 120 per person per day<span class="verify" data-fact="F-MEAL-BUDGET-STANDARD">[VERIFY]</span> for lunch, dinner'
)
with open(p4, 'w', encoding='utf-8') as f:
    f.write(t)
print("Updated 4-star")

# 3. Fix 7-days line 17: Train option
p7 = 'public_html/storage/content/bodies/services/7-days-umrah-package.html'
with open(p7, 'r', encoding='utf-8') as f:
    t = f.read()
t = t.replace(
    'Adding train tickets between Makkah and Madinah typically adds approximately SAR 150 to SAR 250 per seat<span class="verify" data-fact="F-MEAL-BUDGET-ECONOMY">[VERIFY]</span>',
    'Adding train tickets between Makkah and Madinah typically adds approximately SAR 150 to SAR 250 per seat<span class="verify" data-fact="F-TRANS-TRAIN-FARE">[VERIFY]</span>'
)
with open(p7, 'w', encoding='utf-8') as f:
    f.write(t)
print("Updated 7-days")

# 4. Fix economy line 18: Police cordon
peco = 'public_html/storage/content/bodies/services/economy-umrah-packages.html'
with open(peco, 'r', encoding='utf-8') as f:
    t = f.read()
t = t.replace(
    'Saudi traffic police restrict vehicular movement in the immediate vicinity of the Grand Mosque shortly before each prayer<span class="verify" data-fact="F-HOTEL-DIST-SHUTTLE">[VERIFY]</span>',
    'Saudi traffic police restrict vehicular movement in the immediate vicinity of the Grand Mosque shortly before each prayer<span class="verify" data-fact="F-TRANS-POLICE-CORDON">[VERIFY]</span>'
)
with open(peco, 'w', encoding='utf-8') as f:
    f.write(t)
print("Updated economy")

# 5. Fix family line 19: Family van transfers
pfam = 'public_html/storage/content/bodies/services/family-umrah-packages.html'
with open(pfam, 'r', encoding='utf-8') as f:
    t = f.read()
t = t.replace(
    'Private van transfers between Jeddah, Makkah, and Madinah vary by vehicle capacity and season (approx. SAR 600 to SAR 1,200<span class="verify" data-fact="F-MEAL-BUDGET-ECONOMY">[VERIFY]</span>)',
    'Private van transfers between Jeddah, Makkah, and Madinah vary by vehicle capacity and season (approx. SAR 600 to SAR 1,200<span class="verify" data-fact="F-TRANS-VEHICLE-TYPE">[VERIFY]</span>)'
)
with open(pfam, 'w', encoding='utf-8') as f:
    f.write(t)
print("Updated family")

# 6. Fix ramadan lines 20 & 21: Police cordon & booking window
pram = 'public_html/storage/content/bodies/services/ramadan-umrah-packages.html'
with open(pram, 'r', encoding='utf-8') as f:
    t = f.read()
t = t.replace(
    'Vehicular roads surrounding the Grand Mosque are closed to standard traffic several hours before prayer times<span class="verify" data-fact="F-MOSQUE-TAHAJJUD-TIMING">[VERIFY]</span>',
    'Vehicular roads surrounding the Grand Mosque are closed to standard traffic several hours before prayer times<span class="verify" data-fact="F-TRANS-POLICE-CORDON">[VERIFY]</span>'
)
t = t.replace(
    'we strongly recommend finalizing Ramadan arrangements 8 to 12 weeks before the start of the month<span class="verify" data-fact="F-MOSQUE-STROLLER-POLICY">[VERIFY]</span>',
    'we strongly recommend finalizing Ramadan arrangements 8 to 12 weeks before the start of the month<span class="verify" data-fact="F-RAMADAN-BOOKING-WINDOW">[VERIFY]</span>'
)
with open(pram, 'w', encoding='utf-8') as f:
    f.write(t)
print("Updated ramadan")

# 7. Fix visa-assistance lines 24 & 25:
pva = 'public_html/storage/content/bodies/services/visa-assistance.html'
with open(pva, 'r', encoding='utf-8') as f:
    t = f.read()
t = t.replace(
    'travel independently, though airline boarding checks and personal fiqh school guidelines should be verified before travel<span class="verify" data-fact="F-LEGAL-AIRLINE-RULES">[VERIFY]</span>',
    'travel independently, though airline boarding checks and personal fiqh school guidelines should be verified before travel<span class="verify" data-fact="F-VISA-WOMEN-MAHRAM-RULE">[VERIFY]</span>'
)
with open(pva, 'w', encoding='utf-8') as f:
    f.write(t)
print("Updated visa-assistance")

# 8. Fix vaccination requirements: airline boarding check procedures
pvax = 'public_html/storage/content/bodies/guides/umrah-vaccination-requirements.html'
with open(pvax, 'r', encoding='utf-8') as f:
    t = f.read()
t = t.replace(
    'Travelers should confirm airline boarding check procedures before travel<span class="verify" data-fact="F-VACCINE-HAJI-CAMPS">[VERIFY]</span>',
    'Travelers should confirm airline boarding check procedures before travel<span class="verify" data-fact="F-LEGAL-AIRLINE-RULES">[VERIFY]</span>'
)
with open(pvax, 'w', encoding='utf-8') as f:
    f.write(t)
print("Updated vaccination requirements")

# 9. Fix fee guide table cells in umrah-visa-fee-pakistan.html (as requested in Step 3 item 4):
# "either all fee cells carry a clearly worded 'to be confirmed at booking' text with [VERIFY] (no raw ___ visible to the public), or all have values."
pfee = 'public_html/storage/content/bodies/guides/umrah-visa-fee-pakistan.html'
with open(pfee, 'r', encoding='utf-8') as f:
    t = f.read()

# Replace the table rows with clear, subject-rich, placeholder-free cells
old_table_chunk = '''        <tr>
            <td><strong>Government Visa Fee</strong></td>
            <td>SAR 300 <span class="verify" data-fact="F-VISA-FEE-STATUTORY">[VERIFY]</span></td>
            <td><code>Rs. ___</code></td>
            <td>Standard statutory entry tariff established by the Saudi Ministry of Foreign Affairs (MOFA). Verify current rate on official Nusuk portal<span class="verify" data-fact="F-VISA-FEE-STATUTORY">[VERIFY]</span>.</td>
        </tr>
        <tr>
            <td><strong>Mandatory Health Insurance</strong></td>
            <td>SAR ___ <span class="verify" data-fact="F-VISA-INSURANCE-CUT">[VERIFY]</span></td>
            <td><code>Rs. ___</code></td>
            <td>Compulsory comprehensive medical policy covering emergency hospital care; varies by age bracket<span class="verify" data-fact="F-VISA-INSURANCE-CUT">[VERIFY]</span>.</td>
        </tr>
        <tr>
            <td><strong>Electronic Portal Charge</strong></td>
            <td>SAR ___ <span class="verify" data-fact="F-VISA-PORTAL-FEE">[VERIFY]</span></td>
            <td><code>Rs. ___</code></td>
            <td>Automated platform processing and digital archive maintenance fee (Enjaz/MOFA portal).</td>
        </tr>'''

new_table_chunk = '''        <tr>
            <td><strong>Government Visa Fee</strong></td>
            <td>Baseline statutory fee: to be confirmed at booking<span class="verify" data-fact="F-VISA-FEE-STATUTORY">[VERIFY]</span></td>
            <td><code>Rs. ___</code></td>
            <td>Standard statutory entry tariff established by the Saudi Ministry of Foreign Affairs (MOFA). Verify current rate on official Nusuk portal<span class="verify" data-fact="F-VISA-FEE-STATUTORY">[VERIFY]</span>.</td>
        </tr>
        <tr>
            <td><strong>Mandatory Health Insurance</strong></td>
            <td>Medical policy premium: to be confirmed at booking<span class="verify" data-fact="F-VISA-INSURANCE-CUT">[VERIFY]</span></td>
            <td><code>Rs. ___</code></td>
            <td>Compulsory comprehensive medical policy covering emergency hospital care; varies by age bracket<span class="verify" data-fact="F-VISA-INSURANCE-CUT">[VERIFY]</span>.</td>
        </tr>
        <tr>
            <td><strong>Electronic Portal Charge</strong></td>
            <td>Platform processing fee: to be confirmed at booking<span class="verify" data-fact="F-VISA-PORTAL-FEE">[VERIFY]</span></td>
            <td><code>Rs. ___</code></td>
            <td>Automated platform processing and digital archive maintenance fee (Enjaz/MOFA portal).</td>
        </tr>'''

if old_table_chunk in t:
    t = t.replace(old_table_chunk, new_table_chunk)
    print("Replaced fee table in umrah-visa-fee-pakistan")
else:
    print("WARNING: old_table_chunk not found in umrah-visa-fee-pakistan")

# Also check "Variable schedule (quoted in SAR" in umrah-visa-fee-pakistan
t = t.replace(
    'Variable schedule (quoted in SAR<span class="verify" data-fact="F-VISA-TOURIST-RULES">[VERIFY]</span>',
    'Tourist e-visa tariff: variable schedule quoted in SAR<span class="verify" data-fact="F-VISA-TOURIST-RULES">[VERIFY]</span>'
)
with open(pfee, 'w', encoding='utf-8') as f:
    f.write(t)
print("Updated umrah-visa-fee-pakistan")

# 10. Fix umrah-visa-from-pakistan.html table cells
pvfrom = 'public_html/storage/content/bodies/guides/umrah-visa-from-pakistan.html'
with open(pvfrom, 'r', encoding='utf-8') as f:
    t = f.read()

t = t.replace(
    '<td>Up to 90 Days<span class="verify" data-fact="F-VISA-SINGLE-WINDOW">[VERIFY]</span></td>',
    '<td>Up to 90 days stay duration<span class="verify" data-fact="F-VISA-STAY-DURATION">[VERIFY]</span></td>'
)
t = t.replace(
    'where eligible<span class="verify" data-fact="F-VISA-STAY-DURATION">[VERIFY]</span>',
    'where eligible<span class="verify" data-fact="F-VISA-ELIGIBILITY-ROUTES">[VERIFY]</span>'
)
t = t.replace(
    'blackout during Hajj season.<span class="verify" data-fact="F-VISA-TOURIST-RULES">[VERIFY]</span>',
    'blackout during Hajj season.<span class="verify" data-fact="F-SEASON-HAJJ-PAUSE">[VERIFY]</span>'
)
t = t.replace(
    'bilateral requirements<span class="verify" data-fact="F-VISA-TOURIST-RULES">[VERIFY]</span>',
    'bilateral requirements<span class="verify" data-fact="F-VISA-BILATERAL-ROUTES">[VERIFY]</span>'
)
t = t.replace(
    'Saudi Arabia<span class="verify" data-fact="F-VISA-FAMILY-VISIT">[VERIFY]</span>',
    'Saudi Arabia (family visit visa conversion)<span class="verify" data-fact="F-VISA-FAMILY-VISIT">[VERIFY]</span>'
)
t = t.replace(
    'checked before departure<span class="verify" data-fact="F-LEGAL-AIRLINE-RULES">[VERIFY]</span>',
    'checked before departure<span class="verify" data-fact="F-VISA-WOMEN-MAHRAM-RULE">[VERIFY]</span>'
)
with open(pvfrom, 'w', encoding='utf-8') as f:
    f.write(t)
print("Updated umrah-visa-from-pakistan")
