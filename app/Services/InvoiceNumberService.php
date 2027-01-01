<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * GST invoice numbers (CGST Rule 46(b)): one consecutive series per seller and financial year, at most 16 characters.
 */
class InvoiceNumberService
{
    /**
     * Take the seller's next number. Call inside the transaction that creates the invoice: if that fails, the number is released.
     *
     * @return array{seller_key: string, invoice_number: string}
     */
    public function next(PurchaseOrder $order, Carbon $issuedOn): array
    {
        throw_if(DB::transactionLevel() === 0, LogicException::class, 'Invoice numbers must be allocated inside the invoice transaction.');

        $sellerKey = match (true) {
            $order->supplier_organization_id !== null => "supplier:{$order->supplier_organization_id}",
            $order->fpo_organization_id !== null => "fpo:{$order->fpo_organization_id}",
            default => "user:{$order->seller_user_id}",
        };
        $startYear = $issuedOn->month >= 4 ? $issuedOn->year : $issuedOn->year - 1;
        $series = ['seller_key' => $sellerKey, 'financial_year' => sprintf('%02d-%02d', $startYear % 100, ($startYear + 1) % 100)];

        DB::table('invoice_sequences')->insertOrIgnore($series + ['last_number' => 0]);
        DB::table('invoice_sequences')->where($series)->increment('last_number');
        $number = sprintf('INV/%s/%05d', $series['financial_year'], DB::table('invoice_sequences')->where($series)->value('last_number'));
        throw_if(strlen($number) > 16, LogicException::class, 'This seller has used every invoice number available for the financial year.');

        return ['seller_key' => $sellerKey, 'invoice_number' => $number];
    }
}
