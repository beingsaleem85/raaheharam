import glob, zipfile, os, sys

sys.stdout.reconfigure(encoding='utf-8')

zips = sorted(glob.glob('dist/mts-deploy-*.zip'))
if not zips:
    print("No deploy zip found in dist/")
    sys.exit(1)

latest_zip = zips[-1]
print(f"Reading zip: {latest_zip}")

with zipfile.ZipFile(latest_zip, 'r') as z:
    infolist = z.infolist()

lines = [
    f"# Marvelous Travel Services — Deployment Package File Listing",
    f"",
    f"**Archive File:** `{os.path.basename(latest_zip)}`  ",
    f"**Total Files:** {len(infolist)}  ",
    f"**Archive Size:** {os.path.getsize(latest_zip):,} bytes ({os.path.getsize(latest_zip)/1024:.2f} KB)  ",
    f"**Audit Timestamp:** {os.path.basename(latest_zip).replace('mts-deploy-', '').replace('.zip', '')}  ",
    f"",
    f"---",
    f"",
    f"## Itemized Archive Contents",
    f"",
    f"| # | File Path in Archive | Compressed Size | Uncompressed Size | CRC-32 |",
    f"|---|---|---|---|---|"
]

for i, info in enumerate(sorted(infolist, key=lambda x: x.filename), 1):
    lines.append(f"| {i} | `{info.filename}` | {info.compress_size:,} B | {info.file_size:,} B | `{info.CRC:08X}` |")

listing_content = "\n".join(lines) + "\n"
with open('docs/deploy-package-listing.md', 'w', encoding='utf-8') as f:
    f.write(listing_content)

print(f"Generated docs/deploy-package-listing.md ({len(infolist)} entries)")
