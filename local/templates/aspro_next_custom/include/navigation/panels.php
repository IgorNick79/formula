<?php

$menuImages = SITE_TEMPLATE_PATH . '/images/navigation/';

return [
    'services' => [
        'title' => 'Услуги',
        'default' => 'wedding',
        'all' => 'Все услуги',
        'url' => SITE_DIR . 'services/',
        'items' => [
            'individual' => ['Подобрать индивидуальный букет', null, $menuImages . 'individual-menu.webp',
                'Соберём букет для человека и повода — по вашим пожеланиям'],
            'wedding' => ['Свадебное оформление под ключ', SITE_DIR . 'services/svadebnye-bukety-i-oformlenie/',
                $menuImages . 'wedding-menu.webp', 'От букета невесты до оформления банкетного зала'],
            'events' => ['Оформление мероприятий', SITE_DIR . 'services/Oformlenie_meropriyati/',
                $menuImages . 'events-menu.webp', 'Праздники, презентации и выставки — авторский декор под событие'],
            'home' => ['Цветы для дома', SITE_DIR . 'services/tsvety-v-dom/',
                $menuImages . 'home-menu.webp', 'Композиции под ваш интерьер и советы по уходу за цветами'],
            'business' => ['Цветы для бизнеса', SITE_DIR . 'corporative/',
                $menuImages . 'business-menu.webp', 'Букеты партнёрам, подарки сотрудникам и цветы в офис'],
        ],
    ],
    'about' => [
        'title' => 'О нас',
        'default' => 'company',
        'items' => [
            'company' => ['О компании', SITE_DIR . 'company/', $menuImages . 'about-menu.webp',
                'Премиальная флористика в Санкт-Петербурге уже 20 лет', 'Формула букета'],
            'services' => ['Услуги', SITE_DIR . 'services/', $menuImages . 'services-menu.webp',
                'Свадьбы, мероприятия, цветы для дома и для бизнеса'],
            'vacancies' => ['Вакансии', SITE_DIR . 'company/vacancy/', $menuImages . 'vacancies-menu.webp',
                'Открытые вакансии и условия работы в нашей команде'],
            'contacts' => ['Контакты', SITE_DIR . 'contacts/', $menuImages . 'contacts-menu.webp',
                'Два салона в центре Петербурга, доставка до 23:00'],
        ],
    ],
];
