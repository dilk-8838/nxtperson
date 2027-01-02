<?php

declare(strict_types=1);

/*
 * Website chat assistant. With the three AI_CHAT values set, an AI service that speaks the
 * OpenAI chat format (OpenAI, Gemini and others) writes the answers. Without them, or when the
 * service fails, visitors get the ready answers in lang/{locale}/assistant.php.
 */
return [
    'url' => env('AI_CHAT_URL'),
    'key' => env('AI_CHAT_KEY'),
    'model' => env('AI_CHAT_MODEL'),
    'daily_limit' => (int) env('AI_CHAT_DAILY_LIMIT', 1000),

    'suggestions' => ['sell', 'soil', 'mandi', 'contact'],

    // topic => [page, words that point to it]. The first topic wins a tie.
    'topics' => [
        'password' => ['password.request', ['password', 'forgot', 'reset', 'login', 'log in', 'sign in', 'पासवर्ड', 'लॉगिन', 'પાસવર્ડ', 'લૉગિન', 'લોગિન']],
        'register' => ['register', ['register', 'registration', 'sign up', 'signup', 'account', 'join', 'पंजीकरण', 'रजिस्टर', 'खाता', 'નોંધણી', 'રજિસ્ટર', 'ખાતું']],
        'soil' => ['soil.index', ['soil', 'health card', 'npk', 'मिट्टी', 'मृदा', 'માટી', 'જમીન']],
        'mandi' => ['mandi.index', ['mandi', 'apmc', 'market price', 'rate', 'rates', 'bhav', 'मंडी', 'भाव', 'મંડી', 'ભાવ']],
        'weather' => ['weather.index', ['weather', 'rain', 'forecast', 'temperature', 'मौसम', 'बारिश', 'વરસાદ', 'હવામાન']],
        'advisory' => ['advisory.index', ['pest', 'disease', 'advisory', 'advice', 'symptom', 'insect', 'leaf', 'leaves', 'कीट', 'रोग', 'सलाह', 'જીવાત', 'રોગ', 'સલાહ']],
        'satellite' => ['satellite.index', ['satellite', 'ndvi', 'mapping', 'map', 'सैटेलाइट', 'उपग्रह', 'સેટેલાઇટ', 'ઉપગ્રહ']],
        'sell' => ['farmer.sell.create', ['sell', 'selling', 'बेच', 'વેચ']],
        'distributors' => ['distributors.index', ['distributor', 'dealer', 'shop near', 'store near', 'near me', 'nearby', 'वितरक', 'दुकान', 'વિતરક', 'દુકાન']],
        'inputs' => ['products.catalogue', ['seed', 'fertili', 'urea', 'pesticide', 'product', 'catalogue', 'बीज', 'खाद', 'उर्वरक', 'उत्पाद', 'બીજ', 'ખાતર', 'ઉત્પાદન']],
        'packaging' => ['services.food-packaging', ['packag', 'bagasse', 'foil', 'plate', 'cup', 'bowl', 'पैकेजिंग', 'પેકેજિંગ']],
        'it' => ['services.it-technology', ['software', 'erp', 'website', 'it service', 'IT सेवा', 'IT સેવા', 'cctv', 'cloud', 'technology', 'सॉफ्टवेयर', 'तकनीक', 'સોફ્ટવેર', 'ટેકનોલોજી']],
        'orders' => ['orders.index', ['order', 'track', 'delivery', 'invoice', 'ऑर्डर', 'डिलीवरी', 'ઓર્ડર', 'ડિલિવરી']],
        'partner' => ['partner-network.register', ['partner', 'invest', 'business with', 'साझेदार', 'निवेश', 'ભાગીદાર', 'રોકાણ']],
        'careers' => ['careers.index', ['career', 'job', 'intern', 'vacancy', 'hiring', 'नौकरी', 'करियर', 'નોકરી', 'કારકિર્દી']],
        'app' => ['download-app', ['app', 'mobile app', 'android', 'iphone', 'install', 'ऐप', 'એપ']],
        'buy' => ['buyer.marketplace', ['buy', 'buyer', 'purchase', 'lot', 'खरीद', 'ખરીદ']],
        'contact' => ['contact.index', ['contact', 'phone', 'email', 'address', 'office', 'call', 'human', 'support', 'help', 'talk', 'your team', 'बात', 'टीम', 'વાત', 'ટીમ', 'संपर्क', 'पता', 'मदद', 'સંપર્ક', 'સરનામું', 'મદદ']],
        'services' => ['services.index', ['service', 'offer', 'सेवा', 'સેવા']],
        'about' => ['about', ['about', 'nxtperson', 'company', 'who are you', 'what do you do', 'hi', 'hello', 'hey', 'namaste', 'कंपनी', 'नमस्ते', 'કંપની', 'નમસ્તે']],
    ],
];
