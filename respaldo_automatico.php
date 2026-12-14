<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/src/nucleo.php';
try {
    echo 'Respaldo creado: ' . RespaldoControl::generar(null, 'AUTOMATICO') . PHP_EOL;
} catch (ReglaNegocio $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
