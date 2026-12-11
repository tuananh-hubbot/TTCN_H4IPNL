<?php
$configPath = getenv('MAIL_CONFIG_PATH') ?: dirname(__DIR__, 2) . '/secrets/mail.php';
if (is_file($configPath)) {
    return require $configPath;
}
return require __DIR__ . '/mail.example.php';
