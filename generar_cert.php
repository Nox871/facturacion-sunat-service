<?php
// generar_cert.php

$dir = __DIR__ . '/cert';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

// Ruta típica de openssl.cnf en XAMPP
$opensslCnf = 'D:/xampp/php/extras/openssl/openssl.cnf';

$config = [
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
    'config' => $opensslCnf,
];

// 1. Generar clave privada RSA tradicional
$privateKey = openssl_pkey_new($config);
if ($privateKey === false) {
    die("Error al generar clave privada: " . openssl_error_string() . "\n");
}

// 2. Exportar clave privada (sin contraseña)
if (!openssl_pkey_export($privateKey, $pkeyOut, null, $config)) {
    die("Error al exportar clave privada: " . openssl_error_string() . "\n");
}

// 3. Crear CSR y firmar certificado autofirmado
$dn = [
    "countryName" => "PE",
    "stateOrProvinceName" => "Lima",
    "localityName" => "Lima",
    "organizationName" => "Test",
    "commonName" => "Test",
];

$csr = openssl_csr_new($dn, $privateKey, $config);
if ($csr === false) {
    die("Error al crear CSR: " . openssl_error_string() . "\n");
}

$cert = openssl_csr_sign($csr, null, $privateKey, 365, $config);
if ($cert === false) {
    die("Error al firmar certificado: " . openssl_error_string() . "\n");
}

// 4. Exportar certificado
if (!openssl_x509_export($cert, $certOut)) {
    die("Error al exportar certificado: " . openssl_error_string() . "\n");
}

// 5. Guardar archivos separados
file_put_contents($dir . '/private.key', $pkeyOut);
file_put_contents($dir . '/certificate.crt', $certOut);

echo "Archivos generados:\n";
echo " - cert/private.key (clave privada)\n";
echo " - cert/certificate.crt (certificado público)\n";
