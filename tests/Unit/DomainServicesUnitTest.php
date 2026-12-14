<?php

namespace Tests\Unit;

use App\Models\GoodsReceiptNote;
use App\Models\InventoryLedgerEntry;
use App\Models\Invoice;
use App\Models\PurchaseOrderItem;
use App\Services\ProduceInventoryService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DomainServicesUnitTest extends TestCase
{
    public function test_to_canonical_kg_handles_all_supported_units_and_rejects_invalid_packages(): void
    {
        $svc = new ProduceInventoryService;

        $this->assertSame(12.5, $svc->toCanonicalKg(12.5, 'kg'));
        $this->assertSame(250.0, $svc->toCanonicalKg(2.5, 'quintal'));
        $this->assertSame(1500.0, $svc->toCanonicalKg(1.5, 'mt'));
        $this->assertSame(102.0, $svc->toCanonicalKg(4, 'bag', 25.5));

        $this->expectException(ValidationException::class);
        $svc->toCanonicalKg(5, 'bag', null);
    }

    public function test_parse_money_to_paise_avoids_float_drift(): void
    {
        $this->assertSame(1999, Invoice::parseMoneyToPaise('19.99'));
        $this->assertSame(10050, Invoice::parseMoneyToPaise(100.5));
        $this->assertSame(0, Invoice::parseMoneyToPaise('0.00'));
    }

    public function test_inventory_ledger_micro_unit_scaling_and_grn_state_helpers(): void
    {
        $this->assertSame(250000, InventoryLedgerEntry::toMicroUnits(25.0));

        $grn = new GoodsReceiptNote(['status' => GoodsReceiptNote::STATUS_FINALIZED]);
        $this->assertTrue($grn->isFinalized());
        $this->assertFalse($grn->isSuperseded());

        $sup = new GoodsReceiptNote(['status' => GoodsReceiptNote::STATUS_SUPERSEDED]);
        $this->assertFalse($sup->isFinalized());
        $this->assertTrue($sup->isSuperseded());

        $item = new PurchaseOrderItem(['ordered_quantity' => 10.0, 'dispatched_quantity' => 3.5]);
        $this->assertSame(6.5, $item->remainingDispatchableQuantity());
    }
}
