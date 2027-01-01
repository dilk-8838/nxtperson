<?php

namespace App\Models\Concerns;

trait NamesSeller
{
    public function getSellerDisplayName(): string
    {
        return match ($this->seller_type) {
            'supplier' => $this->supplierOrganization?->name,
            'fpo' => $this->fpoOrganization?->name,
            default => null,
        } ?? $this->sellerUser?->name ?? 'Direct Producer';
    }
}
