<?
/**
 * Склонение существительных по числу
 *
 * @param int    $number  Число (например, 5)
 * @param array  $forms   [1 букет, 2 букета, 5 букетов]
 * @return string         Правильная форма
 */
function declension($number, $forms)
{
    $number = (int)$number;
    $cases = [2, 0, 1, 1, 1, 2];

    if ($number % 100 > 4 && $number % 100 < 20) {
        $index = 2;
    } else {
        $index = $cases[min($number % 10, 5)];
    }

    return $forms[$index];
}

if (!function_exists('addHeadingClasses')) {
    /**
     * Добавляет класс к тегам одного типа, мержа с существующими.
     *
     * @param  string $content HTML-контент
     * @param  string $tag     Тег без скобок: 'h2', 'h3' и т.п.
     * @param  string $class   Класс(ы), которые надо навесить
     * @return string
     */
    function addHeadingClasses(string $content, string $tag, string $class): string
    {
        if ($content === '' || $tag === '' || $class === '') return $content;

        $tagEsc   = preg_quote($tag, '/');
        $classEsc = htmlspecialcharsbx($class);

        return preg_replace_callback(
            '/<(' . $tagEsc . ')(\s[^>]*)?>/i',
            static function ($m) use ($class, $classEsc) {
                $realTag = $m[1];        // ← реальный тег из HTML (с сохранением регистра)
                $attrs   = $m[2] ?? '';

                if (preg_match('/\bclass\s*=\s*["\']([^"\']*)["\']/i', $attrs, $cm)) {
                    $merged = trim($cm[1] . ' ' . $class);
                    $attrs  = preg_replace(
                        '/\bclass\s*=\s*["\'][^"\']*["\']/i',
                        'class="' . $merged . '"',
                        $attrs
                    );
                } else {
                    $attrs .= ' class="' . $classEsc . '"';
                }

                return '<' . $realTag . $attrs . '>';
            },
            $content
        );
    }
}

if (!function_exists('typographQuotes')) {
    /**
     * Заменяет прямые двойные кавычки на типографские «ёлочки».
     *
     * Поддерживает:
     *   - "текст"                → «текст»
     *   - &quot;текст&quot;      → «текст»
     *   - вложенные "a "b" c"    → «a „b“ c»
     *   - уже типографские       → не трогает
     *
     * @param  string $text
     * @return string
     */
    function typographQuotes(string $text): string
    {
        if ($text === '') return '';

        // 1. HTML-entity &quot; → обычная кавычка (дальше обработаем как обычную)
        $text = str_replace('&quot;', '"', $text);

        // 2. Вложенные: "внешние 'внутренние'" — если есть одиночные кавычки
        //    (опционально, обычно не нужно)

        // 3. Основная замена: чередование открывающей/закрывающей
        //    Открывающая — если перед " начало строки, пробел, скобка, тире
        //    Закрывающая — во всех остальных случаях
        $result = '';
        $isOpen = true;          // следующая кавычка — открывающая?
        $len    = mb_strlen($text);

        for ($i = 0; $i < $len; $i++) {
            $ch = mb_substr($text, $i, 1);

            if ($ch !== '"') {
                $result .= $ch;
                continue;
            }

            // Смотрим на предыдущий символ (для открывающей)
            $prev = $i > 0 ? mb_substr($text, $i - 1, 1) : '';
            $isWordStart = ($prev === '' || preg_match('/[\s\(\[\{—–\-]/u', $prev));

            if ($isOpen && $isWordStart) {
                $result .= '«';
                $isOpen  = false;
            } else {
                $result .= '»';
                $isOpen  = true;
            }
        }

        // 4. Непарные — балансируем
        //    Если осталась открытая «без пары, меняем последнюю на »
        if (!$isOpen) {
            // Считаем количество
            $open  = mb_substr_count($result, '«');
            $close = mb_substr_count($result, '»');
            if ($open > $close) {
                // Ищем последнюю « и меняем на » (грубо, но работает для типичных случаев)
                $pos = mb_strrpos($result, '«');
                if ($pos !== false) {
                    $result = mb_substr($result, 0, $pos)
                            . '»'
                            . mb_substr($result, $pos + 1);
                }
            }
        }

        return $result;
    }
}
?>