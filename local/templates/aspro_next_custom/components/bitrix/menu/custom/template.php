<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?
/* Пункты, которые открывают мега-меню: ссылка => id блока */
$megaMap = [
    '/catalog/all/'    => 'menu-catalog',
    '/catalog/' => 'menu-collection',
    '/services/' => 'menu-services',
    '/company/' => 'menu-about',
];

$currentPath = rtrim($APPLICATION->GetCurPage(false), '/') . '/';
$activeLink = null;
if (str_starts_with($currentPath, '/catalog/')) {
    $activeLink = $currentPath === '/catalog/' ? '/catalog/' : '/catalog/all/';

    // Product pages use the numeric element ID after their section path.
    if ($activeLink !== '/catalog/' && !preg_match('~/[0-9]+/$~D', $currentPath)) {
        foreach (collections()['COLLECTIONS_PAGE'] as $group) {
            foreach ($group['items'] as $section) {
                if (str_starts_with($currentPath, $section['URL'])) {
                    $activeLink = '/catalog/';
                    break 2;
                }
            }
        }
    }
}

$sectionPaths = ['/actions/' => '/sale/'];
$activeFound = false;
?>
<nav class="menu flex center flex-grow ui">
    <ul>
    <?foreach($arResult as $item):
        $link   = (string)($item['LINK'] ?? '');
        $name   = (string)($item['TEXT'] ?? '');
        $megaId = $megaMap[$link] ?? '';
        if ($link === '' || $name === '') continue;
        $isActive = !$activeFound && ($activeLink !== null
            ? $link === $activeLink
            : ($link !== '/' && (str_starts_with($currentPath, $link)
                || (isset($sectionPaths[$link]) && str_starts_with($currentPath, $sectionPaths[$link])))));
        $activeFound = $activeFound || $isActive;
    ?>
        <li<?if ($isActive):?> class="active"<?endif?><?if ($megaId !== ''):?> data-menu="<?=htmlspecialcharsbx($megaId)?>" aria-expanded="false" aria-controls="<?=htmlspecialcharsbx($megaId)?>"<?endif?>>
            <a href="<?=htmlspecialcharsbx($link)?>" class="link-slide"<?=$isActive ? ' aria-current="' . ($currentPath === $link ? 'page' : 'true') . '"' : ''?>><span><?=htmlspecialcharsbx($name)?></span></a>
        </li>
    <?endforeach?>
    </ul>
</nav>
