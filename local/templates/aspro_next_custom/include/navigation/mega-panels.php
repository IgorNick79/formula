<?php foreach ($navigationPanels as $panelId => $panel): ?>
    <?php $initial = $panel['items'][$panel['default']]; ?>
    <div class="mega-menu mega-menu-sections" id="menu-<?=$panelId?>" aria-hidden="true" inert data-menu-preview>
        <div class="column-images tone">
            <div class="items gradient">
                <div class="item">
                    <?php foreach (['a', 'b'] as $layer): ?>
                        <div class="im item-<?=$layer?><?=$layer === 'a' ? ' active' : ''?> fill cover">
                            <img<?php if ($layer === 'a'): ?> src="<?=htmlspecialcharsbx($initial[2])?>" loading="lazy"<?php endif; ?> alt="">
                            <div class="flex-column white">
                                <div class="display compact"><?=$layer === 'a' ? htmlspecialcharsbx($initial[4] ?? $initial[0]) : ''?></div>
                                <div class="body m"><?=$layer === 'a' ? htmlspecialcharsbx($initial[3]) : ''?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="column-main flex-column links-slides underline">
            <div class="block-main flex-grow">
                <div class="items">
                    <ul class="flex-column heading l">
                        <?php foreach ($panel['items'] as $key => $entry): ?>
                            <?php [$label, $url, $image, $description] = $entry; ?>
                            <li data-src="<?=htmlspecialcharsbx($image)?>" data-title="<?=htmlspecialcharsbx($entry[4] ?? $label)?>"
                                data-text="<?=htmlspecialcharsbx($description)?>" data-preview-position="<?=$panelId === 'services' ? (['home' => 'center bottom', 'events' => 'center 80%'][$key] ?? 'center') : 'center'?>"
                                <?=$key === $panel['default'] ? 'data-preview-selected' : ''?>>
                                <?php if ($url): ?>
                                    <a href="<?=htmlspecialcharsbx($url)?>"><?=htmlspecialcharsbx($label)?></a>
                                <?php else: ?>
                                    <span class="mega-menu-placeholder link-slide underline" tabindex="0" aria-disabled="true"><?=htmlspecialcharsbx($label)?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php if (isset($panel['url'])): ?>
                <div class="block-all border">
                    <div class="items ui l"><a href="<?=htmlspecialcharsbx($panel['url'])?>"><?=htmlspecialcharsbx($panel['all'])?></a></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
