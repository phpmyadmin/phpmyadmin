<?php

$secret = getenv('PMA_BLOWFISH_SECRET');
if (! is_string($secret) || ! preg_match('/\A[0-9a-fA-F]{64}\z/', $secret)) {
    throw new RuntimeException('PMA_BLOWFISH_SECRET must be a 64-character hexadecimal string.');
}

$cfg['blowfish_secret'] = sodium_hex2bin($secret);
$i = 1;
$cfg['Servers'][$i]['host'] = 'db';
$cfg['Servers'][$i]['auth_type'] = 'cookie';
