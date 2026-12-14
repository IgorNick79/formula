<?
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

require_once __DIR__ . '/finder-data.php';

$filterConfig = [
    'POVOD'       => 'по поводу',
    'PERSON'      => 'по адресату',
    'FLOWER_TYPE' => 'по типу цветка',
];

$filterData = getFinderFilterData($filterConfig, 6, 18);

$activeCode = null;
foreach ($filterConfig as $code => $label) {
    if (!empty($filterData[$code])) { $activeCode = $code; break; }
}
if ($activeCode === null) return;

$activeItems = $filterData[$activeCode];
?>

<div class="finder flex center" id="mainFinder">
    <div class="ui l beige">Найти букет</div>
    <div class="select">
        <div class="title select-trigger"><?=htmlspecialcharsbx($filterConfig[$activeCode])?></div>
        <div class="icon select-trigger mobile-only">
            <svg class="icon sm" aria-hidden="true"><use href="#arr-down"></use></svg>
        </div>
        <div class="select-lay nowrap"><ul>
            <?foreach ($filterConfig as $code => $label):?>
                <?if (empty($filterData[$code])) continue;?>
                <li data-value="<?=$code?>" class="finder-tab <?=$code === $activeCode ? 'active' : ''?>">
                    <svg class="icon s" aria-hidden="true"><use href="#icon-tick"></use></svg>
                    <span><?=htmlspecialcharsbx($label)?></span>
                </li>
            <?endforeach;?>
        </ul></div>
    </div>

    <ul class="tags" id="finderOptions">
        <?foreach ($activeItems as $item):?>
            <li><a href="<?=htmlspecialcharsbx($item['URL'])?>"><?=htmlspecialcharsbx($item['NAME'])?></a></li>
        <?endforeach;?>
    </ul>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var finderData = <?=json_encode($filterData, JSON_UNESCAPED_UNICODE)?>;
    var activeCode = <?=json_encode($activeCode)?>;

    var root        = document.getElementById('mainFinder');
    var tabs        = root.querySelectorAll('.finder-tab');
    var trigger     = root.querySelector('.select-trigger');
    var selectRoot  = root.querySelector('.select');
    var optionsList = document.getElementById('finderOptions');

    function closeSelect() {
        selectRoot.classList.remove('open', 'active', 'is-open', 'opened');
        document.body.classList.remove('select-open');
    }

    function renderOptions(code) {
        if (code === activeCode || !finderData[code]) return;
        optionsList.innerHTML = '';
        finderData[code].forEach(function(item) {
            var li = document.createElement('li');
            var a  = document.createElement('a');
            a.href = item.URL;
            a.textContent = item.NAME;
            li.appendChild(a);
            optionsList.appendChild(li);
        });
        activeCode = code;
    }

    tabs.forEach(function(tab) {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            tabs.forEach(function(t) { t.classList.remove('active'); });
            this.classList.add('active');

            trigger.textContent = this.querySelector('span').textContent;
            renderOptions(this.getAttribute('data-value'));
            closeSelect();
        });
    });

    document.addEventListener('click', function(e) {
        if (!selectRoot.contains(e.target)) closeSelect();
    });
});
</script>
