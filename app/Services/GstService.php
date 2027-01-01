<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Validation\ValidationException;

/**
 * Single source of GST classification and calculation, in integer paise (OD-FIN-006).
 */
class GstService
{
    public const SUPPLY_INTRA_STATE = 'intra';

    public const SUPPLY_INTER_STATE = 'inter';

    /**
     * Resolve a product's HSN code and rate: its own classification first, then its category default.
     *
     * @return array{hsn: string, rate_bps: int}|null Null when the product cannot be classified.
     */
    public function classify(Product $product): ?array
    {
        if ($product->hsn_code !== null && $product->gst_rate_bps !== null) {
            return ['hsn' => $product->hsn_code, 'rate_bps' => $product->gst_rate_bps];
        }

        return config('tax.categories')[$product->category_slug] ?? null;
    }

    /**
     * Calculate GST on a taxable value. CGST and SGST are each rounded half-up at half the rate so they always match.
     */
    public function taxPaise(int $taxablePaise, int $rateBps, ?string $supplyType): int
    {
        return $supplyType === self::SUPPLY_INTRA_STATE
            ? 2 * $this->roundHalfUp($taxablePaise * $rateBps, 20000)
            : $this->roundHalfUp($taxablePaise * $rateBps, 10000);
    }

    /**
     * Compare seller and buyer states. Null means a state is missing, so the split is not claimed.
     */
    public function supplyType(?string $sellerState, ?string $buyerState): ?string
    {
        $seller = mb_strtolower(trim((string) $sellerState));
        $buyer = mb_strtolower(trim((string) $buyerState));
        if ($seller === '' || $buyer === '') {
            return null;
        }

        return $seller === $buyer ? self::SUPPLY_INTRA_STATE : self::SUPPLY_INTER_STATE;
    }

    public function transactionsAllowed(): bool
    {
        return ! app()->isProduction()
            || (config('tax.approved') && trim((string) config('tax.approval_reference')) !== '');
    }

    /**
     * Keep taxable transactions out of production until approved tax rules are recorded.
     */
    public function assertTransactionsAllowed(string $errorKey): void
    {
        if (! $this->transactionsAllowed()) {
            throw ValidationException::withMessages([$errorKey => [__('messages.farmer_app.tax_rules_pending')]]);
        }
    }

    public static function formatPaise(int $paise): string
    {
        return sprintf('%s%d.%02d', $paise < 0 ? '-' : '', intdiv(abs($paise), 100), abs($paise) % 100);
    }

    private function roundHalfUp(int $numerator, int $denominator): int
    {
        return intdiv(2 * $numerator + $denominator, 2 * $denominator);
    }
}
