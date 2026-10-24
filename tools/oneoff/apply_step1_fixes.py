import glob
import re
import os

files = sorted(glob.glob('public_html/storage/content/bodies/*/*.html'))

changes_by_page = {}

for f in files:
    rel = os.path.relpath(f, 'public_html/storage/content/bodies').replace('\\', '/')
    with open(f, 'r', encoding='utf-8') as fp:
        content = fp.read()
    
    orig_content = content
    page_changes = []

    # 1. Fix known garbles
    # a. "the high speeds (up to 300 km/h) [VERIFY] Haramain High-Speed Railway"
    # -> "aboard the Haramain High-Speed Railway (trains reach high speeds, commonly quoted as up to 300 km/h [VERIFY])"
    if 'the high speeds' in content:
        pattern = r'tickets aboard the high speeds \(up to 300 km/h\)\s*<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>\s*Haramain High-Speed Railway'
        repl = 'tickets aboard the Haramain High-Speed Railway (trains reach high speeds, commonly quoted as up to 300 km/h <span class="verify" data-fact="F-18">[VERIFY]</span>)'
        if re.search(pattern, content):
            content = re.sub(pattern, repl, content)
            page_changes.append(('tickets aboard the high speeds...', repl))

    # b. "Halq refers to completely shaving the head" -> "Halq refers to shaving the entire head"
    if 'to completely shaving' in content:
        content = content.replace('Halq refers to completely shaving the head', 'Halq refers to shaving the entire head')
        page_changes.append(('Halq refers to completely shaving the head', 'Halq refers to shaving the entire head'))

    # 2. Fix duplicate caveats in one phrase:
    # "Nail Clippers (check-in baggage only) [VERIFY] and Small Hair Scissors (check-in baggage only) [VERIFY]"
    # -> "Nail Clippers and Small Hair Scissors (check-in baggage only <span class=\"verify\" data-fact=\"F-13\">[VERIFY]</span>)"
    if 'Nail Clippers (check-in baggage only)' in content:
        pattern = r'Nail Clippers \(check-in baggage only\)\s*<span[^>]*>\[VERIFY\]</span>\s*and Small Hair Scissors \(check-in baggage only\)\s*<span[^>]*>\[VERIFY\]</span>'
        repl = 'Nail Clippers and Small Hair Scissors (check-in baggage only <span class="verify" data-fact="F-13">[VERIFY]</span>)'
        content = re.sub(pattern, repl, content)
        page_changes.append(('Nail Clippers (check-in baggage only)...', repl))

    # 3. Fix per-number tagging in temperature ranges:
    # e.g., 22°C [VERIFY] – 28°C [VERIFY] -> 22°C – 28°C [VERIFY]
    # e.g., 25°C to 28°C [VERIFY]... 12°C [VERIFY] or 15°C [VERIFY] -> 12°C to 15°C [VERIFY]
    temp_pattern1 = r'(\d+°C)\s*<span[^>]*>\[VERIFY\]</span>\s*([–\-])\s*(\d+°C)\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>'
    def fix_temp1(m):
        return f'{m.group(1)} {m.group(2)} {m.group(3)} <span class="verify" data-fact="{m.group(4)}">[VERIFY]</span>'
    if re.search(temp_pattern1, content):
        content = re.sub(temp_pattern1, fix_temp1, content)
        page_changes.append(('Multi-tagged temperature range', 'Single-tagged temperature range'))

    temp_pattern2 = r'(\d+°C)\s*<span[^>]*>\[VERIFY\]</span>\s*or\s*(\d+°C)\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>'
    def fix_temp2(m):
        return f'{m.group(1)} or {m.group(2)} <span class="verify" data-fact="{m.group(3)}">[VERIFY]</span>'
    if re.search(temp_pattern2, content):
        content = re.sub(temp_pattern2, fix_temp2, content)
        page_changes.append(('Multi-tagged temperature range or', 'Single-tagged temperature range or'))

    # 4. Fix dangling colons before verify tags and punctuation:
    # a. "Timings shift based on prayer schedules and season: <span...>[VERIFY]</span>."
    # -> "Timings shift based on prayer schedules and seasonal crowds <span...>[VERIFY]</span>."
    if 'Timings shift based on prayer schedules and season:' in content:
        content = content.replace(
            'Timings shift based on prayer schedules and season: <span class="verify" data-fact="F-03">[VERIFY]</span>.',
            'Timings shift based on prayer schedules and seasonal crowds <span class="verify" data-fact="F-09">[VERIFY]</span>.'
        )
        page_changes.append(('Timings shift based on prayer schedules and season:...', 'Timings shift based on prayer schedules and seasonal crowds [VERIFY].'))

    # b. "(verify latest DGIP parameters: <span...>[VERIFY]</span>):"
    # -> "(subject to latest DGIP parameters <span...>[VERIFY]</span>):"
    if 'verify latest DGIP parameters:' in content:
        content = content.replace(
            'technical criteria (verify latest DGIP parameters: <span class="verify" data-fact="F-20">[VERIFY]</span>):',
            'technical criteria (subject to latest DGIP parameters <span class="verify" data-fact="F-20">[VERIFY]</span>):'
        )
        page_changes.append(('(verify latest DGIP parameters: [VERIFY]):', '(subject to latest DGIP parameters [VERIFY]):'))

    # c. "Variable schedule (SAR ___: <span...>[VERIFY]</span>)"
    # -> "Variable schedule (quoted in SAR <span...>[VERIFY]</span>)"
    if 'Variable schedule (SAR ___:' in content:
        content = re.sub(
            r'Variable schedule \(SAR ___:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\)',
            r'Variable schedule (quoted in SAR <span class="verify" data-fact="\1">[VERIFY]</span>)',
            content
        )
        page_changes.append(('Variable schedule (SAR ___: [VERIFY])', 'Variable schedule (quoted in SAR [VERIFY])'))

    # d. "check individual airline ticket rules: <span...>[VERIFY]</span>)"
    # -> "subject to individual airline ticket rules <span...>[VERIFY]</span>)"
    if 'check individual airline ticket rules:' in content:
        content = re.sub(
            r'\(check individual airline ticket rules:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\)',
            r'(subject to individual airline ticket rules <span class="verify" data-fact="\1">[VERIFY]</span>)',
            content
        )
        page_changes.append(('(check individual airline ticket rules: [VERIFY])', '(subject to individual airline ticket rules [VERIFY])'))

    # e. "depends entirely on your airline's specific policy: <span...>[VERIFY]</span>."
    # -> "depends entirely on your airline's specific policy <span...>[VERIFY]</span>."
    if "depends entirely on your airline's specific policy:" in content:
        content = content.replace(
            "depends entirely on your airline's specific policy: <span class=\"verify\" data-fact=\"F-10\">[VERIFY]</span>.",
            "depends entirely on your airline's specific policy <span class=\"verify\" data-fact=\"F-10\">[VERIFY]</span>."
        )
        page_changes.append(("depends entirely on your airline's specific policy: [VERIFY].", "depends entirely on your airline's specific policy [VERIFY]."))

    # f. "airline boarding requirements or tour group rules: <span...>[VERIFY]</span>."
    # -> "airline boarding requirements or tour group rules <span...>[VERIFY]</span>."
    if "airline boarding requirements or tour group rules:" in content:
        content = re.sub(
            r'airline boarding requirements or tour group rules:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\.',
            r'airline boarding requirements or tour group rules <span class="verify" data-fact="\1">[VERIFY]</span>.',
            content
        )
        page_changes.append(('airline boarding requirements or tour group rules: [VERIFY].', 'airline boarding requirements or tour group rules [VERIFY].'))

    # g. "available inside the mosque when capacity permits: <span...>[VERIFY]</span>."
    # -> "available inside the mosque when capacity permits <span...>[VERIFY]</span>."
    if "available inside the mosque when capacity permits:" in content:
        content = re.sub(
            r'available inside the mosque when capacity permits:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\.',
            r'available inside the mosque when capacity permits <span class="verify" data-fact="\1">[VERIFY]</span>.',
            content
        )
        page_changes.append(('available inside the mosque when capacity permits: [VERIFY].', 'available inside the mosque when capacity permits [VERIFY].'))

    # h. "free baggage or counts it toward checked weight: <span...>[VERIFY]</span>."
    # -> "free baggage or counts it toward checked weight <span...>[VERIFY]</span>."
    if "free baggage or counts it toward checked weight:" in content:
        content = re.sub(
            r'free baggage or counts it toward checked weight:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\.',
            r'free baggage or counts it toward checked weight <span class="verify" data-fact="\1">[VERIFY]</span>.',
            content
        )
        page_changes.append(('free baggage or counts it toward checked weight: [VERIFY].', 'free baggage or counts it toward checked weight [VERIFY].'))

    # i. "separate prayer slots for men and women: <span...>[VERIFY]</span>)"
    # -> "separate prayer slots for men and women <span...>[VERIFY]</span>)"
    if "separate prayer slots for men and women:" in content:
        content = re.sub(
            r'separate prayer slots for men and women:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\)',
            r'separate prayer slots for men and women <span class="verify" data-fact="\1">[VERIFY]</span>)',
            content
        )
        page_changes.append(('separate prayer slots for men and women: [VERIFY])', 'separate prayer slots for men and women [VERIFY])'))

    # j. "carrier: <span...>[VERIFY]</span>) will incur"
    # -> "carrier <span...>[VERIFY]</span>) will incur"
    if "carrier: <span" in content:
        content = re.sub(
            r'carrier:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\)',
            r'carrier <span class="verify" data-fact="\1">[VERIFY]</span>)',
            content
        )
        page_changes.append(('carrier: [VERIFY])', 'carrier [VERIFY])'))

    # k. "confirm current tariff: <span...>[VERIFY]</span>)"
    # -> "subject to official tariff confirmation <span...>[VERIFY]</span>)"
    if "confirm current tariff:" in content:
        content = re.sub(
            r'confirm current tariff:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\)',
            r'subject to official tariff confirmation <span class="verify" data-fact="\1">[VERIFY]</span>)',
            content
        )
        page_changes.append(('confirm current tariff: [VERIFY])', 'subject to official tariff confirmation [VERIFY])'))

    # l. "confirm current tariff schedule: <span...>[VERIFY]</span>)"
    if "confirm current tariff schedule:" in content:
        content = re.sub(
            r'confirm current tariff schedule:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\)',
            r'subject to official tariff confirmation <span class="verify" data-fact="\1">[VERIFY]</span>)',
            content
        )
        page_changes.append(('confirm current tariff schedule: [VERIFY])', 'subject to official tariff confirmation [VERIFY])'))

    # m. "Check official Ministry notifications: <span...>[VERIFY]</span>."
    # -> "subject to official Ministry notifications <span...>[VERIFY]</span>."
    if "Check official Ministry notifications:" in content:
        content = re.sub(
            r'Check official Ministry notifications:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\.',
            r'subject to official Ministry notifications <span class="verify" data-fact="\1">[VERIFY]</span>.',
            content
        )
        page_changes.append(('Check official Ministry notifications: [VERIFY].', 'subject to official Ministry notifications [VERIFY].'))

    # n. "amounts variable: <span...>[VERIFY]</span> / quoted"
    # -> "amounts variable <span...>[VERIFY]</span> / quoted"
    if "amounts variable:" in content:
        content = re.sub(
            r'amounts variable:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>',
            r'amounts variable <span class="verify" data-fact="\1">[VERIFY]</span>',
            content
        )
        page_changes.append(('amounts variable: [VERIFY]', 'amounts variable [VERIFY]'))

    # o. "around 10% of adult base fare: <span...>[VERIFY]</span>)"
    # -> "around 10% of adult base fare <span...>[VERIFY]</span>)"
    if "around 10% of adult base fare:" in content:
        content = re.sub(
            r'around 10% of adult base fare:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\)',
            r'around 10% of adult base fare <span class="verify" data-fact="\1">[VERIFY]</span>)',
            content
        )
        page_changes.append(('around 10% of adult base fare: [VERIFY])', 'around 10% of adult base fare [VERIFY])'))

    # p. "approx. SAR 600 to SAR 1,200: <span...>[VERIFY]</span>)"
    # -> "approx. SAR 600 to SAR 1,200 <span...>[VERIFY]</span>)"
    if "approx. SAR 600 to SAR 1,200:" in content:
        content = re.sub(
            r'approx\. SAR 600 to SAR 1,200:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\)',
            r'approx. SAR 600 to SAR 1,200 <span class="verify" data-fact="\1">[VERIFY]</span>)',
            content
        )
        page_changes.append(('approx. SAR 600 to SAR 1,200: [VERIFY])', 'approx. SAR 600 to SAR 1,200 [VERIFY])'))

    # q. "specific airline boarding requirements before departure: <span...>[VERIFY]</span>."
    # -> "specific airline boarding requirements before departure <span...>[VERIFY]</span>."
    if "specific airline boarding requirements before departure:" in content:
        content = re.sub(
            r'specific airline boarding requirements before departure:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\.',
            r'specific airline boarding requirements before departure <span class="verify" data-fact="\1">[VERIFY]</span>.',
            content
        )
        page_changes.append(('specific airline boarding requirements before departure: [VERIFY].', 'specific airline boarding requirements before departure [VERIFY].'))

    # r. "Nusuk portal: <span...>[VERIFY]</span>."
    if "Nusuk portal: <span" in content:
        content = re.sub(
            r'Nusuk portal:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\.',
            r'Nusuk portal <span class="verify" data-fact="\1">[VERIFY]</span>.',
            content
        )
        page_changes.append(('Nusuk portal: [VERIFY].', 'Nusuk portal [VERIFY].'))

    # s. "varies by age bracket: <span...>[VERIFY]</span>."
    if "varies by age bracket: <span" in content:
        content = re.sub(
            r'varies by age bracket:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\.',
            r'varies by age bracket <span class="verify" data-fact="\1">[VERIFY]</span>.',
            content
        )
        page_changes.append(('varies by age bracket: [VERIFY].', 'varies by age bracket [VERIFY].'))

    # t. "official Nusuk portal: <span...>[VERIFY]</span>)"
    if "official Nusuk portal: <span" in content:
        content = re.sub(
            r'official Nusuk portal:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\)',
            r'official Nusuk portal <span class="verify" data-fact="\1">[VERIFY]</span>)',
            content
        )
        page_changes.append(('official Nusuk portal: [VERIFY])', 'official Nusuk portal [VERIFY])'))

    # u. "Nusuk package bookings: <span...>[VERIFY]</span>."
    if "Nusuk package bookings: <span" in content:
        content = re.sub(
            r'Nusuk package bookings:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\.',
            r'Nusuk package bookings <span class="verify" data-fact="\1">[VERIFY]</span>.',
            content
        )
        page_changes.append(('Nusuk package bookings: [VERIFY].', 'Nusuk package bookings [VERIFY].'))

    # v. "group policies should be checked before departure: <span...>[VERIFY]</span>."
    if "group policies should be checked before departure:" in content:
        content = re.sub(
            r'group policies should be checked before departure:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\.',
            r'group policies should be checked before departure <span class="verify" data-fact="\1">[VERIFY]</span>.',
            content
        )
        page_changes.append(('group policies should be checked before departure: [VERIFY].', 'group policies should be checked before departure [VERIFY].'))

    # w. "present inside Masjid an-Nabawi: <span...>[VERIFY]</span>."
    if "present inside Masjid an-Nabawi:" in content:
        content = re.sub(
            r'present inside Masjid an-Nabawi:\s*<span class=[\'"]verify[\'"][^>]*data-fact=[\'"]([^\'"]+)[\'"][^>]*>\[VERIFY\]</span>\.',
            r'present inside Masjid an-Nabawi <span class="verify" data-fact="\1">[VERIFY]</span>.',
            content
        )
        page_changes.append(('present inside Masjid an-Nabawi: [VERIFY].', 'present inside Masjid an-Nabawi [VERIFY].'))

    # 5. Fix stray space before punctuation caused by verify tags placed after spaces
    # Replace `<span class="verify"...>[VERIFY]</span>.` or ` <span...>[VERIFY]</span>.`
    # If there is a space before the tag and a punctuation right after the tag:
    # "word <span...>[VERIFY]</span>." -> when stripped, "word ." -> fix by moving tag inside or removing space: "word<span...>[VERIFY]</span>." or "word <span...>[VERIFY]</span>"
    # Even simpler: in HTML, "word <span class=\"verify\" data-fact=\"...\">[VERIFY]</span>."
    # If stripped, it becomes "word .". We should change it to "word.<span class=\"verify\" data-fact=\"...\">[VERIFY]</span>" or "word <span...>[VERIFY]</span>." -> wait, if stripped:
    # "word <span...>[VERIFY]</span>." -> stripped becomes "word ."
    # If we format it as: "word.<span class=\"verify\" data-fact=\"...\">[VERIFY]</span>" or "word <span class=\"verify\" data-fact=\"...\">[VERIFY]</span> ."
    # Actually, if stripped is '', then "word<span class=\"verify\" data-fact=\"...\">[VERIFY]</span>." when stripped becomes "word."! That has NO stray space!
    content = re.sub(
        r'\s+<span class=[\'"]verify[\'"]([^>]*)>\[VERIFY\]<\/span>([.,;:)]|\.(?!\.))',
        r'<span class="verify"\1>[VERIFY]</span>\2',
        content
    )

    # Also handle ` <span class="verify"...>[VERIFY]</span>` before punctuation inside parenthetical:
    content = re.sub(
        r'\s+<span class=[\'"]verify[\'"]([^>]*)>\[VERIFY\]<\/span>\s*([.,;:)]|\.(?!\.))',
        r'<span class="verify"\1>[VERIFY]</span>\2',
        content
    )

    # 6. Fix any paragraphs ending with colon where following tag is not list/table/quote
    # e.g., `<p>...protocol before transferring any funds or handing over your original passport:</p>\n<h3>`
    # -> replace colon with period if followed by <h3>/<h4>
    content = re.sub(
        r'(<p[^>]*>(?:(?!<\/p>).)*):\s*<\/p>(\s*<h[1-6])',
        r'\1.</p>\2',
        content
    )

    if content != orig_content:
        with open(f, 'w', encoding='utf-8') as fp:
            fp.write(content)
        changes_by_page[rel] = page_changes
        print(f"Updated {rel} ({len(page_changes)} targeted sentence changes)")

print(f"\nDone. Updated {len(changes_by_page)} files.")
