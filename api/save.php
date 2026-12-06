<?php
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
  exit;
}

$dataDir = __DIR__ . '/../data';
$configFile = $dataDir . '/config.js';
$productsFile = $dataDir . '/products.js';

function getCurrentPin($configFile) {
  if (file_exists($configFile)) {
    $raw = file_get_contents($configFile);
    if (preg_match('/"adminPin"\s*:\s*"([^"]+)"/', $raw, $m)) {
      return $m[1];
    }
  }
  return 'dalia2026';
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'Invalid JSON']);
  exit;
}

$pin = (string)($body['pin'] ?? '');
if ($pin !== getCurrentPin($configFile)) {
  http_response_code(403);
  echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
  exit;
}

$target = (string)($body['target'] ?? '');

if ($target === 'products' && is_array($body['data'] ?? null)) {
  $js = 'window.CATALOG_PRODUCTS = ' . json_encode($body['data'], JSON_UNESCAPED_UNICODE) . ";\n";
  if (file_put_contents($productsFile, $js, LOCK_EX) === false) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Write failed']);
    exit;
  }
  echo json_encode(['ok' => true]);
  exit;
}

if ($target === 'config' && is_array($body['data'] ?? null)) {
  $js = 'window.STORE_CONFIG = ' . json_encode($body['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . ";\n";
  if (file_put_contents($configFile, $js, LOCK_EX) === false) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Write failed']);
    exit;
  }
  echo json_encode(['ok' => true]);
  exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Invalid target']);
