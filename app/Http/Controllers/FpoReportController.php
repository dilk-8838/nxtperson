<?php

namespace App\Http\Controllers;

use App\Models\FpoGateEntry;
use Illuminate\View\View;

class FpoReportController extends Controller
{
    /**
     * Full report of one gate entry.
     */
    public function show(FpoGateEntry $entry): View
    {
        return $this->report($entry, 'pages.fpo-gate-entry-report');
    }

    /**
     * Same report laid out for paper; the browser's print dialog also saves it as a PDF.
     */
    public function printView(FpoGateEntry $entry): View
    {
        return $this->report($entry, 'pages.fpo-gate-entry-print');
    }

    private function report(FpoGateEntry $entry, string $view): View
    {
        $this->authorize('exportReport', $entry);

        $entry->load([
            'fpoOrganization', 'farmer', 'creator', 'purchaseOrder', 'sourceProduceLot', 'collectiveListing',
            'items.produceLot', 'items.weightments', 'items.samples.qualityTests', 'items.approvals',
            'weightments.originalWeightment', 'weightments.resolver', 'weightments.creator',
            'samples.qualityTests.tester', 'samples.collector', 'approvals.approver', 'inventoryPostings.poster',
            'gateExits.authorizer', 'exceptions.creator', 'exceptions.resolver', 'auditLogs.actor',
        ]);

        return view($view, [
            'entry' => $entry,
            'reportNumber' => 'REP-'.date('Ymd').'-'.str_pad((string) $entry->id, 5, '0', STR_PAD_LEFT),
            'generatedAt' => now(),
        ]);
    }
}
