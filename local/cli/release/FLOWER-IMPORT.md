# Обновление справочника «Тип цветка»

Вместе с `local/cli/release/import-flower-images.php` и `release-io.php` на сервер должна попасть папка `local/templates/aspro_next_custom/assets/flower-types/`. В ней находятся WebP и `mapping.json` с описаниями.

## Обычный запуск

В корне сайта через SSH под пользователем сайта выполните одну команду.

```bash
php -d short_open_tag=1 local/cli/release/import-flower-images.php
```

Для каталога `18 / aspro_next_catalog` скрипт автоматически проверит и обновит записи существующего справочника. Если проверка найдёт несовпадение, запись остановится. Итог выводится в терминал. Повторный запуск пропускает совпадающие записи.

## Отдельная проверка плана или другой ID каталога

Запускайте в Bash с версией PHP сайта. Укажите фактические ID и код основного каталога. Скрипт найдёт HL через свойство `FLOWER_TYPE` и построит план для этого окружения.

```bash
DOCROOT='/абсолютный/путь/к/корню/сайта'
IBLOCK=18
IBLOCK_CODE=aspro_next_catalog
umask 077
WORK=$(mktemp -d)
mkdir "$WORK"/{dry,apply,repeat}
flower_import() {
  php -d short_open_tag=1 "$DOCROOT/local/cli/release/import-flower-images.php" \
    --root="$DOCROOT" --iblock="$IBLOCK" --iblock-code="$IBLOCK_CODE" "$@"
}
flower_import --mode=dry-run --out="$WORK/dry" &&
sha256sum "$WORK/dry/flower-image-plan.json"
```

Проверьте `unresolved: 0` и список `items` в плане. В разделе `before` — прежние значения, в `changes` — новые. Импорт обновляет отличающиеся описания и заполняет только пустые изображения. Привязанное фото пионовидной розы сохраняется.

В той же Bash-сессии вставьте SHA‑256 проверенного плана.

```bash
read -r FLOWER_SHA
flower_import --mode=apply --out="$WORK/apply" --approve="$FLOWER_SHA" &&
flower_import --mode=dry-run --out="$WORK/repeat"
```

В `apply/flower-image-result.json` ожидается статус `verified`, в повторном dry-run — ноль обновлений. Откройте карточку товара с блоком «Состав букета». Сохраните каталог `WORK` с журналом. При прерывании сделайте новый dry-run в новой папке: уже проверенные совпадающие записи будут пропущены.
