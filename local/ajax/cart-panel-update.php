<?php
define('NO_KEEP_STATISTIC', 'Y');
define('NO_AGENT_STATISTIC', 'Y');
define('NO_AGENT_CHECK', true);
define('PUBLIC_AJAX_MODE', true);
define('STOP_STATISTICS', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Bitrix\Main\Loader;
use Bitrix\Sale;

header('Content-Type: application/json; charset=UTF-8');

if (!check_bitrix_sessid()) {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => 'Bad sessid']);
    die;
}

if (!Loader::includeModule('sale')) {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => 'Module error']);
    die;
}

$action       = (string)($_POST['action'] ?? 'update');
$basketItemId = (int)($_POST['id'] ?? 0);
$quantity     = (float)($_POST['quantity'] ?? 1);

$productId = (int)($_POST['product_id'] ?? 0);
if ($action === 'delete-product' ? $productId <= 0 : !$basketItemId) {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => 'Bad ID']);
    die;
}

$basket = Sale\Basket::loadItemsForFUser(Sale\Fuser::getId(), SITE_ID);
if (!in_array($action, ['update', 'delete', 'delete-product'], true)) {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => 'Недопустимая операция']);
    exit;
}

if ($action === 'update' && (!is_finite($quantity) || $quantity < 1)) {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => 'Недопустимое количество']);
    exit;
}

$items = [];
if ($action === 'delete-product') {
    foreach ($basket as $position) {
        if ((int)$position->getProductId() === $productId && !$position->isDelay()) {
            $items[] = $position;
        }
    }
} else {
    $item = $basket->getItemById($basketItemId);
    if (!$item) {
        echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => 'Item not found']);
        exit;
    }
    $productId = (int)$item->getProductId();
    $items[] = $item;
}

foreach ($items as $position) {
    $result = $action === 'update' ? $position->setField('QUANTITY', $quantity) : $position->delete();
    if (!$result->isSuccess()) {
        echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => implode(' ', $result->getErrorMessages())]);
        exit;
    }
}
$result = $items ? $basket->save() : null;
if ($result && !$result->isSuccess()) {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => implode(' ', $result->getErrorMessages())]);
    exit;
}

$remaining = 0;
$productInBasket = false;
foreach ($basket as $position) {
    if (!$position->isDelay()) {
        $remaining += (int)$position->canBuy();
        $productInBasket = $productInBasket || (int)$position->getProductId() === $productId;
    }
}

echo json_encode([
    'STATUS' => 'OK',
    'ACTION' => $action,
    'QUANTITY' => $action === 'update' ? $item->getQuantity() : 0,
    'REMAINING' => $remaining,
    'IS_EMPTY' => $remaining === 0,
    'PRODUCT_IN_BASKET' => $productInBasket,
]);
