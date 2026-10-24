import glob, re, os

files = sorted(glob.glob('public_html/storage/content/bodies/*/*.html'))

all_verify_items = []

for f in files:
    rel = os.path.relpath(f, 'public_html/storage/content/bodies').replace('\\', '/')
    with open(f, 'r', encoding='utf-8') as fp:
        content = fp.read()

    # Find each verify tag and determine its containing sentence or table cell / list item
    # Let's find tags with regex
    for m in re.finditer(r'<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>', content):
        tag_start = m.start()
        tag_end = m.end()

        # Find enclosing block: look backward for opening tag and forward for closing tag
        # Block tags: p, li, td, th, h1-h6
        before = content[:tag_start]
        after = content[tag_end:]

        # Find preceding block tag
        open_match = list(re.finditer(r'<(p|li|td|th|h[1-6]|dd|dt)[^>]*>', before))
        if open_match:
            last_open = open_match[-1]
            block_start = last_open.start()
            tag_name = last_open.group(1)
            # Find matching close tag after tag_end
            close_match = re.search(r'</' + tag_name + '>', after)
            if close_match:
                block_end = tag_end + close_match.end()
                block_html = content[block_start:block_end]
            else:
                block_html = content[block_start:tag_end + 100]
        else:
            block_html = content[max(0, tag_start-100):min(len(content), tag_end+100)]

        # From block_html, if it's a paragraph, we can isolate the specific sentence containing the tag.
        # But for list items or table cells, often the entire item/cell is the sentence.
        # Let's clean tags and split by sentence ending: . | ? | ! followed by space or capital letter
        # First, strip internal tags except we mark where the tag is
        marked_html = content[tag_start:tag_end] # the tag itself
        
        # Let's find sentence bounds within the block:
        # A sentence starts after a previous sentence end [.?!] or start of block, and ends at [.?!] or end of block.
        # Let's do exact sentence isolation:
        rel_pos = tag_start - block_start
        # Look backwards from rel_pos for sentence start (. | ! | ? followed by whitespace) or start of text
        pre_text = block_html[:rel_pos]
        # remove HTML tags from pre_text to inspect
        post_text = block_html[rel_pos + len(m.group(0)):]
        
        # Sentence start in block_html:
        s_starts = [0]
        for sm in re.finditer(r'(?:[\.\?!]\s+|<(?:br|p|li|td|th)[^>]*>)', pre_text):
            s_starts.append(sm.end())
        sentence_start_idx = s_starts[-1]

        # Sentence end in block_html:
        s_ends = [len(block_html)]
        em = re.search(r'(?:[\.\?!](?:\s+|<)|</(?:p|li|td|th)>)', post_text)
        if em:
            sentence_end_idx = rel_pos + len(m.group(0)) + em.end()
        else:
            sentence_end_idx = len(block_html)

        sentence_html = block_html[sentence_start_idx:sentence_end_idx]
        # Clean HTML to get pure text sentence
        clean_sentence = re.sub(r'<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>', '', sentence_html)
        clean_sentence = re.sub(r'<[^>]+>', ' ', clean_sentence)
        clean_sentence = re.sub(r'\s+', ' ', clean_sentence).strip()
        # Clean leading/trailing punctuation debris
        clean_sentence = clean_sentence.lstrip('.,;: ')

        all_verify_items.append({
            'file': rel,
            'tag': m.group(0),
            'sentence': clean_sentence,
            'pos': tag_start
        })

print(f"Total verify tags found: {len(all_verify_items)}")
distinct_sentences = set(x['sentence'] for x in all_verify_items)
print(f"Total distinct sentences: {len(distinct_sentences)}")

# Let's write out all distinct sentences so we can design the exact non-overlapping fact categories!
with open('distinct_sentences.txt', 'w', encoding='utf-8') as out:
    for idx, s in enumerate(sorted(distinct_sentences), 1):
        # find which files it appears in
        files_for_s = sorted(list(set(x['file'] for x in all_verify_items if x['sentence'] == s)))
        out.write(f"[{idx:03d}] ({len(files_for_s)} files: {', '.join(files_for_s)})\n{s}\n\n")

print("Wrote distinct_sentences.txt")
