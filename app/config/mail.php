<?php
/*
$configPath = getenv('MAIL_CONFIG_PATH') ?: dirname(__DIR__, 2) . '/secrets/mail.php';
if (is_file($configPath)) {
    return require $configPath;
}
return require __DIR__ . '/mail.example.php';
*/

return [
    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'username'   => 'cinemadc031@gmail.com',
    'password'   => 'puzgaatqbpychrrq',
    'encryption' => 'tls',
    'from_email' => 'cinemadc031@gmail.com',
    'from_name'  => 'DC Cinema',
];

