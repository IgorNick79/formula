<?php
$selectors = [
    'search' => 'sale.location.selector.search',
    'steps' => 'sale.location.selector.steps',
];

$assets = [
    'js' => ['script.js', 'application/javascript; charset=UTF-8'],
    'css' => ['style.css', 'text/css; charset=UTF-8'],
    'arrow' => ['images/dropdown-arrow.png', 'image/png'],
    'lens' => ['images/lens.png', 'image/png'],
];

$type = $_GET['type'] ?? '';
$asset = $_GET['asset'] ?? 'js';
if (!is_string($type) || !isset($selectors[$type]) || !is_string($asset) || !isset($assets[$asset])) {
    http_response_code(404);
    exit;
}

$documentRoot = dirname(__DIR__, 2);
$selectorPath = '/bitrix/components/bitrix/' . $selectors[$type] . '/templates/.default/';
[$filename, $contentType] = $assets[$asset];
$file = $documentRoot . $selectorPath . $filename;
$content = is_readable($file) ? file_get_contents($file) : false;
if ($content === false) {
    http_response_code(404);
    exit;
}

if ($asset === 'css') {
    $assetUrl = '/local/ajax/checkout-location-script.php?type=' . $type . '&asset=';
    // The stock styles reference dropdown-errow.png, shipped as dropdown-arrow.png.
    $content = strtr($content, [
        $selectorPath . 'images/dropdown-errow.png' => $assetUrl . 'arrow',
        $selectorPath . 'images/lens.png' => $assetUrl . 'lens',
    ]);
}

header('Content-Type: ' . $contentType);
header('X-Content-Type-Options: nosniff');
echo $content;
