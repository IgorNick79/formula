# Обновление справочника «Тип цветка»

Вместе с `local/cli/release/import-flower-images.php` и `release-io.php` на сервер должна попасть папка `local/templates/aspro_next_custom/assets/flower-types/`. В ней находятся WebP и `mapping.json` с описаниями.

Запускайте через SSH под пользователем сайта, в Bash с версией PHP сайта. Укажите фактические ID и код основного каталога на целевом сайте. `18` и `aspro_next_catalog` ниже — значения DEV. Скрипт найдёт HL через свойство `FLOWER_TYPE`, сопоставит записи и построит план для этого окружения.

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
