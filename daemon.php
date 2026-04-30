#!/usr/bin/env php
<?php
/**
 * Server Daemon — 功能 2 & 4
 *
 * 每 1-15 秒（隨機）分別向 webhook 傳送 A1 / A2 / A3 訊息。
 * 每個 env 各自獨立計時，頻率互相獨立（若隨機相同可忽略）。
 * 啟動測試模式後所有 env 皆以 7 秒固定間隔傳送。
 *
 * 用法:
 *   php daemon.php
 */

require_once __DIR__ . '/vendor/autoload.php';

date_default_timezone_set(getenv('TZ') ?: 'Asia/Taipei');

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

$storagePath = __DIR__ . '/storage';

if (!is_dir($storagePath)) {
    mkdir($storagePath, 0755, true);
}

// 初始化儲存檔案
foreach (['webhook.json' => ['url' => null], 'testing.json' => ['testing' => false]] as $file => $default) {
    $filePath = $storagePath . '/' . $file;
    if (!file_exists($filePath)) {
        file_put_contents($filePath, json_encode($default), LOCK_EX);
    }
}

$httpClient = new Client(['timeout' => 5, 'connect_timeout' => 3]);

// 功能 4: A1 / A2 / A3 各自獨立的隨機初始延遲
$envs        = ['A1', 'A2', 'A3'];
$nextSendAt  = [];

foreach ($envs as $env) {
    $nextSendAt[$env] = time() + rand(1, 15);
}

log_msg("Daemon started. Waiting for webhook URL to be configured via /setWebhook?url=...");

while (true) {
    $webhookData = readJson($storagePath . '/webhook.json');
    $testingData = readJson($storagePath . '/testing.json');

    $webhookUrl = $webhookData['url'] ?? null;
    $testing    = $testingData['testing'] ?? false;

    if (empty($webhookUrl)) {
        sleep(1);
        continue;
    }

    $now = time();

    foreach ($envs as $env) {
        if ($now < $nextSendAt[$env]) {
            continue;
        }

        // 功能 2: 傳送訊息
        $payload = json_encode(['text' => 'Something is wrong', 'env' => $env]);

        try {
            $httpClient->post($webhookUrl, [
                'body'    => $payload,
                'headers' => ['Content-Type' => 'application/json'],
            ]);
            log_msg("Sent [{$env}]: {$payload}");
        } catch (RequestException $e) {
            log_msg("Error [{$env}]: " . $e->getMessage());
        }

        // 功能 3: 測試模式固定 7 秒；否則隨機 1-15 秒
        $interval = $testing ? 7 : rand(1, 15);
        $nextSendAt[$env] = $now + $interval;
        log_msg("Next [{$env}] in {$interval}s" . ($testing ? ' [testing mode]' : ''));
    }

    sleep(1);
}

// ---------------------------------------------------------------------------

function readJson(string $path): array
{
    if (!file_exists($path)) {
        return [];
    }
    $data = @json_decode(@file_get_contents($path), true);
    return is_array($data) ? $data : [];
}

function log_msg(string $msg): void
{
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
}
