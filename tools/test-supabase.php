<?php
require_once __DIR__ . '/tool-bootstrap.php';
require_once __DIR__ . '/../public_html/includes/bootstrap.php';

echo "Testing SupabaseClient and Fallback Engine...\n";

// Test 1: Insert Contact via fallback
$contact = [
    'full_name' => 'Tariq Mehmood',
    'email' => 'tariq@example.com',
    'phone' => '03331234567',
    'subject' => 'VIP 5-Star Inquiry',
    'message' => 'Need pricing for 10-days package close to Haram.',
    'status' => 'unread'
];

$res = SupabaseClient::insertContact($contact);
echo "Insert Result:\n";
var_dump($res);

// Test 2: Select Contacts
$selectRes = SupabaseClient::select('contact_messages', ['limit' => 5]);
echo "\nSelect Result:\n";
var_dump($selectRes);

$dataFile = __DIR__ . '/../public_html/storage/data/contact_messages.json';
$exists = file_exists($dataFile);
echo "\nLocal data file exists: " . ($exists ? 'YES' : 'NO') . "\n";

exit($exists && !empty($selectRes['data']) ? 0 : 1);
