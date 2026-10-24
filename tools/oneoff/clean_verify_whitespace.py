import glob
import re

files = sorted(glob.glob('public_html/storage/content/bodies/*/*.html'))

for f in files:
    with open(f, 'r', encoding='utf-8') as fp:
        c = fp.read()
    orig = c

    # 1. When a verify tag is surrounded by spaces: `word <span...>...</span> next`
    # When stripped, it leaves two spaces `word  next`.
    # Change ` <span...>[VERIFY]</span> ` -> `<span...>[VERIFY]</span> `
    c = re.sub(r'\s+<span class=[\'"]verify[\'"]([^>]*)>\[VERIFY\]<\/span>(\s+)', r'<span class="verify"\1>[VERIFY]</span>\2', c)

    # 2. When a verify tag has a space before closing parenthesis: `text <span...>[VERIFY]</span>)`
    # We already fixed this, but check `) <span...>[VERIFY]</span>` vs `<span...>[VERIFY]</span>)`
    c = re.sub(r'\s+<span class=[\'"]verify[\'"]([^>]*)>\[VERIFY\]<\/span>\)', r'<span class="verify"\1>[VERIFY]</span>)', c)

    # 3. Fix dangling colon ':.' in umrah-packing-checklist
    c = c.replace(':.', '.')
    c = c.replace(': .', '.')

    # 4. Check for double spaces in raw HTML outside tags
    # Replace multiple spaces between non-tag words with single space
    # (Be careful with tag attributes, so do it on text pieces)
    def clean_spaces(match):
        text = match.group(0)
        # only replace double spaces in text
        return re.sub(r' {2,}', ' ', text)

    # 5. Fix table Day Day repetition in 10-days and 7-days:
    # "<th>Day</th>...<td><strong>Day 1</strong></td>"
    # Wait, where was 'Day Day' flagged? Let's check.

    if c != orig:
        with open(f, 'w', encoding='utf-8') as fp:
            fp.write(c)
        print(f"Cleaned verify surrounding whitespace in {f}")
