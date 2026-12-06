<?php
header('Content-Type: application/json; charset=utf-8');

$dataDir = __DIR__ . '/../data';
$ordersFile = $dataDir . '/orders.json';
$configFile = $dataDir . '/config.js';

if (!is_dir($dataDir)) {
  @mkdir($dataDir, 0755, true);
}

function getAdminPin($configFile) {
  if (file_exists($configFile)) {
    $raw = file_get_contents($configFile);
    if (preg_match('/"adminPin"\s*:\s*"([^"]+)"/', $raw, $m)) {
      return $m[1];
    }
  }
  return 'dalia2026';
}

function readOrders($ordersFile) {
  if (!file_exists($ordersFile)) return [];
  $json = file_get_contents($ordersFile);
  $arr = json_decode($json, true);
  return is_array($arr) ? $arr : [];
}

function writeOrders($ordersFile, $orders) {
  file_put_contents($ordersFile, json_encode($orders, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
  $body = json_decode(file_get_contents('php://input'), true);
  if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON']);
    exit;
  }

  $action = $body['action'] ?? 'create';

  if ($action === 'update_status') {
    $pin = (string)($body['pin'] ?? '');
    if ($pin !== getAdminPin($configFile)) {
      http_response_code(403);
      echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
      exit;
    }
    $id = (string)($body['id'] ?? '');
    $status = (string)($body['status'] ?? 'Pendiente');
    $orders = readOrders($ordersFile);
    foreach ($orders as &$o) {
      if (($o['id'] ?? '') === $id) {
        $o['status'] = $status;
        break;
      }
    }
    writeOrders($ordersFile, $orders);
    echo json_encode(['ok' => true]);
    exit;
  }

  if ($action === 'delete') {
    $pin = (string)($body['pin'] ?? '');
    if ($pin !== getAdminPin($configFile)) {
      http_response_code(403);
      echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
      exit;
    }
    $id = (string)($body['id'] ?? '');
    $orders = array_values(array_filter(readOrders($ordersFile), function ($o) use ($id) {
      return ($o['id'] ?? '') !== $id;
    }));
    writeOrders($ordersFile, $orders);
    echo json_encode(['ok' => true]);
    exit;
  }

  $orders = readOrders($ordersFile);
  $order = [
    'id' => 'ORD-' . date('Ymd-His') . '-' . rand(100, 999),
    'createdAt' => date('Y-m-d H:i:s'),
    'status' => 'Pendiente',
    'paymentMethod' => substr((string)($body['paymentMethod'] ?? ''), 0, 120),
    'total' => (float)($body['total'] ?? 0),
    'customerName' => substr((string)($body['customerName'] ?? ''), 0, 120),
    'customerPhone' => substr((string)($body['customerPhone'] ?? ''), 0, 40),
    'deceased' => substr((string)($body['deceased'] ?? ''), 0, 120),
    'ribbon' => substr((string)($body['ribbon'] ?? ''), 0, 200),
    'address' => substr((string)($body['address'] ?? ''), 0, 240),
    'datetime' => substr((string)($body['datetime'] ?? ''), 0, 60),
    'items' => is_array($body['items'] ?? null) ? array_slice($body['items'], 0, 30) : [],
  ];
  array_unshift($orders, $order);
  $orders = array_slice($orders, 0, 500);
  writeOrders($ordersFile, $orders);
  echo json_encode(['ok' => true, 'id' => $order['id']]);
  exit;
}

if ($method === 'GET') {
  $pin = (string)($_GET['pin'] ?? '');
  if ($pin !== getAdminPin($configFile)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
  }
  echo json_encode(['ok' => true, 'orders' => readOrders($ordersFile)]);
  exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
