<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/order_data.php';
require_once __DIR__ . '/includes/crop_data.php';
require_once __DIR__ . '/includes/pdf_documents.php';

$id = trim($_GET['id'] ?? '');
$order = $id !== '' ? findMarketOrderById($id) : null;

if (!$order) {
    redirect('market_orders.php');
}

$crop = findCropById($order['crop_id']);
$pdf = buildOrderInvoice($order, $crop);

// ?dl=1 downloads the file; otherwise it opens in the browser.
$mode = ($_GET['dl'] ?? '') === '1' ? 'D' : 'I';
$pdf->Output($mode, 'Invoice-' . $order['id'] . '.pdf');
exit;
