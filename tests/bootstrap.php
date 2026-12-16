<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require_once dirname(__DIR__) . '/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__) . '/.env');

$key = openssl_pkey_new([
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
]);

if ($key === false || !openssl_pkey_export($key, $privateKey)) {
    throw new RuntimeException('Unable to generate a JWT signing key for the tests.');
}

$keyDetails = openssl_pkey_get_details($key);

if ($keyDetails === false) {
    throw new RuntimeException('Unable to export the public JWT key for the tests.');
}

$_SERVER['TEST_JWT_SECRET_KEY'] = $privateKey;
$_SERVER['TEST_JWT_PUBLIC_KEY'] = $keyDetails['key'];
