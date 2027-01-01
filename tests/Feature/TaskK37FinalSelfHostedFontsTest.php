<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class TaskK37FinalSelfHostedFontsTest extends TestCase
{
    public function test_layouts_have_no_external_google_fonts_references(): void
    {
        foreach ([
            resource_path('views/layouts/app.blade.php'),
            resource_path('views/layouts/farmer-app.blade.php'),
        ] as $layoutPath) {
            $contents = (string) file_get_contents($layoutPath);
            $this->assertStringNotContainsString('fonts.googleapis.com', $contents, "Google Fonts stylesheet remained in {$layoutPath}");
            $this->assertStringNotContainsString('fonts.gstatic.com', $contents, "Google Fonts preconnect remained in {$layoutPath}");
        }
    }

    public function test_self_hosted_woff2_assets_and_licenses_are_present_and_valid(): void
    {
        $expected = [
            'plus-jakarta-sans-latin-wght-normal.woff2' => 27704,
            'caveat-latin-wght-normal.woff2' => 73560,
            'noto-sans-gujarati-gujarati-wght-normal.woff2' => 109552,
            'noto-sans-devanagari-devanagari-wght-normal.woff2' => 116888,
        ];

        foreach ($expected as $file => $bytes) {
            $path = resource_path("fonts/{$file}");
            $this->assertFileExists($path);
            $this->assertSame($bytes, filesize($path), "Unexpected size for {$file}");
            $handle = fopen($path, 'rb');
            $this->assertNotFalse($handle);
            $magic = fread($handle, 4);
            fclose($handle);
            $this->assertSame('wOF2', $magic, "Invalid WOFF2 magic header in {$file}");
        }

        foreach ([
            'LICENSE-plus-jakarta-sans.txt',
            'LICENSE-caveat.txt',
            'LICENSE-noto-sans-gujarati.txt',
            'LICENSE-noto-sans-devanagari.txt',
        ] as $license) {
            $licPath = resource_path("fonts/licenses/{$license}");
            $this->assertFileExists($licPath);
            $this->assertStringContainsString('SIL OPEN FONT LICENSE', (string) file_get_contents($licPath));
        }
    }

    public function test_font_css_declares_swap_weights_and_inr_coverage(): void
    {
        $fontsCss = (string) file_get_contents(resource_path('css/fonts.css'));
        $appCss = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString("@import './fonts.css';", $appCss);
        $this->assertStringNotContainsString('Instrument Sans', $appCss);
        $this->assertStringContainsString('Noto Sans Devanagari', $appCss);
        $this->assertStringContainsString('Noto Sans Gujarati', $appCss);

        $this->assertSame(4, substr_count($fontsCss, 'font-display: swap;'));
        $this->assertStringContainsString('font-weight: 200 800;', $fontsCss);
        $this->assertStringContainsString('font-weight: 400 700;', $fontsCss);
        $this->assertStringContainsString('font-weight: 100 900;', $fontsCss);
        $this->assertStringContainsString('U+20B9', $fontsCss);
    }

    public function test_public_pages_render_without_google_fonts_links(): void
    {
        foreach (['/', '/about'] as $uri) {
            $response = $this->get($uri);
            $response->assertOk();
            $response->assertDontSee('fonts.googleapis.com', false);
            $response->assertDontSee('fonts.gstatic.com', false);
        }
    }
}
