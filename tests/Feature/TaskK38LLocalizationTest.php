<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskK38LLocalizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $array
     * @return array<string, string>
     */
    private function flatten(array $array, string $prefix = ''): array
    {
        $out = [];
        foreach ($array as $key => $value) {
            $full = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if (is_array($value)) {
                $out = array_merge($out, $this->flatten($value, $full));
            } else {
                $out[$full] = (string) $value;
            }
        }

        return $out;
    }

    /**
     * @return array<int, string>
     */
    private function extractPlaceholders(string $text): array
    {
        preg_match_all('/:([a-zA-Z_][a-zA-Z0-9_]*)/', $text, $matches);
        $unique = array_unique($matches[1]);
        sort($unique);

        return array_values($unique);
    }

    private function extractMainHtml(string $html): string
    {
        if (preg_match('/<main\b[^>]*>(.*?)<\/main>/si', $html, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }

    /**
     * @return array<int, string>
     */
    private function findDuplicateKeys(string $filePath): array
    {
        $src = file_get_contents($filePath);
        if ($src === false) {
            return [];
        }
        $dupes = [];
        $tokens = token_get_all($src);
        $stack = [];
        $lastString = null;

        foreach ($tokens as $tok) {
            if (is_array($tok)) {
                [$id, $text] = $tok;
                if ($id === T_WHITESPACE || $id === T_COMMENT || $id === T_DOC_COMMENT) {
                    continue;
                }
                if ($id === T_CONSTANT_ENCAPSED_STRING) {
                    $lastString = substr($text, 1, -1);
                } elseif ($id === T_DOUBLE_ARROW) {
                    if ($lastString !== null && ! empty($stack)) {
                        $top = &$stack[count($stack) - 1];
                        if (isset($top['keys'][$lastString])) {
                            $dupes[] = $top['path'].'.'.$lastString;
                        }
                        $top['keys'][$lastString] = true;
                        $top['lastKey'] = $lastString;
                    }
                    $lastString = null;
                }
            } else {
                if ($tok === '[') {
                    $parentPath = empty($stack) ? '' : $stack[count($stack) - 1]['path'];
                    $parentKey = empty($stack) ? '' : $stack[count($stack) - 1]['lastKey'];
                    $newPath = $parentPath === '' ? $parentKey : ($parentKey === '' ? $parentPath : $parentPath.'.'.$parentKey);
                    $stack[] = ['keys' => [], 'path' => $newPath, 'lastKey' => ''];
                    $lastString = null;
                } elseif ($tok === ']') {
                    array_pop($stack);
                    $lastString = null;
                } elseif ($tok === ',') {
                    $lastString = null;
                }
            }
        }

        return $dupes;
    }

    public function test_translation_catalogues_have_key_equality_no_empty_no_duplicates_and_placeholder_parity(): void
    {
        $groups = ['messages', 'site', 'pages', 'nav', 'extra', 'l3'];
        $locales = ['hi', 'gu'];

        foreach ($groups as $group) {
            $enFile = base_path("lang/en/{$group}.php");
            $this->assertFileExists($enFile);
            $this->assertSame([], $this->findDuplicateKeys($enFile), "Duplicate keys in en/{$group}.php");

            $en = $this->flatten(require $enFile);
            $this->assertNotEmpty($en);

            foreach ($locales as $locale) {
                $locFile = base_path("lang/{$locale}/{$group}.php");
                $this->assertFileExists($locFile);
                $this->assertSame([], $this->findDuplicateKeys($locFile), "Duplicate keys in {$locale}/{$group}.php");

                $loc = $this->flatten(require $locFile);
                $this->assertSame([], array_values(array_diff_key($en, $loc)), "Missing keys in {$locale}/{$group}.php");
                $this->assertSame([], array_values(array_diff_key($loc, $en)), "Extra keys in {$locale}/{$group}.php");

                foreach ($en as $key => $enVal) {
                    $locVal = $loc[$key];
                    if (trim($enVal) !== '') {
                        $this->assertNotSame('', trim($locVal), "Empty translation for {$locale}.{$group}.{$key}");
                    }
                    $this->assertSame(
                        $this->extractPlaceholders($enVal),
                        $this->extractPlaceholders($locVal),
                        "Placeholder mismatch for {$locale}.{$group}.{$key}"
                    );
                }
            }
        }
    }

    public function test_all_11_public_matrix_routes_render_localized_main_content_without_unresolved_keys(): void
    {
        $routes = [
            '/' => [
                'hi' => ['आईटी और प्रौद्योगिकी सेवा', 'कृषि और एग्रीटेक', 'पैकेजिंग और पेपर उत्पाद', 'कृषि सेवाएं देखें', 'पैकेजिंग उत्पाद देखें'],
                'gu' => ['IT અને ટેક્નોલોજી સેવા', 'કૃષિ અને એગ્રીટેક', 'પેકેજિંગ અને પેપર ઉત્પાદનો', 'કૃષિ સેવાઓ જુઓ', 'પેકેજિંગ ઉત્પાદનો જુઓ'],
            ],
            '/about' => [
                'hi' => ['प्रगति के लिए प्रौद्योगिकी', 'प्रभाव के लिए नवाचार'],
                'gu' => ['પ્રગતિ માટે ટેકનોલોજી', 'પ્રભાવ માટે નવીનતા'],
            ],
            '/services/it-technology' => [
                'hi' => ['मुख्य प्रौद्योगिकी और डिजिटल सेवाएं', 'आईटी परामर्श और डिजिटल परिवर्तन', 'क्लाउड होस्टिंग सेवाएं'],
                'gu' => ['મુખ્ય ટેક્નોલોજી અને ડિજિટલ સેવાઓ', 'IT કન્સલ્ટિંગ અને ડિજિટલ પરિવર્તન', 'ક્લાઉડ હોસ્ટિંગ સેવાઓ'],
            ],
            '/services/agriculture' => [
                'hi' => ['कृषि मूल्य श्रृंखला में संरचित सेवाएं', 'किसान सेवाएं', 'मंडी भाव और बाज़ार जुड़ाव'],
                'gu' => ['કૃષિ મૂલ્ય શૃંખલામાં સંરચિત સેવાઓ', 'ખેડૂત સેવાઓ', 'મંડી ભાવ અને બજાર જોડાણ'],
            ],
            '/services/food-packaging' => [
                'hi' => ['पैकेजिंग और डिस्पोज़ेबल पोर्टफोलियो', 'पर्यावरण-अनुकूल बगास टेबलवेयर', 'थोक खरीद संबंधी पूछताछ'],
                'gu' => ['પેકેજિંગ અને ડિસ્પોઝેબલ પોર્ટફોલિયો', 'પર્યાવરણ-અનુકૂળ બગાસ ટેબલવેર', 'જથ્થાબંધ ખરીદી અંગે પૂછપરછ'],
            ],
            '/products' => [
                'hi' => ['कृषि इनपुट निर्देशिका', 'सभी श्रेणियां'],
                'gu' => ['કૃષિ ઇનપુટ ડિરેક્ટરી', 'બધી શ્રેણીઓ'],
            ],
            '/partner-network' => [
                'hi' => ['साझेदार पारिस्थितिकी तंत्र', 'निवेशक संबंध', 'व्यावसायिक साझेदारी और पंजीकरण पूछताछ'],
                'gu' => ['ભાગીદાર ઇકોસિસ્ટમ', 'રોકાણકાર સંબંધો', 'વ્યવસાયિક ભાગીદારી અને નોંધણી પૂછપરછ'],
            ],
            '/contact' => [
                'hi' => ['कार्यालय और सीधा संपर्क', 'पूछताछ भेजें', 'आपका नाम'],
                'gu' => ['કાર્યાલયો અને સીધો સંપર્ક', 'પૂછપરછ મોકલો', 'તમારું નામ'],
            ],
            '/careers' => [
                'hi' => ['कार्य के क्षेत्र', 'स्नातक और इंटर्नशिप', 'आवेदन जमा करें'],
                'gu' => ['કાર્યના ક્ષેત્રો', 'સ્નાતકો અને ઇન્ટર્નશિપ', 'અરજી સબમિટ કરો'],
            ],
            '/distributors' => [
                'hi' => ['वितरक और स्थानीय कृषि स्टोर खोजें', 'फ़िल्टर लागू करें'],
                'gu' => ['વિતરકો અને સ્થાનિક કૃષિ સ્ટોર્સ શોધો', 'ફિલ્ટર લાગુ કરો'],
            ],
            '/login' => [
                'hi' => ['ईमेल या मोबाइल नंबर', 'पासवर्ड भूल गए?', 'साइन इन करें'],
                'gu' => ['ઇમેઇલ અથવા મોબાઇલ નંબર', 'પાસવર્ડ ભૂલી ગયા છો?', 'સાઇન ઇન કરો'],
            ],
        ];

        foreach (['hi', 'gu'] as $locale) {
            foreach ($routes as $uri => $expectedMap) {
                $response = $this->withSession(['locale' => $locale])->get($uri);
                $response->assertStatus(200);

                $html = (string) $response->getContent();
                $this->assertStringContainsString("lang=\"{$locale}\"", $html, "Missing html lang={$locale} on {$uri}");

                $main = $this->extractMainHtml($html);
                $this->assertNotSame('', trim($main), "Missing <main> content on {$uri} ({$locale})");

                foreach ($expectedMap[$locale] as $needle) {
                    $this->assertStringContainsString($needle, $main, "Expected '{$needle}' inside <main> on {$uri} ({$locale})");
                }

                $this->assertDoesNotMatchRegularExpression(
                    '/\b(?:site|pages|messages|nav|extra|l3)\.[a-z0-9_]+(?:\.[a-z0-9_]+)*/i',
                    $html,
                    "Unresolved translation key rendered on {$uri} ({$locale})"
                );
            }
        }
    }

    public function test_locale_switcher_persists_valid_locale_and_safely_ignores_invalid_locale(): void
    {
        $this->from('/')->get('/locale/hi')->assertRedirect('/');
        $this->get('/')->assertStatus(200)->assertSee('lang="hi"', false)->assertSee('window.__nxtI18n', false)->assertSee('सहेजा जा रहा है...', false);

        $this->from('/')->get('/locale/gu')->assertRedirect('/');
        $this->get('/')->assertStatus(200)->assertSee('lang="gu"', false)->assertSee('સાચવી રહ્યું છે...', false);

        // Invalid locale must not corrupt session locale
        $this->from('/')->get('/locale/fr')->assertRedirect('/');
        $this->get('/')->assertStatus(200)->assertSee('lang="gu"', false);
    }

    /**
     * Reusable localization completeness validator used by both positive route checks
     * and all 7 negative controls in K38-L3.
     *
     * @param  array<int, string>  $expectedMainPhrases
     * @param  array<int, string>  $expectedMobilePhrases
     * @return array<int, string> list of defect reasons (empty = PASS)
     */
    private function validateLocalizedSnapshot(
        string $html,
        array $expectedMainPhrases,
        array $expectedMobilePhrases = [],
        array $expectedEnKeys = [],
        array $actualLocKeys = [],
        array $placeholderPairs = []
    ): array {
        $defects = [];

        $main = $this->extractMainHtml($html);
        if (trim($main) === '') {
            $defects[] = 'missing_main';
        } else {
            foreach ($expectedMainPhrases as $phrase) {
                if (! str_contains($main, $phrase)) {
                    $defects[] = 'missing_main_phrase:'.$phrase;
                }
            }
        }

        if (! empty($expectedMobilePhrases)) {
            $mobileSlice = '';
            if (preg_match('/<div\b[^>]*id="mobile-drawer"[^>]*>.*$/si', $html, $mm) === 1) {
                $mobileSlice = $mm[0];
            }
            if ($mobileSlice === '') {
                $defects[] = 'missing_mobile_drawer';
            } else {
                foreach ($expectedMobilePhrases as $phrase) {
                    if (! str_contains($mobileSlice, $phrase)) {
                        $defects[] = 'missing_mobile_phrase:'.$phrase;
                    }
                }
            }
        }

        if (preg_match('/\b(?:site|pages|messages|nav|extra|l3)\.[a-z0-9_]+(?:\.[a-z0-9_]+)*/i', $html) === 1) {
            $defects[] = 'unresolved_raw_key';
        }

        if (! empty($expectedEnKeys)) {
            $missing = array_keys(array_diff_key($expectedEnKeys, $actualLocKeys));
            if (! empty($missing)) {
                $defects[] = 'missing_keys:'.implode(',', $missing);
            }
        }

        foreach ($placeholderPairs as [$enVal, $locVal]) {
            if ($this->extractPlaceholders($enVal) !== $this->extractPlaceholders($locVal)) {
                $defects[] = 'placeholder_mismatch';
            }
        }

        return $defects;
    }

    public function test_reusable_completeness_validator_passes_positive_and_rejects_all_7_negative_controls(): void
    {
        // Positive control
        $validHtml = '<nav>होम</nav><div id="mobile-drawer">मोबाइल नेविगेशन ड्रॉअर</div><main><h1>व्यावहारिक परिवर्तन के लिए निर्मित</h1><p>व्यवसायों को सशक्त बनाएं।</p></main>';
        $this->assertSame(
            [],
            $this->validateLocalizedSnapshot(
                $validHtml,
                ['व्यावहारिक परिवर्तन के लिए निर्मित', 'व्यवसायों को सशक्त बनाएं।'],
                ['मोबाइल नेविगेशन ड्रॉअर'],
                ['a' => 'Hello', 'b' => 'World'],
                ['a' => 'नमस्ते', 'b' => 'दुनिया'],
                [['Showing :count items', ':count आइटम दिख रहे हैं']]
            )
        );

        // Negative 1: Translated navigation, English main
        $n1 = $this->validateLocalizedSnapshot(
            '<nav>होम संपर्क</nav><main><h1>Welcome</h1><p>English only.</p></main>',
            ['व्यावहारिक परिवर्तन के लिए निर्मित']
        );
        $this->assertContains('missing_main_phrase:व्यावहारिक परिवर्तन के लिए निर्मित', $n1);

        // Negative 2: Translated heading, English body paragraph
        $n2 = $this->validateLocalizedSnapshot(
            '<main><h1>हमारे बारे में</h1><p>We bring together artificial intelligence and innovative solutions.</p></main>',
            ['हमारे बारे में', 'कृत्रिम बुद्धिमत्ता']
        );
        $this->assertContains('missing_main_phrase:कृत्रिम बुद्धिमत्ता', $n2);

        // Negative 3: Translated About introduction, English mission
        $n3 = $this->validateLocalizedSnapshot(
            '<main><h2>व्यावहारिक परिवर्तन के लिए निर्मित</h2><p>To build measurable value for customers.</p></main>',
            ['व्यावहारिक परिवर्तन के लिए निर्मित', 'ग्राहकों और समुदायों के लिए मापने योग्य मूल्य बनाएं।']
        );
        $this->assertContains('missing_main_phrase:ग्राहकों और समुदायों के लिए मापने योग्य मूल्य बनाएं।', $n3);

        // Negative 4: Translated desktop menu, English mobile menu
        $n4 = $this->validateLocalizedSnapshot(
            '<nav>आईटी परामर्श</nav><div id="mobile-drawer">Mobile Navigation Drawer Select Language</div><main><h2>व्यावहारिक परिवर्तन के लिए निर्मित</h2></main>',
            ['व्यावहारिक परिवर्तन के लिए निर्मित'],
            ['मोबाइल नेविगेशन ड्रॉअर', 'भाषा चुनें']
        );
        $this->assertContains('missing_mobile_phrase:मोबाइल नेविगेशन ड्रॉअर', $n4);

        // Negative 5: Missing translation key
        $n5 = $this->validateLocalizedSnapshot(
            '<main><h2>व्यावहारिक परिवर्तन के लिए निर्मित</h2></main>',
            ['व्यावहारिक परिवर्तन के लिए निर्मित'],
            [],
            ['a' => 'Hello', 'b' => 'World'],
            ['a' => 'नमस्ते']
        );
        $this->assertContains('missing_keys:b', $n5);

        // Negative 6: Incorrect placeholder set
        $n6 = $this->validateLocalizedSnapshot(
            '<main><h2>व्यावहारिक परिवर्तन के लिए निर्मित</h2></main>',
            ['व्यावहारिक परिवर्तन के लिए निर्मित'],
            [],
            [],
            [],
            [['Showing :count stockists', 'स्टॉकिस्ट दिख रहे हैं']]
        );
        $this->assertContains('placeholder_mismatch', $n6);

        // Negative 7: Unresolved raw translation key
        $n7 = $this->validateLocalizedSnapshot(
            '<main><h2>l3.about_story.missing_heading</h2></main>',
            []
        );
        $this->assertContains('unresolved_raw_key', $n7);
    }

    public function test_l3_about_story_vision_mission_mobile_drawer_and_badges_are_localized(): void
    {
        $hiAbout = (string) $this->withSession(['locale' => 'hi'])->get('/about')->assertOk()->getContent();
        $this->assertSame(
            [],
            $this->validateLocalizedSnapshot(
                $hiAbout,
                [
                    'व्यावहारिक परिवर्तन के लिए निर्मित, उद्देश्य में निहित',
                    'व्यवसायों को सशक्त बनाएं। लाखों जीवन बेहतर करें।',
                    'ग्राहकों और समुदायों के लिए मापने योग्य मूल्य बनाएं।',
                    'एक ही छत के नीचे तीन व्यावसायिक विभाग',
                ],
                ['मोबाइल नेविगेशन ड्रॉअर', 'भाषा चुनें', '3 विभाग', 'कैटलॉग']
            )
        );

        $guAbout = (string) $this->withSession(['locale' => 'gu'])->get('/about')->assertOk()->getContent();
        $this->assertSame(
            [],
            $this->validateLocalizedSnapshot(
                $guAbout,
                [
                    'વ્યવહારુ પરિવર્તન માટે નિર્મિત, હેતુમાં મૂળ',
                    'વ્યવસાયોને સશક્ત બનાવો. લાખો જીવન બહેતર બનાવો.',
                    'ગ્રાહકો અને સમુદાયો માટે માપી શકાય તેવું મૂલ્ય બનાવો.',
                    'એક જ છત નીચે ત્રણ વ્યવસાયિક વિભાગો',
                ],
                ['મોબાઇલ નેવિગેશન ડ્રોઅર', 'ભાષા પસંદ કરો', '3 વિભાગો', 'કેટલોગ']
            )
        );

        $hiPartner = (string) $this->withSession(['locale' => 'hi'])->get('/partner-network')->assertOk()->getContent();
        $this->assertSame(
            [],
            $this->validateLocalizedSnapshot($hiPartner, ['हमारे लोग, लाभ और पृथ्वी दर्शन से प्रेरित'])
        );

        $guPartner = (string) $this->withSession(['locale' => 'gu'])->get('/partner-network')->assertOk()->getContent();
        $this->assertSame(
            [],
            $this->validateLocalizedSnapshot($guPartner, ['અમારા લોકો, નફો અને પૃથ્વી સિદ્ધાંતથી પ્રેરિત'])
        );
    }

    public function test_populated_verified_and_public_distributor_directory_is_localized(): void
    {
        \App\Models\Distributor::query()->create([
            'name' => 'Verified Dealer',
            'business_name' => 'Kisan Verified Depot',
            'phone' => '9876543210',
            'address' => 'Main Road',
            'taluka' => 'Anand',
            'city' => 'Anand',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'pincode' => '388001',
            'license_number' => 'GJ-SYNTH-VER-001',
            'is_active' => true,
            'is_verified' => true,
            'source_type' => \App\Models\Distributor::SOURCE_INTERNAL,
            'verification_status' => \App\Models\Distributor::STATUS_VERIFIED,
            'contract_reference' => 'SYNTH-CONTRACT-001',
            'contract_valid_from' => now()->subDay()->toDateString(),
            'contract_valid_until' => now()->addYear()->toDateString(),
            'verified_at' => now()->subDay(),
            'contact_public' => true,
        ]);

        \App\Models\Distributor::query()->create([
            'name' => 'Public Dealer',
            'business_name' => 'General Agro Store',
            'phone' => '9123456789',
            'address' => 'Station Road',
            'taluka' => 'Rajkot',
            'city' => 'Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'license_number' => 'GJ-SYNTH-PUB-001',
            'is_active' => true,
            'is_verified' => false,
            'source_type' => \App\Models\Distributor::SOURCE_INTERNAL,
            'verification_status' => \App\Models\Distributor::STATUS_PUBLIC,
            'contact_public' => true,
        ]);

        $this->withSession(['locale' => 'hi'])->get('/distributors')
            ->assertOk()
            ->assertSee('अनुबंधित वितरक', false)
            ->assertSee('सक्रिय अनुबंध', false)
            ->assertSee('सार्वजनिक निर्देशिका सूचियां', false)
            ->assertSee('व्यवसाय / संपर्क', false)
            ->assertSee('पता और पिनकोड', false)
            ->assertSee('दिशा-निर्देश', false)
            ->assertSee('NxTPerson सत्यापित', false)
            ->assertSee('सार्वजनिक सूची', false);

        $this->withSession(['locale' => 'gu'])->get('/distributors')
            ->assertOk()
            ->assertSee('કરારબદ્ધ વિતરકો', false)
            ->assertSee('સક્રિય કરાર', false)
            ->assertSee('જાહેર ડિરેક્ટરી સૂચિઓ', false)
            ->assertSee('વ્યવસાય / સંપર્ક', false)
            ->assertSee('સરનામું અને પિનકોડ', false)
            ->assertSee('દિશા-નિર્દેશ', false)
            ->assertSee('NxTPerson ચકાસાયેલ', false)
            ->assertSee('જાહેર સૂચિ', false);
    }

    public function test_navigation_mega_menu_about_body_roles_options_and_loading_actions_are_localized(): void
    {
        $this->withSession(['locale' => 'hi'])->get('/')
            ->assertOk()
            ->assertSee('आईटी परामर्श और डिजिटल परिवर्तन', false)
            ->assertSee('एंटरप्राइज़ डिजिटलीकरण, प्रक्रिया स्वचालन और तकनीकी रणनीति', false)
            ->assertSee('NxTPerson एकीकृत पारिस्थितिकी तंत्र', false);

        $this->withSession(['locale' => 'gu'])->get('/about')
            ->assertOk()
            ->assertSee('આર્ટિફિશિયલ ઇન્ટેલિજન્સ, ટેક્નોલોજી', false)
            ->assertSee('અમારો સિદ્ધાંત — લોકો, નફો અને પૃથ્વી', false)
            ->assertSee('અમારા મૂળભૂત મૂલ્યો', false);

        $this->withSession(['locale' => 'hi'])->get('/services/food-packaging')
            ->assertOk()
            ->assertSee('थोक खरीद संबंधी पूछताछ', false)
            ->assertSee('क्विक सर्विस रेस्तरां (QSR)', false);

        $this->withSession(['locale' => 'gu'])->get('/services/food-packaging')
            ->assertOk()
            ->assertSee('જથ્થાબંધ ખરીદી અંગે પૂછપરછ', false);

        $this->withSession(['locale' => 'hi'])->get('/careers')
            ->assertOk()
            ->assertSee('सॉफ़्टवेयर और वेब डेवलपर्स', false)
            ->assertSee('data-loading-action="submitting"', false);

        $this->withSession(['locale' => 'gu'])->get('/partner-network')
            ->assertOk()
            ->assertSee('3PL લોજિસ્ટિક્સ અને વેરહાઉસિંગ', false)
            ->assertSee('data-loading-action="submitting"', false);

        $this->withSession(['locale' => 'hi'])->get('/contact')
            ->assertOk()
            ->assertSee('data-loading-action="submitting"', false);

        $this->withSession(['locale' => 'hi'])->get('/login')
            ->assertOk()
            ->assertSee('data-loading-action="signing_in"', false);
    }
}
