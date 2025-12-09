<?php

return [
    'adminEmail' => 'admin@example.com',
    'user.passwordResetTokenExpire' => 3600,
    'uploadPath' => '@webroot/uploads/',
    'uploadUrl' => '@web/uploads/',

    'rabbitmq' => [
        'host' => 'localhost',
        'port' => 5672,
        'user' => 'admin',
        'password' => 'admin123',
        'vhost' => '/',
        'exchange' => 'sms_exchange',
        'queue' => 'sms_queue',
    ],

    'smspilot' => [
        'apiKey' => 'эмулятор',
        'sender' => 'BookCatalog',
        'emulationMode' => true,
    ],
];
