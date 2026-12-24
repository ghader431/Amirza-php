<?php

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/MedooCli.php';
require_once __DIR__ . '/StringGenerator.php';
require_once __DIR__ . '/StringGeneratorDeep.php';

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(['ok' => false, 'error' => 'فقط درخواست POST مجاز است.'], 405);
}

$action = trim((string)($_POST['action'] ?? ''));
if ($action === '') {
    respond(['ok' => false, 'error' => 'پارامتر action ارسال نشده است.'], 400);
}

$dbConfig = [
    'database_type' => 'mysql',
    'server'        => getenv('DB_HOST') ?: '127.0.0.1',
    'database_name' => getenv('DB_NAME') ?: 'amirza',
    'username'      => getenv('DB_USER') ?: 'root',
    'password'      => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'charset'       => 'utf8mb4',
    'option'        => [
        PDO::ATTR_CASE => PDO::CASE_NATURAL,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ],
];

$localConfigFile = __DIR__ . '/config.local.php';
if (is_readable($localConfigFile)) {
    $overrides = require $localConfigFile;
    if (is_array($overrides)) {
        $dbConfig = array_replace_recursive($dbConfig, $overrides);
    }
}

try {
    $database = new MedooCli($dbConfig);
    $generator = new StringGenerator($database);
    $generator->setCacheTtl(600);

    switch ($action) {
        case 'get-string': {
            respond($generator->findWords($_POST));
        }

        case 'get-string-deep': {
            $deep = new StringGeneratorDeep($database);
            respond($deep->generateData($_POST));
        }

        case 'save-string': {
            $str = (string)($_POST['str'] ?? '');
            $id = $generator->saveString($str);
            if ($id <= 0) {
                respond(['ok' => false, 'error' => 'کلمه معتبر نیست یا ذخیره انجام نشد.'], 400);
            }
            respond(['ok' => true, 'id' => $id, 'str' => StringGenerator::normalizePersian($str, false)]);
        }

        case 'del-string': {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            $str = (string)($_POST['str'] ?? '');
            if (!$generator->deleteString($id, $str)) {
                respond(['ok' => false, 'error' => 'شناسه یا متن کلمه برای حذف معتبر نیست.'], 400);
            }
            respond(['ok' => true]);
        }

        default: {
            respond(['ok' => false, 'error' => 'عملیات نامعتبر است.'], 400);
        }
    }
} catch (Throwable $e) {
    error_log('[Amirza-php] ' . $e->getMessage());
    respond(['ok' => false, 'error' => 'خطای داخلی سرور یا اتصال به دیتابیس.'], 500);
}
