<?php
header('Content-Type: application/json; charset=utf-8');
if (!file_exists(__DIR__ . '/../config.php')) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'config.php belum ada']);
    exit;
}
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) { $data = $_POST; }

$code = trim($data['product_code'] ?? '');
$target = trim($data['target_number'] ?? '');
$address = trim($data['shipping_address'] ?? '');
$payment = strtoupper(trim($data['payment_method'] ?? 'QRIS'));

$allowedMethods = ['QRIS', 'DANA', 'OVO', 'GOPAY', 'SHOPEEPAY', 'LINKAJA', 'PAYPAL_USD', 'COD'];
if (!in_array($payment, $allowedMethods, true)) {
    $payment = 'QRIS';
}

if (!$code || !$target) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Produk dan tujuan/penerima wajib diisi']);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE code = ? AND status = 1 LIMIT 1");
$stmt->execute([$code]);
$prod = $stmt->fetch();
if (!$prod) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Produk tidak ditemukan']);
    exit;
}

$isPhysical = (int)$prod['is_physical'] === 1;
if ($isPhysical && !$address) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Alamat pengiriman wajib diisi untuk produk fisik']);
    exit;
}

$settings = [];
try {
    foreach ($pdo->query("SELECT skey, svalue FROM site_settings")->fetchAll() as $r) {
        $settings[$r['skey']] = $r['svalue'];
    }
} catch (Throwable $e) {}

$codEnabled = ($settings['cod_enabled'] ?? '1') === '1';
if ($payment === 'COD') {
    if (!$isPhysical) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'COD hanya tersedia untuk produk fisik']);
        exit;
    }
    if (!$codEnabled) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Metode COD sedang dinonaktifkan']);
        exit;
    }
}

$rateIdr = max(0, (int)($settings['shipping_rate_idr'] ?? 15000));
$rateUsd = max(0.0, (float)($settings['shipping_rate_usd'] ?? 1.00));
$weightKg = $isPhysical ? max(1, (int)ceil(((int)($prod['weight_gram'] ?? 0)) / 1000)) : 0;
$shipIdr = $weightKg * $rateIdr;
$shipUsd = round($weightKg * $rateUsd, 2);

$amountIdr = (int)$prod['price_idr'] + $shipIdr;
$amountUsd = round((float)$prod['price_usd'] + $shipUsd, 2);

$userId = $_SESSION['user_id'] ?? null;
$refId = 'R77-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
$payStatus = ($payment === 'COD') ? 'COD_PENDING' : 'UNPAID';

try { $pdo->exec("ALTER TABLE transactions ADD COLUMN shipping_fee_idr INT DEFAULT 0"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE transactions ADD COLUMN shipping_fee_usd DECIMAL(10,2) DEFAULT 0.00"); } catch (Throwable $e) {}

$pdo->prepare("INSERT INTO transactions
    (user_id, ref_id, product_name, target_number, shipping_address, is_physical, shipping_fee_idr, shipping_fee_usd, payment_method, amount_idr, amount_usd, payment_status, topup_status)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'PENDING')")
    ->execute([
        $userId,
        $refId,
        $prod['name'],
        $target,
        $address ?: null,
        $isPhysical ? 1 : 0,
        $shipIdr,
        $shipUsd,
        $payment,
        $amountIdr,
        $amountUsd,
        $payStatus
    ]);

$trxId = (int)$pdo->lastInsertId();

$checkoutUrl = '';
$ewalletAccount = '';
$qrisImageUrl = '';

if ($payment === 'PAYPAL_USD') {
    $ppEmail = trim($settings['paypal_email'] ?? '');
    $ppMode = trim($settings['paypal_mode'] ?? 'sandbox') ?: 'sandbox';
    if ($ppEmail !== '') {
        $base = ($ppMode === 'live') ? 'https://www.paypal.com/cgi-bin/webscr' : 'https://www.sandbox.paypal.com/cgi-bin/webscr';
        $baseUrl = rtrim($canonicalUrl ?? 'https://tp77.byethost4.com', '/') . '/';
        $qs = http_build_query([
            'cmd' => '_xclick',
            'business' => $ppEmail,
            'item_name' => $prod['name'] . ' (' . $refId . ')',
            'invoice' => $refId,
            'amount' => number_format($amountUsd, 2, '.', ''),
            'currency_code' => 'USD',
            'return' => $baseUrl . 'index.php?rpage=dashboard&ref=' . urlencode($refId),
            'cancel_return' => $baseUrl . 'index.php?rpage=home&cancel=1',
        ]);
        $checkoutUrl = $base . '?' . $qs;
        $pdo->prepare("UPDATE transactions SET checkout_url = ? WHERE id = ?")->execute([$checkoutUrl, $trxId]);
    }
} elseif ($payment === 'QRIS') {
    $qrisImageUrl = trim($settings['qris_image_url'] ?? '');
} elseif (in_array($payment, ['DANA', 'OVO', 'GOPAY', 'SHOPEEPAY', 'LINKAJA'], true)) {
    $key = 'ewallet_' . strtolower($payment);
    $ewalletAccount = trim($settings[$key] ?? '');
}

echo json_encode([
    'ok' => true,
    'trx_id' => $trxId,
    'ref_id' => $refId,
    'payment_method' => $payment,
    'product_name' => $prod['name'],
    'shipping_fee_idr' => $shipIdr,
    'shipping_fee_usd' => number_format($shipUsd, 2, '.', ''),
    'amount_idr' => $amountIdr,
    'amount_usd' => number_format($amountUsd, 2, '.', ''),
    'checkout_url' => $checkoutUrl,
    'qris_image_url' => $qrisImageUrl,
    'ewallet_account' => $ewalletAccount
]);
