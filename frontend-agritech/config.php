<?php

// Menu of the farming-first look: farming first, technology and packaging in the last menu, "More".

$nav = collect(config('navigation.items'))->keyBy('id');
[$it, $agri, $packaging] = $nav['industry-service']['columns'];
[$itProducts, $agriProducts, $packagingProducts] = $nav['products']['columns'];

// A link to one of the farming tools; its texts are in lang/*/agri.php.
$tool = fn (string $key, string $route, string $icon): array => [
    'label_key' => "agri.menu.$key", 'desc_key' => "agri.menu.{$key}_d", 'route' => $route, 'icon' => $icon,
];

// The address decides which of the two service menus is marked as open ("industry-service" is the marked one).
$onOther = request()->is('services/it-technology*', 'services/food-packaging*', 'products/it*', 'products/food-packaging*');

return ['navigation.items' => [
    $nav['home'],
    [
        'id' => $onOther ? 'farming' : 'industry-service',
        'type' => 'mega',
        'label_key' => 'agri.menu.farming',
        'icon' => 'leaf',
        'columns' => [
            ['title_key' => 'agri.menu.farmers', 'route' => 'services.agriculture.farmer', 'icon' => 'sprout', 'links' => [
                $tool('soil', 'soil.index', 'flask'),
                $tool('weather', 'weather.index', 'cloud-sun'),
                $tool('advisory', 'advisory.index', 'lightbulb'),
                $agri['links'][3],
                $agri['links'][4],
            ]],
            ['title_key' => 'agri.menu.traders', 'route' => 'services.agriculture', 'icon' => 'handshake', 'links' => [
                $tool('market', 'marketplace.index', 'shopping-cart'),
                $agri['links'][1],
                $agri['links'][2],
                $tool('grading', 'solutions.quality-grading', 'check-circle'),
            ]],
            ['title_key' => 'agri.menu.inputs', 'route' => 'products.index', 'icon' => 'store', 'links' => array_slice($agriProducts['links'], 1)],
        ],
    ],
    $nav['about-us'],
    $nav['partner-network'],
    [
        'id' => $onOther ? 'industry-service' : 'more',
        'type' => 'mega',
        'label_key' => 'agri.menu.more',
        'icon' => 'layers',
        'columns' => [
            ['links' => [...array_slice($packaging['links'], 0, 4), end($packagingProducts['links'])]] + $packaging,
            ['links' => [...array_slice($it['links'], 0, 5), end($itProducts['links'])]] + $it,
            ['title_key' => 'agri.menu.company', 'icon' => 'building', 'links' => [
                $tool('news', 'media.index', 'message'),
                $tool('jobs', 'careers.index', 'briefcase'),
            ]],
        ],
    ],
    $nav['contact-us'],
]];
