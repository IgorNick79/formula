<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$kind = $arParams['FORMULA_KIND'];
if ($kind === 'resume') {
    require __DIR__ . '/resume.php';
    return;
}
require dirname(__DIR__, 4) . '/include/form/feedback.php';
