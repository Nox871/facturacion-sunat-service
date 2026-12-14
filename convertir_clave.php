<?php
// convertir_clave.php

$dir = __DIR__ . '/cert';

// Ruta del openssl.cnf en tu XAMPP (ajustala si es distinta)
$opensslCnf = 'D:/xampp/php/extras/openssl/openssl.cnf';

$pkeyPkcs8 = file_get_contents($dir . '/private.key');
if ($pkeyPkcs8 === false) {
    die("No se encontró cert/private.key");
}

$privateKey = openssl_pkey_get_private($pkeyPkcs8);
if ($privateKey === false) {
    die("Error al leer la clave privada: " . openssl_error_string() . "\n");
}

$config = [
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
    'config' => $opensslCnf,
];

if (!openssl_pkey_export($privateKey, $rsaKey, null, $config)) {
    die("Error al convertir a RSA: " . openssl_error_string() . "\n");
}

file_put_contents($dir . '/private_rsa.key', $rsaKey);

echo "Clave convertida correctamente: cert/private_rsa.key\n";
echo "Formato: " . substr($rsaKey, 0, 50) . "...\n";
