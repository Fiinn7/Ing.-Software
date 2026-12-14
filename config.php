<?php
return [
    'db_host'      => getenv('KINETIC_DB_HOST') ?: '127.0.0.1',
    'db_puerto'    => getenv('KINETIC_DB_PUERTO') ?: '3306',
    'db_nombre'    => getenv('KINETIC_DB_NOMBRE') ?: 'kinetic',
    'db_usuario'   => getenv('KINETIC_DB_USUARIO') ?: 'root',
    'db_clave'     => getenv('KINETIC_DB_CLAVE') ?: '',
    'zona_horaria' => 'America/Managua',
    'carpeta_respaldos' => getenv('KINETIC_RESPALDOS') ?: __DIR__ . '/respaldos',
];
