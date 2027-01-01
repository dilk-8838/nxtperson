<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class IconStyleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_switch_changes_the_style_and_both_styles_render_the_public_pages(): void
    {
        foreach (['illustrated' => true, 'classic' => false] as $style => $isIllustrated) {
            config(['icons.style' => $style]);
            foreach (['/', '/about', '/solutions', '/download-app', '/services/agriculture/farmer'] as $page) {
                $html = $this->get($page)->assertOk()->getContent();
                $this->assertSame($isIllustrated, str_contains($html, 'nxi-colour'), "{$style} {$page}");
            }
            $this->get('/about')->assertDontSee('about_story.')->assertDontSee('extra.about');
        }
    }

    public function test_every_icon_used_on_the_site_has_an_illustrated_shape(): void
    {
        $missing = [];
        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all('/<x-icon(?:-badge)?\s[^>]*?(?<![:\w])name="([\w-]+)"/', $file->getContents(), $used);
            $missing = [...$missing, ...array_diff($used[1], array_keys(config('icons.illustrated')))];
        }

        $this->assertSame([], array_values(array_unique($missing)));
    }

    public function test_small_and_light_icons_keep_the_text_colour(): void
    {
        config(['icons.style' => 'illustrated']);
        $this->assertStringContainsString('linearGradient', Blade::render('<x-icon name="leaf" class="w-6 h-6" />'));
        foreach (['w-4 h-4', 'w-6 h-6 text-white', 'w-6 h-6 text-emerald-300', 'w-6 h-6 nxi-plain'] as $class) {
            $this->assertStringContainsString('fill="currentColor"', Blade::render('<x-icon name="leaf" :class="$class" />', ['class' => $class]), $class);
        }
    }
}
