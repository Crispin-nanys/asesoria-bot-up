<?php
// Plantilla de configuración sin credenciales reales.
// Copia este archivo como config/config.php y completa tus datos locales.

return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'name' => 'asesoria_bot_up',
        'user' => 'usuario_bd_ejemplo',
        'pass' => 'password_bd_ejemplo',
        'charset' => 'utf8mb4',
    ],
    'telegram' => [
        'bot_token' => 'PEGAR_TOKEN_DE_BOTFATHER_AQUI',
        'bot_username' => '@AsesoriaUPj_bot',
    ],
    'app' => [
        'base_url' => 'http://localhost/asesoria-bot-up',
        'timezone' => 'America/Mexico_City',
    ],
];