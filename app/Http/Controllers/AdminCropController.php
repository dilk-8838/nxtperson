<?php

namespace App\Http\Controllers;

use App\Models\AdminActionLog;
use App\Models\Crop;
use App\Support\Reject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Crops on the website and their market prices. Crops are hidden, never deleted, because lots and orders refer to them.
 */
class AdminCropController extends Controller
{
    public function index(): View
    {
        return view('pages.admin-crops', ['crops' => Crop::orderByDesc('is_active')->orderBy('en_name')->get()]);
    }

    public function create(): View
    {
        return view('pages.admin-crop-form', ['crop' => new Crop(['is_active' => true]), 'categories' => $this->categories()]);
    }

    public function edit(Crop $crop): View
    {
        return view('pages.admin-crop-form', ['crop' => $crop, 'categories' => $this->categories()]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Crop);
    }

    public function update(Request $request, Crop $crop): RedirectResponse
    {
        return $this->save($request, $crop);
    }

    public function price(Request $request, Crop $crop): RedirectResponse
    {
        $validated = $request->validate(['price' => ['required', ...self::priceRule()], 'price_unit' => $this->unitRule()]);
        $this->applyPrice($request, $crop, (float) $validated['price'], $validated['price_unit']);

        return redirect()->route('admin.crops.index')->with('success', "{$crop->en_name} is now {$crop->mandi_price}.");
    }

    private function save(Request $request, Crop $crop): RedirectResponse
    {
        $validated = $request->validate([
            'en_name' => ['required', 'string', 'max:100', 'regex:/[A-Za-z]/', Rule::unique('crops', 'en_name')->ignore($crop->id)],
            'hi_name' => ['nullable', 'string', 'max:100'],
            'gu_name' => ['nullable', 'string', 'max:100'],
            'botanical_name' => ['nullable', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:60'],
            'season' => ['required', 'string', 'max:60'],
            'optimal_temp' => ['nullable', 'string', 'max:60'],
            'badge' => ['nullable', 'string', 'max:40'],
            'mandi_yard' => ['nullable', 'string', 'max:100'],
            'pests' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['nullable', ...self::priceRule()],
            'price_unit' => $this->unitRule(),
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=400,min_height=250'],
        ]);

        $isNew = ! $crop->exists;
        if ($isNew) {
            $crop->slug = Str::slug($validated['en_name']);
            Reject::if(Crop::where('slug', $crop->slug)->exists(), 'en_name', 'A crop with this name already exists.');
        }

        $crop->fill([
            'en_name' => $validated['en_name'],
            'hi_name' => $validated['hi_name'] ?? $validated['en_name'],
            'gu_name' => $validated['gu_name'] ?? $validated['en_name'],
            'botanical_name' => $validated['botanical_name'] ?? null,
            'category' => $validated['category'],
            'season' => $validated['season'],
            'optimal_temp' => $validated['optimal_temp'] ?? 'Not specified',
            'badge' => $validated['badge'] ?? null,
            'mandi_yard' => $validated['mandi_yard'] ?? null,
            'pests' => array_values(array_filter(array_map('trim', explode(',', $validated['pests'] ?? '')))),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);
        if ($request->hasFile('photo')) {
            $crop->image_path = $this->storePhoto($request, $crop->slug);
        }

        DB::transaction(function () use ($request, $crop, $validated, $isNew): void {
            $changed = array_diff(array_keys($crop->getDirty()), ['slug']);
            $crop->save();
            if ($changed !== []) {
                AdminActionLog::record($request->user(), $isNew ? 'crop_added' : 'crop_changed', $crop, $isNew
                    ? "Added the crop {$crop->en_name}."
                    : "Changed {$crop->en_name}: ".implode(', ', array_map(fn (string $c): string => str_replace('_', ' ', $c), $changed)).'.');
            }
            if (isset($validated['price'])) {
                $this->applyPrice($request, $crop, (float) $validated['price'], $validated['price_unit']);
            }
        });

        return redirect()->route('admin.crops.index')->with('success', $isNew ? "{$crop->en_name} was added." : "{$crop->en_name} was saved.");
    }

    private function applyPrice(Request $request, Crop $crop, float $amount, string $unit): void
    {
        $before = $crop->priceParts();
        if ($before['amount'] === $amount && $before['unit'] === $unit) {
            return;
        }

        DB::transaction(function () use ($request, $crop, $amount, $unit): void {
            $old = $crop->mandi_price ?: 'no price';
            $crop->setPrice($amount, $unit);
            $crop->save();
            AdminActionLog::record($request->user(), 'crop_price_changed', $crop, "{$crop->en_name} price: {$old} to {$crop->mandi_price}.");
        });
    }

    private function storePhoto(Request $request, string $slug): string
    {
        $file = $request->file('photo');
        $name = $slug.'-'.Str::lower(Str::random(12)).'.'.$file->extension();
        $file->move(public_path('uploads/crops'), $name);

        return 'uploads/crops/'.$name;
    }

    /**
     * @return list<string>
     */
    private static function priceRule(): array
    {
        return ['numeric', 'min:0.01', 'max:10000000', 'decimal:0,2'];
    }

    /**
     * @return list<mixed>
     */
    private function unitRule(): array
    {
        return ['required', Rule::in(array_keys(Crop::PRICE_UNITS))];
    }

    private function categories(): \Illuminate\Support\Collection
    {
        return Crop::distinct()->orderBy('category')->pluck('category');
    }
}
