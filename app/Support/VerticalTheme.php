<?php

namespace App\Support;

use Illuminate\Http\Request;

class VerticalTheme
{
    public const CORPORATE = 'corporate';

    public const AGRICULTURE = 'agriculture';

    public const TECHNOLOGY = 'technology';

    public const PACKAGING = 'packaging';

    /**
     * @var array<string, array{key: string, label: string, theme_color: string, short_label: string}>
     */
    private const META = [
        self::CORPORATE => [
            'key' => self::CORPORATE,
            'label' => 'NxtPerson Corporate',
            'short_label' => 'Corporate',
            'theme_color' => '#071f37',
        ],
        self::AGRICULTURE => [
            'key' => self::AGRICULTURE,
            'label' => 'Agriculture & AgriTech',
            'short_label' => 'Agriculture',
            'theme_color' => '#14532d',
        ],
        self::TECHNOLOGY => [
            'key' => self::TECHNOLOGY,
            'label' => 'IT & Technology Services',
            'short_label' => 'Technology',
            'theme_color' => '#071426',
        ],
        self::PACKAGING => [
            'key' => self::PACKAGING,
            'label' => 'Food Packaging & Disposable',
            'short_label' => 'Packaging',
            'theme_color' => '#292524',
        ],
    ];

    /**
     * Resolve the active vertical theme for the given request and optional explicit override.
     */
    public static function resolve(?Request $request = null, ?string $override = null): string
    {
        $normalized = $override !== null ? strtolower(trim($override)) : '';
        if (array_key_exists($normalized, self::META)) {
            return $normalized;
        }

        if ($request === null) {
            return self::CORPORATE;
        }

        // IT & Technology routes
        if ($request->routeIs(
            'services.it-technology',
            'products.it',
            'products.it.*',
            'solutions.it*',
        ) || $request->is(
            'services/it-technology*',
            'products/it*',
        )) {
            return self::TECHNOLOGY;
        }

        // Food Packaging routes
        if ($request->routeIs(
            'services.food-packaging',
            'products.food-packaging',
            'products.food-packaging.*',
        ) || $request->is(
            'services/food-packaging*',
            'products/food-packaging*',
        )) {
            return self::PACKAGING;
        }

        // Agriculture & AgriTech routes
        if ($request->routeIs(
            'services.agriculture',
            'services.agriculture.*',
            'marketplace.*',
            'crops.*',
            'soil.*',
            'advisory.*',
            'weather.*',
            'mandi.*',
            'satellite.*',
            'distributors.*',
            'suppliers.*',
            'fpo.*',
            'solutions.quality-grading',
            'solutions.precision-agri',
            'solutions.digital-farmer',
            'solutions.value-chain',
            'farmer.*',
        ) || $request->is(
            'services/agriculture*',
            'marketplace*',
            'crops*',
            'soil*',
            'advisory*',
            'weather*',
            'mandi*',
            'satellite*',
            'distributors*',
            'suppliers*',
            'fpo*',
            'solutions/*',
            'farmer/*',
        )) {
            return self::AGRICULTURE;
        }

        return self::CORPORATE;
    }

    /**
     * @return array{key: string, label: string, theme_color: string, short_label: string}
     */
    public static function meta(string $theme): array
    {
        return self::META[$theme] ?? self::META[self::CORPORATE];
    }

    /**
     * Map an operational dashboard context to its appropriate visual theme.
     */
    public static function forDashboardContext(?string $context): string
    {
        return match (strtolower(trim((string) $context))) {
            'farmer', 'fpo', 'supplier' => self::AGRICULTURE,
            default => self::CORPORATE,
        };
    }
}
