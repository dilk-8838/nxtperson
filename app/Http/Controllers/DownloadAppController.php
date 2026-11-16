<?php

namespace App\Http\Controllers;

use App\Services\QrCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Throwable;

class DownloadAppController extends Controller
{
    public function __construct(
        protected QrCodeService $qrCodeService
    ) {}

    /**
     * Validate and sanitize APK download URL.
     * Permits HTTPS URLs or strictly confined local public APK paths.
     * Prevents open redirects, javascript: injection, data: URIs, traversal, and directory escapes.
     */
    protected function sanitizeApkUrl(?string $url): ?string
    {
        if (empty($url) || ! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);

        // Check for local relative APK path (e.g., /storage/downloads/nxtperson-v1.2.0.apk)
        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            $decoded = rawurldecode($trimmed);
            while ($decoded !== rawurldecode($decoded)) {
                $decoded = rawurldecode($decoded);
            }

            if (str_contains($decoded, '..') || str_contains($decoded, '\\') || str_contains($trimmed, '..') || str_contains($trimmed, '\\')) {
                return null;
            }

            // Confine strictly to approved public downloads directories and .apk extension
            if (! preg_match('/^\/(storage\/downloads|downloads)\/[a-zA-Z0-9_\-\.]+\.apk$/i', $decoded)) {
                return null;
            }

            return $trimmed;
        }

        return $this->sanitizeExternalUrl($trimmed, ['https']);
    }

    /**
     * Validate and sanitize external download / distribution URLs.
     * Prevents open redirects, javascript: injection, data: URIs, protocol-relative URLs, and unencrypted HTTP.
     */
    protected function sanitizeExternalUrl(?string $url, array $allowedSchemes = ['https']): ?string
    {
        if (empty($url) || ! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);

        // Reject protocol-relative URLs
        if (str_starts_with($trimmed, '//')) {
            return null;
        }

        $parsed = parse_url($trimmed);
        if (! $parsed || ! isset($parsed['scheme']) || ! isset($parsed['host'])) {
            return null;
        }

        $scheme = strtolower($parsed['scheme']);
        if (! in_array($scheme, $allowedSchemes, true)) {
            return null;
        }

        // Host validation
        $host = strtolower($parsed['host']);
        if (empty($host) || preg_match('/[\s\/\\\]/', $host)) {
            return null;
        }

        // Filter out dangerous control characters or embedded newlines
        if (preg_match('/[\x00-\x1F\x7F]/', $trimmed)) {
            return null;
        }

        return $trimmed;
    }

    /**
     * Validate target URL for QR code generation.
     */
    protected function sanitizeQrTargetUrl(?string $url): ?string
    {
        if (empty($url) || ! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            if (str_contains($trimmed, '..') || str_contains($trimmed, '\\')) {
                return null;
            }

            return $trimmed;
        }

        return $this->sanitizeExternalUrl($trimmed, ['https', 'http']);
    }

    /**
     * Display the Download Our App landing page.
     */
    public function index(Request $request): View
    {
        $rawConfig = config('download', []);

        // Sanitize all distribution URLs
        $config = $rawConfig;
        $config['android']['apk_url'] = $this->sanitizeApkUrl($rawConfig['android']['apk_url'] ?? null);
        $config['android']['play_store_url'] = $this->sanitizeExternalUrl($rawConfig['android']['play_store_url'] ?? null);
        $config['ios']['app_store_url'] = $this->sanitizeExternalUrl($rawConfig['ios']['app_store_url'] ?? null);

        // Resolve and validate target URL for the QR code
        $rawQrUrl = $rawConfig['qr']['target_url'] ?? route('download-app');
        $validatedQrUrl = $this->sanitizeQrTargetUrl($rawQrUrl);

        if (! $validatedQrUrl || strlen($validatedQrUrl) > 106) {
            $validatedQrUrl = route('download-app');
        }

        $qrTargetUrl = $validatedQrUrl;

        // Generate ISO-18004 compliant SVG QR Code with error handling
        try {
            $qrSvg = $this->qrCodeService->generateSvg($qrTargetUrl, 220, '#0c365b', '#ffffff');
        } catch (Throwable $e) {
            // Safe fallback to canonical route
            $qrTargetUrl = route('download-app');
            $qrSvg = $this->qrCodeService->generateSvg($qrTargetUrl, 220, '#0c365b', '#ffffff');
        }

        // Platform features reflecting existing capabilities
        $features = [
            [
                'title' => 'Browse Agricultural Products',
                'description' => 'Discover verified seeds, organic fertilizers, pesticides, and modern machinery from certified Gujarat input manufacturers and agro-distributors.',
                'icon' => 'store',
                'tag' => 'Agri Shop',
                'color' => 'emerald',
            ],
            [
                'title' => 'Buy & Sell Farm-Gate Produce',
                'description' => 'List harvest lots with photo AI grading, receive transparent APMC benchmark pricing, and sell directly to verified wholesale buyers.',
                'icon' => 'crop',
                'tag' => 'Marketplace',
                'color' => 'blue',
            ],
            [
                'title' => 'Track Orders & Escrow Payments',
                'description' => 'Full end-to-end commercial transparency with dispatch milestones, weighbridge records, delivery inspection, and secure escrow settlement.',
                'icon' => 'box',
                'tag' => 'Orders & Escrow',
                'color' => 'navy',
            ],
            [
                'title' => 'Real-Time APMC Mandi Rates',
                'description' => 'Live daily commodity benchmarks across Saurashtra and Gujarat APMCs (Rajkot, Gondal, Unjha, Deesa) with historical price curves.',
                'icon' => 'bar-chart',
                'tag' => 'Mandi Benchmarks',
                'color' => 'amber',
            ],
            [
                'title' => 'Expert Agronomic Advisory',
                'description' => 'Visual leaf disease diagnosis, personalized crop schedules for cotton, banana, and potato, plus direct consultations with senior agronomists.',
                'icon' => 'leaf',
                'tag' => 'AI Diagnostics',
                'color' => 'teal',
            ],
            [
                'title' => 'Multi-Stakeholder Account Hub',
                'description' => 'Dedicated dashboards customized for farmers, input suppliers, FPO cooperatives, and institutional buyers under a single unified platform.',
                'icon' => 'building',
                'tag' => 'Account Hub',
                'color' => 'purple',
            ],
        ];

        // Frequently Asked Questions
        $faqs = [
            [
                'q' => 'Is NxtPerson free to download and use?',
                'a' => 'Yes, accessing the NxtPerson application, browsing produce listings, checking live APMC mandi prices, and using crop advisory guides is completely free. Commercial wholesale trading only involves agreed purchase contracts with no hidden software download fees.',
            ],
            [
                'q' => 'Can I use NxtPerson without installing the app?',
                'a' => 'Absolutely. The full NxtPerson platform is accessible from any standard web browser on your phone, tablet, or desktop computer. Installing the app as a Progressive Web App (PWA) gives you a convenient home screen icon, faster loading, and full-screen display.',
            ],
            [
                'q' => 'How do I install NxtPerson on Android?',
                'a' => 'Open nxtperson.com in Google Chrome on your Android device. Tap the "Install Web App" button on this page, or open Chrome\'s menu (three dots) and tap "Add to Home screen" or "Install app". The app will appear on your home screen with zero storage bloat.',
            ],
            [
                'q' => 'How do I add NxtPerson to my iPhone home screen?',
                'a' => 'Open nxtperson.com in Safari on your iPhone or iPad. Tap the Share icon (square with arrow pointing up) at the bottom toolbar, scroll down, and select "Add to Home Screen". Tap "Add" in the top right to complete installation.',
            ],
            [
                'q' => 'Will I receive notifications through the mobile app?',
                'a' => 'Yes. When you allow browser notifications, NxtPerson delivers real-time updates regarding order confirmations, dispatch milestones, buyer lot reservations, and mandi price alerts directly to your device.',
            ],
            [
                'q' => 'Is an active internet connection required?',
                'a' => 'An active internet connection is required for real-time market updates, live orders, and advisory ticket submissions. However, previously loaded guides, farm records, and platform navigation are cached via our service worker for offline viewing.',
            ],
        ];

        return view('pages.download-app', compact('config', 'qrTargetUrl', 'qrSvg', 'features', 'faqs'));
    }
}
