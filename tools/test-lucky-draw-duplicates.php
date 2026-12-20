<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../public_html/includes/bootstrap.php';
$existing = [
  ['entry_code'=>'UPLD-2026-000001','full_name'=>'Ali Khan','phone'=>'03001234567','email'=>'Ali@Example.com','cnic_or_passport'=>'35202-1234567-1'],
  ['entry_code'=>'UPLD-2026-000002','phone'=>'+92 300 7654321','email'=>'b@x.com','cnic_or_passport'=>'AB123456'],
];
$t = 0; $f = 0;
function check($name, $got, $want) { global $t,$f; $t++; if ($got === $want) echo "PASS $name\n"; else { $f++; echo "FAIL $name: got ".json_encode($got)."\n"; } }
check('same cnic different dashes', LuckyDrawDuplicates::find(['cnic_or_passport'=>'3520212345671','phone'=>'','email'=>''], $existing), ['UPLD-2026-000001']);
check('phone+email case-insensitive', LuckyDrawDuplicates::find(['cnic_or_passport'=>'','phone'=>'0300 1234567','email'=>'ali@example.com'], $existing), ['UPLD-2026-000001']);
check('phone alone is not duplicate', LuckyDrawDuplicates::find(['cnic_or_passport'=>'','phone'=>'03001234567','email'=>'new@x.com'], $existing), []);
check('intl phone matches local form', LuckyDrawDuplicates::find(['cnic_or_passport'=>'','phone'=>'03007654321','email'=>'b@x.com'], $existing), ['UPLD-2026-000002']);
check('no match', LuckyDrawDuplicates::find(['cnic_or_passport'=>'11111-1111111-1','phone'=>'03009999999','email'=>'z@z.com'], $existing), []);
check('empty candidate never matches', LuckyDrawDuplicates::find(['cnic_or_passport'=>'','phone'=>'','email'=>''], [['entry_code'=>'X','cnic_or_passport'=>'','phone'=>'','email'=>'']]), []);
check('policy default warn', LuckyDrawDuplicates::policy(), 'warn');
check('turnstile off by default', Turnstile::enabled(), false);
check('turnstile verify fails closed when off', Turnstile::verify('tok', '127.0.0.1'), false);
echo "\n$t tests, $f failed\n";
exit($f ? 1 : 0);
