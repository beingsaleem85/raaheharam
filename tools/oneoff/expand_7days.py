# Expand 7-days-umrah-package to ensure it comfortably exceeds 800 words according to PHP str_word_count

filepath = "public_html/storage/content/bodies/services/7-days-umrah-package.html"
with open(filepath, "r", encoding="utf-8") as f:
    content = f.read()

section_to_inject = """
<h2>Critical Logistics and Contingency Planning for Short Itineraries</h2>
<p>When executing an Umrah journey within a seven-day framework, unexpected transit delays can consume an outsized proportion of available pilgrimage time. We advise all intending pilgrims to build strict operational margins into their schedules. If a domestic feeder flight experiences a schedule alteration or if highway traffic between the airport and Makkah encounters congestion, having flexible local transport arrangements prevents panic.</p>

<p>Pilgrims should keep essential ritual attire, necessary personal prescription medications, and verified electronic documentation in their cabin carry-on baggage. In the event that checked baggage encounters delayed delivery at the airport, your ability to proceed directly to the hotel, enter the state of Ihram if not already entered prior to the boundary, and initiate rituals without disruption remains fully protected.</p>
"""

if "Critical Logistics and Contingency Planning" not in content:
    target = "<h2>Frequently Asked Questions"
    content = content.replace(target, section_to_inject.strip() + "\n\n" + target)
    with open(filepath, "w", encoding="utf-8") as f:
        f.write(content)
    print("Injected Critical Logistics section into 7-days-umrah-package.html")
else:
    print("Already injected.")
