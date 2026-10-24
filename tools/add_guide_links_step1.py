import os

# 1. Update air-ticketing.html
f_air = 'public_html/storage/content/bodies/services/air-ticketing.html'
with open(f_air, 'r', encoding='utf-8') as f:
    c_air = f.read()

air_links = """<h3>Related Travel and Regulatory Guides</h3>
<p>Before purchasing flight itineraries, pilgrims should review our comprehensive guides on <a href="/guides/umrah-visa-documents-required">Umrah visa documents required</a> and understand how flight schedules align with <a href="/guides/umrah-visa-fee-pakistan">Umrah visa fees from Pakistan</a>. To safeguard against fraudulent ticketing schemes, consult our detailed advisory on <a href="/guides/avoid-fake-umrah-agents-pakistan">avoiding fake Umrah agents in Pakistan</a>.</p>"""

if '/guides/' not in c_air:
    target = '<h2>Frequently Asked Questions'
    c_air = c_air.replace(target, air_links + '\n\n' + target)
    with open(f_air, 'w', encoding='utf-8') as f:
        f.write(c_air)
    print('Added guide links to air-ticketing.html')
else:
    print('air-ticketing already has guide links')

# 2. Update tour-packages.html
f_tour = 'public_html/storage/content/bodies/services/tour-packages.html'
with open(f_tour, 'r', encoding='utf-8') as f:
    c_tour = f.read()

tour_links = """<h3>Complementary Travel Planning Guides</h3>
<p>If you are coordinating seasonal leisure travel alongside pilgrimage, read our in-depth analysis of the <a href="/guides/best-time-to-perform-umrah">best time to perform Umrah</a> to assess climate conditions, and consult our essential <a href="/guides/umrah-packing-checklist">Umrah packing checklist</a> to prepare luggage for varied elevations and desert climates.</p>"""

if '/guides/' not in c_tour:
    target = '<h2>Frequently Asked Questions'
    c_tour = c_tour.replace(target, tour_links + '\n\n' + target)
    with open(f_tour, 'w', encoding='utf-8') as f:
        f.write(c_tour)
    print('Added guide links to tour-packages.html')
else:
    print('tour-packages already has guide links')
