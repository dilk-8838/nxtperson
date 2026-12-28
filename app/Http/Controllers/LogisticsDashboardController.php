<?php

namespace App\Http\Controllers;

use App\Models\LogisticsOrganization;
use App\Models\Shipment;
use App\Services\Dashboard\LogisticsMetricsProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogisticsDashboardController extends Controller
{
    public function index(Request $request, LogisticsMetricsProvider $provider): View|RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $authorizedOrgs = $provider->authorizedOrganizationsFor($user);

        if ($authorizedOrgs->isEmpty()) {
            return redirect()->route('enterprise.index')
                ->with('warning', 'No active logistics organization membership found for your account.');
        }

        $requestedOrgId = $request->query('org');
        if ($requestedOrgId !== null && $requestedOrgId !== '') {
            $organization = $authorizedOrgs->firstWhere('id', (int) $requestedOrgId);
            if (! $organization) {
                abort(403, 'Unauthorized to access the requested logistics organization.');
            }
        } else {
            $organization = $authorizedOrgs->first();
        }

        $this->authorize('view', $organization);
        $organization->load(['members.user']);

        $dashboard = $provider->viewData($organization, $user, $request);

        return view('pages.logistics.dashboard', compact('organization', 'dashboard'));
    }

    /**
     * Authorized, org-scoped, formula-safe CSV export of logistics shipments.
     * Excludes freight billing, commissions, or revenue (NOT CA APPROVED).
     */
    public function export(LogisticsOrganization $organization): StreamedResponse
    {
        $this->authorize('view', $organization);

        $safeCell = static function (mixed $value): string {
            $str = (string) ($value ?? '');
            $trimmed = ltrim($str);
            if ($str !== '' && (in_array($str[0], ["\t", "\r", "\n"], true) || ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)))) {
                return "'".$str;
            }

            return $str;
        };

        $filename = sprintf('logistics-%s-shipments-%s.csv', Str::slug($organization->slug ?: $organization->name), now()->format('Ymd'));

        return response()->streamDownload(function () use ($organization, $safeCell): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, ['Shipment #', 'PO #', 'Destination Warehouse', 'Transporter', 'Vehicle #', 'Driver', 'Status', 'Evidence Attached', 'Dispatched At', 'Arrived At', 'Delivered At']);
            Shipment::query()
                ->with(['purchaseOrder:id,po_number', 'warehouse:id,code'])
                ->where('logistics_organization_id', $organization->id)
                ->orderByDesc('id')
                ->chunk(200, function ($rows) use ($out, $safeCell): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            $safeCell($row->shipment_number),
                            $safeCell($row->purchaseOrder?->po_number ?? ''),
                            $safeCell($row->warehouse?->code ?? ''),
                            $safeCell($row->transporter_name),
                            $safeCell($row->vehicle_number),
                            $safeCell($row->driver_name),
                            $safeCell($row->status),
                            $row->delivery_evidence_path ? 'yes' : 'no',
                            $safeCell($row->dispatched_at?->toIso8601String() ?? ''),
                            $safeCell($row->arrived_at?->toIso8601String() ?? ''),
                            $safeCell($row->delivered_at?->toIso8601String() ?? ''),
                        ]);
                    }
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
