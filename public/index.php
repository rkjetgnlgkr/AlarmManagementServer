<?php
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set(getenv('TZ') ?: 'Asia/Taipei');

$path  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$query = [];
parse_str($_SERVER['QUERY_STRING'] ?? '', $query);

$storagePath = dirname(__DIR__) . '/storage';

if (!is_dir($storagePath)) {
    mkdir($storagePath, 0755, true);
}

switch ($path) {
    // 功能 1: 設定 webhook
    case '/setWebhook':
        $url = trim($query['url'] ?? '');
        if (empty($url)) {
            http_response_code(400);
            echo json_encode(['error' => 'url parameter is required']);
            exit;
        }
        file_put_contents($storagePath . '/webhook.json', json_encode(['url' => $url]), LOCK_EX);
        echo json_encode(['status' => 'ok', 'url' => $url]);
        break;

    // 功能 3: 設定測試模式（固定 7 秒間隔）
    case '/setTesting':
        $test    = strtolower(trim($query['test'] ?? 'false'));
        $testing = ($test === 'true' || $test === '1');
        file_put_contents($storagePath . '/testing.json', json_encode(['testing' => $testing]), LOCK_EX);
        echo json_encode(['status' => 'ok', 'testing' => $testing]);
        break;

    default:
        $webhookData = @json_decode(@file_get_contents($storagePath . '/webhook.json'), true);
        $testingData = @json_decode(@file_get_contents($storagePath . '/testing.json'), true);
        echo json_encode([
            'status'       => 'ok',
            'message'      => 'Server is running',
            'webhook_url'  => $webhookData['url'] ?? null,
            'testing_mode' => $testingData['testing'] ?? false,
        ]);
}
