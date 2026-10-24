import glob, re, os

files = sorted(glob.glob('public_html/storage/content/bodies/*/*.html'))

extracted = []

for f in files:
    rel = os.path.relpath(f, 'public_html/storage/content/bodies').replace('\\', '/')
    with open(f, 'r', encoding='utf-8') as fp:
        content = fp.read()

    # Find each tag
    matches = list(re.finditer(r'<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>', content))
    for idx, m in enumerate(matches):
        tag_start = m.start()
        tag_end = m.end()

        # Find enclosing block
        before = content[:tag_start]
        after = content[tag_end:]

        open_matches = list(re.finditer(r'<(p|li|td|th|h[1-6]|dd|dt)[^>]*>', before))
        if not open_matches:
            block_html = content[max(0, tag_start-100):min(len(content), tag_end+100)]
            tag_name = 'p'
            block_start = max(0, tag_start-100)
        else:
            last_open = open_matches[-1]
            tag_name = last_open.group(1).lower()
            block_start = last_open.start()
            close_match = re.search(r'</' + tag_name + '>', after)
            if close_match:
                block_end = tag_end + close_match.end()
                block_html = content[block_start:block_end]
            else:
                block_html = content[block_start:tag_end + 100]

        # If tag_name is td or th, check if there is a row label
        if tag_name in ['td', 'th']:
            # Find the enclosing <tr>
            tr_open = list(re.finditer(r'<tr[^>]*>', content[:tag_start]))
            row_prefix = ""
            if tr_open:
                tr_start = tr_open[-1].start()
                tr_content = content[tr_start:tag_start]
                first_cell = re.search(r'<(?:td|th)[^>]*>(?:\s*<strong>)?([^<]+)(?:</strong>)?</(?:td|th)>', tr_content)
                if first_cell:
                    row_prefix = first_cell.group(1).strip() + ": "

            clean = re.sub(r'<[^>]+>', ' ', block_html)
            clean = re.sub(r'\[VERIFY\]', '', clean)
            clean = re.sub(r'\s+', ' ', clean).strip()
            if row_prefix and not clean.lower().startswith(row_prefix.lower()[:8]):
                sentence = row_prefix + clean
            else:
                sentence = clean
        else:
            offset_in_block = tag_start - block_start
            tag_len = len(m.group(0))
            marked_block = block_html[:offset_in_block] + ' |||VERIFY||| ' + block_html[offset_in_block + tag_len:]
            
            clean_block = re.sub(r'<[^>]+>', ' ', marked_block)
            clean_block = re.sub(r'\s+', ' ', clean_block).strip()
            
            raw_sentences = re.split(r'(?<=[.?!])\s+', clean_block)
            target_sentence = ""
            for s in raw_sentences:
                if '|||VERIFY|||' in s:
                    target_sentence = s.replace('|||VERIFY|||', '').strip()
                    break
            if not target_sentence:
                target_sentence = clean_block.replace('|||VERIFY|||', '').strip()
            
            sentence = re.sub(r'\s+', ' ', target_sentence).strip()

        extracted.append({
            'file': rel,
            'tag_start': tag_start,
            'tag_end': tag_end,
            'tag_full': m.group(0),
            'sentence': sentence
        })

print(f"Total verify tags: {len(extracted)}")

with open('extracted_sentences.txt', 'w', encoding='utf-8') as out:
    for i, x in enumerate(extracted, 1):
        out.write(f"[{i:03d}] {x['file']}\n{x['sentence']}\n\n")

print("Updated extracted_sentences.txt with enriched row headers.")
