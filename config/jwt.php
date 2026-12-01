<?php
$appKey = (string) env('APP_KEY', '');
if (str_starts_with($appKey, 'base64:')) {
$appKey = base64_decode(substr($appKey, 7), true) ?: '';
}
return [
'secret' => env('JWT_SECRET') ?: ($appKey === '' ? null :
bin2hex(hash_hkdf('sha256', $appKey, 32, 'PruebaExamen/JWT/HS256'))),
];