import os, sys

target_file = 'tools/make-deploy-package.php'
with open(target_file, 'r', encoding='utf-8') as f:
    c = f.read()

# Replace file mapping in loop
target_loop = """    $addFileToZip($abs, $rel);
}

// 4. Inject Fresh Empty Data Files"""

replacement_loop = """    // Option A Layout Transformation: map public_html/storage/... to storage/...
    if (str_starts_with($rel, 'public_html/storage/')) {
        $zipEntry = substr($rel, strlen('public_html/')); // becomes storage/...
    } else {
        $zipEntry = $rel; // remains public_html/...
    }

    $addFileToZip($abs, $zipEntry);
}

// 4. Inject Fresh Empty Data Files"""

assert target_loop in c, "target_loop not found"
c = c.replace(target_loop, replacement_loop, 1)

# Replace data file injections to storage/data/...
target_data = """$addFromStringToZip('public_html/storage/data/admin_users.json', $adminJsonToEmbed);
$addFromStringToZip('public_html/storage/data/lucky_draw_entries.json', $emptyJson);
$addFromStringToZip('public_html/storage/data/contact_messages.json', $emptyJson);
$addFromStringToZip('public_html/storage/data/counters.json', $emptyCounters);

// Ensure empty directories have .gitkeep stubs
$addFromStringToZip('public_html/storage/mail-outbox/.gitkeep', '');
$addFromStringToZip('public_html/storage/tmp/.gitkeep', '');
$addFromStringToZip('public_html/storage/versions/.gitkeep', '');
$addFromStringToZip('public_html/storage/logs/.gitkeep', '');"""

replacement_data = """$addFromStringToZip('storage/data/admin_users.json', $adminJsonToEmbed);
$addFromStringToZip('storage/data/lucky_draw_entries.json', $emptyJson);
$addFromStringToZip('storage/data/contact_messages.json', $emptyJson);
$addFromStringToZip('storage/data/counters.json', $emptyCounters);

// Ensure empty directories have .gitkeep stubs
$addFromStringToZip('storage/mail-outbox/.gitkeep', '');
$addFromStringToZip('storage/tmp/.gitkeep', '');
$addFromStringToZip('storage/versions/.gitkeep', '');
$addFromStringToZip('storage/logs/.gitkeep', '');"""

assert target_data in c, "target_data not found"
c = c.replace(target_data, replacement_data, 1)

# Replace audit assertions
target_audit = """    // Verify admin_users.json content
    if ($entryName === 'public_html/storage/data/admin_users.json') {"""

replacement_audit = """    // Option A layout audit: Ensure no storage/ exists inside public_html/
    if (str_starts_with($entryName, 'public_html/storage')) {
        $securityViolations[] = "LAYOUT ERROR: Found '{$entryName}' inside public_html! Option A requires storage/ outside public_html.";
    }

    // Ensure no JSON file exists inside public_html/
    if (str_starts_with($entryName, 'public_html/') && str_ends_with($entryName, '.json')) {
        $securityViolations[] = "DATA LEAK: Found JSON file inside public_html: '{$entryName}'";
    }

    // Verify admin_users.json content in storage/data/admin_users.json
    if ($entryName === 'storage/data/admin_users.json') {"""

assert target_audit in c, "target_audit not found"
c = c.replace(target_audit, replacement_audit, 1)

# Replace hash check
target_hash = """        if ($entryName !== 'public_html/storage/data/admin_users.json') {"""
replacement_hash = """        if ($entryName !== 'storage/data/admin_users.json') {"""

assert target_hash in c, "target_hash not found"
c = c.replace(target_hash, replacement_hash, 1)

with open(target_file + '.tmp', 'w', encoding='utf-8', newline='') as f:
    f.write(c)

assert os.path.getsize(target_file + '.tmp') > 0
os.replace(target_file + '.tmp', target_file)
print("Successfully updated make-deploy-package.php for Option A layout")
