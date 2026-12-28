<?php

namespace App\Services\Mandi;

use Illuminate\Database\Eloquent\Collection;

class UnavailableMandiPriceProvider implements MandiPriceServiceInterface
{
    public function getLatestPrices(?string $cropSlug = null, ?string $yardName = null): Collection
    {
        return new Collection();
    }

    public function search(string $query): Collection
    {
        return new Collection();
    }
}
