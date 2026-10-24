# Inspect all verify tag spacing issues across 29 bodies
import glob
import re

files = sorted(glob.glob('public_html/storage/content/bodies/*/*.html'))

for f in files:
    with open(f, 'r', encoding='utf-8') as fp:
        c = fp.read()
    
    # Check colon followed by verify tag
    m_colon = re.findall(r':\s*<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>', c)
    # Check verify tag followed by space then punct
    m_punct = re.findall(r'<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>\s+[.,;:)]', c)
    # Check space before verify tag then punct
    m_space_before = re.findall(r'\s+<span class=[\'"]verify[\'"][^>]*>\[VERIFY\]</span>[.,;:)]', c)
    
    if m_colon or m_punct or m_space_before:
        print(f"{f}: colon={len(m_colon)}, punct={len(m_punct)}, space_before={len(m_space_before)}")
