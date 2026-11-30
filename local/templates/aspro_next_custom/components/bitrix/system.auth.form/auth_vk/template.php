<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
if ($arResult['FORM_TYPE'] === 'login') {
    $authVkRegistration = true;
    include $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/auth-modal/vk.php';
}
