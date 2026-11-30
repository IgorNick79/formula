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

if (!$basketItemId) {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => 'Bad ID']);
    die;
}

$basket = Sale\Basket::loadItemsForFUser(Sale\Fuser::getId(), SITE_ID);
$item   = $basket->getItemById($basketItemId);

if (!$item) {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => 'Item not found']);
    die;
}

if ($action !== 'update' && $action !== 'delete') {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => 'Недопустимая операция']);
    exit;
}

if ($action === 'update' && (!is_finite($quantity) || $quantity < 1)) {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => 'Недопустимое количество']);
    exit;
}

$result = $action === 'delete' ? $item->delete() : $item->setField('QUANTITY', $quantity);
if ($result->isSuccess()) {
    $result = $basket->save();
}
if (!$result->isSuccess()) {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => implode(' ', $result->getErrorMessages())]);
    exit;
}

$remaining = 0;
foreach ($basket as $position) {
    if (!$position->isDelay() && $position->canBuy()) {
        $remaining++;
    }
}

echo json_encode([
    'STATUS' => 'OK',
    'ACTION' => $action,
    'QUANTITY' => $action === 'update' ? $item->getQuantity() : 0,
    'REMAINING' => $remaining,
    'IS_EMPTY' => $remaining === 0,
]);
