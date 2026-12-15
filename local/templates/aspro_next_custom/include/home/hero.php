<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$APPLICATION->IncludeComponent('aspro:com.banners.next', 'home', [
    'IBLOCK_TYPE' => 'aspro_next_adv',
    'IBLOCK_ID' => '3',
    'TYPE_BANNERS_IBLOCK_ID' => '1',
    'BANNER_TYPE_THEME' => 'TOP',
    'SET_BANNER_TYPE_FROM_THEME' => 'N',
    'NEWS_COUNT' => '10',
    'SORT_BY1' => 'SORT', 'SORT_ORDER1' => 'ASC',
    'SORT_BY2' => 'ID', 'SORT_ORDER2' => 'DESC',
    'PROPERTY_CODE' => ['TABLET_IMAGE', 'URL_STRING', 'BUTTON1LINK', 'BUTTON1TEXT', 'TARGETS'],
    'CHECK_DATES' => 'Y',
    'CACHE_TYPE' => 'A', 'CACHE_TIME' => 3600, 'CACHE_GROUPS' => 'Y',
], false);
