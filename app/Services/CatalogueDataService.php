<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Schema;

class CatalogueDataService
{
    /**
     * Build the single shared structured catalogue dataset used by both
     * the web directory (/products-catalogue) and the downloadable PDF.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getVerticals(?string $search = null, ?string $verticalFilter = null, ?string $categoryFilter = null): array
    {
        $agriItems = $this->getAgriculturalProducts($search, $categoryFilter);

        $itItems = $this->filterItems([
            [
                'name' => 'CCTV Surveillance Systems',
                'category' => 'Surveillance',
                'description' => 'IP cameras, NVR recording units, and perimeter monitoring setups for commercial facilities.',
                'url' => route('products.it').'#cctv',
            ],
            [
                'name' => 'Enterprise POS Terminals',
                'category' => 'Point of Sale',
                'description' => 'Touch billing terminals, barcode scanners, and receipt printing hardware for retail operations.',
                'url' => route('products.it').'#pos',
            ],
            [
                'name' => 'Firewall & Network Security',
                'category' => 'Network Security',
                'description' => 'Network gateway appliances and access controls for office and branch connectivity.',
                'url' => route('products.it').'#firewall',
            ],
            [
                'name' => 'Commercial LED Screens & Displays',
                'category' => 'Displays',
                'description' => 'Digital signage, indoor/outdoor display panels, and commercial presentation screens.',
                'url' => route('products.it').'#led',
            ],
        ], $search, $categoryFilter);

        $packagingItems = $this->filterItems([
            [
                'name' => 'Bagasse Tableware (Bowls, Plates, Meal Trays)',
                'category' => 'Bagasse Tableware',
                'description' => 'Sugarcane-fibre tableware formats for takeaway, catering, and institutional meal service.',
                'url' => route('products.food-packaging').'#bagasse',
            ],
            [
                'name' => 'Paper Food Packaging (Cups, Wrap, Bowls)',
                'category' => 'Paper Packaging',
                'description' => 'Paper cups, food wrapping paper, bowls, and takeaway service formats.',
                'url' => route('products.food-packaging').'#paper',
            ],
            [
                'name' => 'Aluminium Foil Containers & Rolls',
                'category' => 'Aluminium Foil',
                'description' => 'Foil containers with lids, commercial foil rolls, and silver plates/bowls.',
                'url' => route('products.food-packaging').'#aluminium',
            ],
            [
                'name' => 'Commercial Disposable Products',
                'category' => 'Commercial Disposables',
                'description' => 'Hinged containers, cups, cutlery, and food-service disposables for commercial kitchens.',
                'url' => route('products.food-packaging').'#plastic',
            ],
        ], $search, $categoryFilter);

        $verticals = [
            [
                'key' => 'it',
                'title' => 'IT & Technology Service',
                'subtitle' => 'Commercial hardware, surveillance, POS, networking, and display systems.',
                'accent' => 'blue',
                'hex' => '#1d4ed8',
                'overview_url' => route('products.it'),
                'overview_label' => 'View IT Products Page',
                'items' => $itItems,
            ],
            [
                'key' => 'agriculture',
                'title' => 'Agriculture & Agritech',
                'subtitle' => 'Database-backed input listings and farm supply categories.',
                'accent' => 'green',
                'hex' => '#00875a',
                'overview_url' => route('products.index'),
                'overview_label' => 'View All Agricultural Inputs',
                'items' => $agriItems,
            ],
            [
                'key' => 'packaging',
                'title' => 'Packaging & Paper Products',
                'subtitle' => 'Bagasse, paper, aluminium foil, and commercial disposable packaging formats.',
                'accent' => 'orange',
                'hex' => '#ea580c',
                'overview_url' => route('products.food-packaging'),
                'overview_label' => 'View Packaging Products Page',
                'items' => $packagingItems,
            ],
        ];

        if ($verticalFilter && in_array($verticalFilter, ['agriculture', 'it', 'packaging'], true)) {
            $verticals = array_values(array_filter(
                $verticals,
                fn (array $v): bool => $v['key'] === $verticalFilter
            ));
        }

        return $verticals;
    }

    /**
     * @return array<int, string>
     */
    public function getAvailableCategories(): array
    {
        $categories = [];
        foreach ($this->getVerticals() as $vertical) {
            foreach ($vertical['items'] as $item) {
                $cat = trim((string) ($item['category'] ?? ''));
                if ($cat !== '') {
                    $categories[$cat] = $cat;
                }
            }
        }
        ksort($categories);

        return array_values($categories);
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    protected function getAgriculturalProducts(?string $search, ?string $categoryFilter): array
    {
        if (! Schema::hasTable('products')) {
            return [];
        }

        $query = Product::with('category')->where('is_active', true)->orderBy('name');

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('brand_name', 'like', "%{$term}%");
            });
        }

        if ($categoryFilter !== null && trim($categoryFilter) !== '') {
            $catTerm = trim($categoryFilter);
            $query->whereHas('category', fn ($q) => $q->where('name', $catTerm));
        }

        return $query->limit(24)->get()->map(fn (Product $p): array => [
            'name' => (string) $p->name,
            'category' => (string) ($p->category?->name ?? 'Agricultural Inputs'),
            'description' => (string) ($p->description ?: 'Agricultural input product listed in the NxtPerson catalog.'),
            'spec' => $p->package_size ? (string) $p->package_size : null,
            'brand' => $p->brand_name ? (string) $p->brand_name : null,
            'url' => route('products.show', $p->slug),
        ])->all();
    }

    /**
     * @param  array<int, array<string, string>>  $items
     * @return array<int, array<string, string>>
     */
    protected function filterItems(array $items, ?string $search, ?string $categoryFilter): array
    {
        return array_values(array_filter($items, function (array $item) use ($search, $categoryFilter): bool {
            if ($categoryFilter !== null && trim($categoryFilter) !== '' && strcasecmp($item['category'], trim($categoryFilter)) !== 0) {
                return false;
            }
            if ($search !== null && trim($search) !== '') {
                $haystack = strtolower($item['name'].' '.$item['category'].' '.$item['description']);

                return str_contains($haystack, strtolower(trim($search)));
            }

            return true;
        }));
    }
}
