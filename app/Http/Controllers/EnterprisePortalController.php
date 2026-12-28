<?php

namespace App\Http\Controllers;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\GoodsReceiptNote;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\LogisticsMember;
use App\Models\LogisticsOrganization;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Services\Dashboard\WarehouseMetricsProvider;
use App\Services\InventoryLedgerService;
use App\Services\OrganizationMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EnterprisePortalController extends Controller
{
    public function index(): View
    {
        $user = Auth::user() ?? abort(401);

        $buyerOrgs = $user->buyerOrganizations()->wherePivot('status', 'active')->get();
        $logisticsOrgs = $user->logisticsOrganizations()->wherePivot('status', 'active')->get();
        $warehouses = $user->associatedWarehouses()->wherePivot('status', 'active')->get();

        $ownedOrOperatedWarehouses = Warehouse::whereIn('owner_buyer_org_id', $buyerOrgs->pluck('id'))
            ->orWhereIn('operator_buyer_org_id', $buyerOrgs->pluck('id'))
            ->orWhereIn('owner_logistics_org_id', $logisticsOrgs->pluck('id'))
            ->orWhereIn('operator_logistics_org_id', $logisticsOrgs->pluck('id'))
            ->get();

        $allWarehouses = $warehouses->merge($ownedOrOperatedWarehouses)->unique('id');

        return view('pages.enterprise.organizations', compact('user', 'buyerOrgs', 'logisticsOrgs', 'allWarehouses'));
    }

    public function storeBuyerOrg(Request $request, OrganizationMembershipService $service): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:100', 'unique:buyer_organizations,registration_number'],
            'gst_number' => ['nullable', 'string', 'max:15', 'unique:buyer_organizations,gst_number'],
            'buyer_type' => ['required', 'string', 'max:50'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:20'],
            'operating_address' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
        ]);

        $org = $service->createBuyerOrganizationWithOwner($validated, $user);

        return redirect()->route('enterprise.index')->with('success', "Buyer Organization '{$org->name}' created.");
    }

    public function storeLogisticsOrg(Request $request, OrganizationMembershipService $service): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:100', 'unique:logistics_organizations,registration_number'],
            'gst_number' => ['nullable', 'string', 'max:15', 'unique:logistics_organizations,gst_number'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:20'],
            'operating_address' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
        ]);

        $org = $service->createLogisticsOrganizationWithOwner($validated, $user);

        return redirect()->route('enterprise.index')->with('success', "Logistics Organization '{$org->name}' created.");
    }

    public function storeWarehouse(Request $request): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'owner_type' => ['required', 'in:buyer,logistics'],
            'owner_id' => ['required', 'integer'],
            'operator_type' => ['required', 'in:buyer,logistics'],
            'operator_id' => ['required', 'integer'],
            'address' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:100'],
            'total_capacity_kg' => ['nullable', 'numeric', 'min:1'],
        ]);

        if ($validated['owner_type'] === 'buyer') {
            $ownerOrg = BuyerOrganization::findOrFail($validated['owner_id']);
            $this->authorize('update', $ownerOrg);
        } else {
            $ownerOrg = LogisticsOrganization::findOrFail($validated['owner_id']);
            $this->authorize('update', $ownerOrg);
        }

        if ($ownerOrg->status !== 'active') {
            throw ValidationException::withMessages([
                'owner_id' => ['Owner organization must be active before creating a warehouse.'],
            ]);
        }

        if ($validated['operator_type'] === 'buyer') {
            $operatorOrg = BuyerOrganization::findOrFail($validated['operator_id']);
            $this->authorize('update', $operatorOrg);
        } else {
            $operatorOrg = LogisticsOrganization::findOrFail($validated['operator_id']);
            $this->authorize('update', $operatorOrg);
        }

        if ($operatorOrg->status !== 'active') {
            throw ValidationException::withMessages([
                'operator_id' => ['Operator organization must be active to operate a warehouse.'],
            ]);
        }

        $warehouse = Warehouse::create([
            'code' => 'WH-'.Str::upper(Str::random(6)),
            'name' => $validated['name'],
            'owner_buyer_org_id' => $validated['owner_type'] === 'buyer' ? $validated['owner_id'] : null,
            'owner_logistics_org_id' => $validated['owner_type'] === 'logistics' ? $validated['owner_id'] : null,
            'operator_buyer_org_id' => $validated['operator_type'] === 'buyer' ? $validated['operator_id'] : null,
            'operator_logistics_org_id' => $validated['operator_type'] === 'logistics' ? $validated['operator_id'] : null,
            'address' => $validated['address'],
            'district' => $validated['district'],
            'total_capacity_kg' => $validated['total_capacity_kg'] ?? null,
        ]);

        return redirect()->route('enterprise.warehouses.show', $warehouse->id)
            ->with('success', "Warehouse '{$warehouse->name}' ({$warehouse->code}) created.");
    }

    public function showWarehouse(Request $request, Warehouse $warehouse, WarehouseMetricsProvider $metricsProvider): View
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('view', $warehouse);

        $warehouse->load([
            'compartments.parent',
            'staffMemberships.user',
            'ownerBuyerOrganization',
            'ownerLogisticsOrganization',
            'operatorBuyerOrganization',
            'operatorLogisticsOrganization',
        ]);

        $balances = InventoryLotBalance::with(['compartment', 'produceLot'])
            ->where('warehouse_id', $warehouse->id)
            ->where('balance_micro_units', '>', 0)
            ->get();

        $dashboard = $metricsProvider->viewData($warehouse, $user, $request);

        return view('pages.enterprise.warehouse-show', compact('warehouse', 'balances', 'dashboard'));
    }

    /**
     * Authorized, facility-scoped, formula-safe CSV operational export (DASH-F018).
     * Excludes financial valuation and accounting columns (NOT CA APPROVED).
     */
    public function exportWarehouseReport(Request $request, Warehouse $warehouse): StreamedResponse
    {
        $this->authorize('view', $warehouse);

        $type = (string) $request->query('type', 'balances');
        $allowed = ['balances', 'ledger', 'grns', 'shipments'];
        if (! in_array($type, $allowed, true)) {
            abort(422, 'Unsupported export report type.');
        }

        $safeCell = static function (mixed $value): string {
            $str = (string) ($value ?? '');
            $trimmed = ltrim($str);
            if ($str !== '' && (in_array($str[0], ["\t", "\r", "\n"], true) || ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)))) {
                return "'".$str;
            }

            return $str;
        };

        $filename = sprintf('warehouse-%s-%s-%s.csv', Str::slug($warehouse->code), $type, now()->format('Ymd'));

        return response()->streamDownload(function () use ($warehouse, $type, $safeCell): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            if ($type === 'balances') {
                fputcsv($out, ['Warehouse', 'Compartment', 'Lot #', 'Commodity', 'Grade', 'Quantity', 'Unit', 'Quarantined']);
                InventoryLotBalance::query()
                    ->with(['compartment:id,code', 'produceLot:id,lot_number'])
                    ->where('warehouse_id', $warehouse->id)
                    ->where('balance_micro_units', '>', 0)
                    ->orderByDesc('id')
                    ->chunk(200, function ($rows) use ($out, $warehouse, $safeCell): void {
                        foreach ($rows as $row) {
                            fputcsv($out, [
                                $safeCell($warehouse->code),
                                $safeCell($row->compartment?->code ?? ''),
                                $safeCell($row->produceLot?->lot_number ?? ''),
                                $safeCell($row->commodity_name),
                                $safeCell($row->assigned_grade),
                                number_format($row->balanceDecimal(), 4, '.', ''),
                                $safeCell($row->canonical_unit),
                                $row->is_quarantined ? 'yes' : 'no',
                            ]);
                        }
                    });
            } elseif ($type === 'ledger') {
                fputcsv($out, ['Transaction #', 'Entry Type', 'Account', 'Commodity', 'Compartment', 'Quantity', 'Unit', 'Recorded At']);
                InventoryLedgerEntry::query()
                    ->with(['compartment:id,code'])
                    ->where('warehouse_id', $warehouse->id)
                    ->orderByDesc('id')
                    ->chunk(200, function ($rows) use ($out, $safeCell): void {
                        foreach ($rows as $row) {
                            fputcsv($out, [
                                $safeCell($row->transaction_number),
                                $safeCell($row->entry_type),
                                $safeCell($row->account_type),
                                $safeCell($row->commodity_name),
                                $safeCell($row->compartment?->code ?? ''),
                                number_format(InventoryLedgerEntry::fromMicroUnits((int) $row->quantity_micro_units), 4, '.', ''),
                                $safeCell($row->canonical_unit),
                                $safeCell($row->created_at?->toIso8601String() ?? ''),
                            ]);
                        }
                    });
            } elseif ($type === 'grns') {
                fputcsv($out, ['GRN #', 'PO #', 'Shipment #', 'Physical Status', 'Commercial Status', 'Finalized At']);
                GoodsReceiptNote::query()
                    ->with(['purchaseOrder:id,po_number', 'shipment:id,shipment_number'])
                    ->where('warehouse_id', $warehouse->id)
                    ->orderByDesc('id')
                    ->chunk(200, function ($rows) use ($out, $safeCell): void {
                        foreach ($rows as $row) {
                            fputcsv($out, [
                                $safeCell($row->grn_number),
                                $safeCell($row->purchaseOrder?->po_number ?? ''),
                                $safeCell($row->shipment?->shipment_number ?? ''),
                                $safeCell($row->status),
                                $safeCell($row->commercial_status),
                                $safeCell($row->finalized_at?->toIso8601String() ?? ''),
                            ]);
                        }
                    });
            } else {
                fputcsv($out, ['Shipment #', 'PO #', 'Transporter', 'Vehicle', 'Status', 'Dispatched At', 'Arrived At', 'Delivered At']);
                Shipment::query()
                    ->with(['purchaseOrder:id,po_number'])
                    ->where('warehouse_id', $warehouse->id)
                    ->orderByDesc('id')
                    ->chunk(200, function ($rows) use ($out, $safeCell): void {
                        foreach ($rows as $row) {
                            fputcsv($out, [
                                $safeCell($row->shipment_number),
                                $safeCell($row->purchaseOrder?->po_number ?? ''),
                                $safeCell($row->transporter_name),
                                $safeCell($row->vehicle_number),
                                $safeCell($row->status),
                                $safeCell($row->dispatched_at?->toIso8601String() ?? ''),
                                $safeCell($row->arrived_at?->toIso8601String() ?? ''),
                                $safeCell($row->delivered_at?->toIso8601String() ?? ''),
                            ]);
                        }
                    });
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storeCompartment(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $this->authorize('manageStaff', $warehouse);

        $validated = $request->validate([
            'parent_id' => ['nullable', Rule::exists('warehouse_compartments', 'id')->where('warehouse_id', $warehouse->id)],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:chamber,zone,rack,bin'],
            'is_quarantine_zone' => ['nullable', 'boolean'],
            'capacity_kg' => ['nullable', 'numeric', 'min:0.1'],
        ]);

        WarehouseCompartment::create([
            'warehouse_id' => $warehouse->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'code' => $validated['code'],
            'name' => $validated['name'],
            'type' => $validated['type'],
            'is_quarantine_zone' => (bool) ($validated['is_quarantine_zone'] ?? false),
            'capacity_kg' => $validated['capacity_kg'] ?? null,
        ]);

        return redirect()->route('enterprise.warehouses.show', $warehouse->id)->with('success', 'Compartment created.');
    }

    public function storeStaff(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $this->authorize('manageStaff', $warehouse);

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role_in_facility' => ['required', 'in:'.implode(',', WarehouseStaffMembership::ALLOWED_ROLES)],
        ]);

        $staffUser = User::where('email', $validated['email'])->firstOrFail();

        $existingMembership = WarehouseStaffMembership::where('warehouse_id', $warehouse->id)
            ->where('user_id', $staffUser->id)
            ->first();

        if ($existingMembership) {
            $message = $existingMembership->status !== WarehouseStaffMembership::STATUS_ACTIVE
                ? 'This user already has an inactive or suspended staff membership for this warehouse. Use the staff status action to explicitly reactivate or update their role.'
                : 'This user is already assigned as an active staff member for this warehouse. Use the staff status action to update their role or status.';

            return redirect()->route('enterprise.warehouses.show', $warehouse->id)
                ->withErrors(['email' => $message]);
        }

        WarehouseStaffMembership::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $staffUser->id,
            'role_in_facility' => $validated['role_in_facility'],
            'status' => WarehouseStaffMembership::STATUS_ACTIVE,
            'deactivated_at' => null,
        ]);

        return redirect()->route('enterprise.warehouses.show', $warehouse->id)->with('success', "Staff member '{$staffUser->name}' assigned.");
    }

    public function postGrnToLedger(Request $request, GoodsReceiptNote $grn, InventoryLedgerService $ledgerService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('finalizePhysical', $grn);

        $validated = $request->validate([
            'storage_compartment_id' => ['required', 'exists:warehouse_compartments,id'],
            'quarantine_compartment_id' => ['nullable', 'exists:warehouse_compartments,id'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        $storage = WarehouseCompartment::findOrFail($validated['storage_compartment_id']);
        $quarantine = ! empty($validated['quarantine_compartment_id'])
            ? WarehouseCompartment::findOrFail($validated['quarantine_compartment_id'])
            : null;

        $ledgerService->postGrnStock($grn, $storage, $quarantine, $user, $validated['idempotency_key']);

        return redirect()->route('grns.show', $grn->id)->with('success', 'GRN quantities posted to physical inventory ledger.');
    }

    public function transferStock(Request $request, Warehouse $warehouse, InventoryLedgerService $ledgerService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('operate', $warehouse);

        $validated = $request->validate([
            'balance_id' => ['required', 'integer', 'exists:inventory_lot_balances,id'],
            'to_compartment_id' => ['required', 'integer', 'exists:warehouse_compartments,id'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'idempotency_key' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $balance = InventoryLotBalance::where('warehouse_id', $warehouse->id)->findOrFail($validated['balance_id']);
        $fromComp = WarehouseCompartment::where('warehouse_id', $warehouse->id)->findOrFail($balance->compartment_id);
        $toComp = WarehouseCompartment::where('warehouse_id', $warehouse->id)->findOrFail($validated['to_compartment_id']);

        $ledgerService->transferBetweenCompartments(
            $fromComp,
            $toComp,
            $balance->produce_lot_id,
            $balance->commodity_name,
            $balance->assigned_grade,
            $balance->canonical_unit,
            $balance->custody_owner_type,
            $balance->custody_owner_id,
            (float) $validated['quantity'],
            $user,
            $validated['notes'] ?? null,
            $validated['idempotency_key']
        );

        return redirect()->route('enterprise.warehouses.show', $warehouse->id)->with('success', 'Stock transferred between compartments.');
    }

    public function releaseQuarantine(Request $request, Warehouse $warehouse, InventoryLedgerService $ledgerService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('manageStaff', $warehouse);

        $validated = $request->validate([
            'balance_id' => ['required', 'integer', 'exists:inventory_lot_balances,id'],
            'storage_compartment_id' => ['required', 'integer', 'exists:warehouse_compartments,id'],
            'qa_analyst_id' => ['required', 'integer', 'exists:users,id'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'idempotency_key' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'admin_override_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $balance = InventoryLotBalance::where('warehouse_id', $warehouse->id)->findOrFail($validated['balance_id']);
        $quarComp = WarehouseCompartment::where('warehouse_id', $warehouse->id)->findOrFail($balance->compartment_id);
        $storComp = WarehouseCompartment::where('warehouse_id', $warehouse->id)->findOrFail($validated['storage_compartment_id']);
        $qaAnalyst = User::findOrFail($validated['qa_analyst_id']);

        $auditNote = "[QA Recommended by {$qaAnalyst->name} (#{$qaAnalyst->id}); Approved by {$user->name} (#{$user->id})]"
            .(isset($validated['notes']) && $validated['notes'] !== '' ? ' '.$validated['notes'] : '');

        $ledgerService->releaseFromQuarantine(
            $quarComp,
            $storComp,
            $balance->produce_lot_id,
            $balance->commodity_name,
            $balance->assigned_grade,
            $balance->canonical_unit,
            $balance->custody_owner_type,
            $balance->custody_owner_id,
            (float) $validated['quantity'],
            $user,
            $validated['idempotency_key'],
            $auditNote,
            $qaAnalyst,
            $validated['admin_override_reason'] ?? null
        );

        return redirect()->route('enterprise.warehouses.show', $warehouse->id)->with('success', 'Stock released from quarantine.');
    }

    public function recordShrinkage(Request $request, Warehouse $warehouse, InventoryLedgerService $ledgerService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('manageStaff', $warehouse);

        $validated = $request->validate([
            'balance_id' => ['required', 'integer', 'exists:inventory_lot_balances,id'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'idempotency_key' => ['required', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $balance = InventoryLotBalance::where('warehouse_id', $warehouse->id)->findOrFail($validated['balance_id']);
        $comp = WarehouseCompartment::where('warehouse_id', $warehouse->id)->findOrFail($balance->compartment_id);

        $ledgerService->recordShrinkage(
            $comp,
            $balance->produce_lot_id,
            $balance->commodity_name,
            $balance->assigned_grade,
            $balance->canonical_unit,
            $balance->custody_owner_type,
            $balance->custody_owner_id,
            (float) $validated['quantity'],
            $user,
            $validated['idempotency_key'],
            $validated['reason']
        );

        return redirect()->route('enterprise.warehouses.show', $warehouse->id)->with('success', 'Shrinkage recorded in inventory ledger.');
    }

    public function postUnitConversion(Request $request, Warehouse $warehouse, InventoryLedgerService $ledgerService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('manageStaff', $warehouse);

        $validated = $request->validate([
            'balance_id' => ['required', 'integer', 'exists:inventory_lot_balances,id'],
            'source_quantity' => ['required', 'numeric', 'min:0.01'],
            'destination_quantity' => ['required', 'numeric', 'min:0.01'],
            'destination_unit' => ['required', 'string', 'max:30'],
            'declared_net_weight_per_unit_kg' => ['nullable', 'numeric', 'min:0.01'],
            'idempotency_key' => ['required', 'string', 'max:120'],
        ]);

        $balance = InventoryLotBalance::where('warehouse_id', $warehouse->id)->findOrFail($validated['balance_id']);
        $comp = WarehouseCompartment::where('warehouse_id', $warehouse->id)->findOrFail($balance->compartment_id);

        $ledgerService->postUnitConversion(
            $comp,
            $balance->produce_lot_id,
            $balance->commodity_name,
            $balance->assigned_grade,
            $balance->canonical_unit,
            $validated['destination_unit'],
            $balance->custody_owner_type,
            $balance->custody_owner_id,
            (float) $validated['source_quantity'],
            (float) $validated['destination_quantity'],
            $user,
            $validated['idempotency_key'],
            isset($validated['declared_net_weight_per_unit_kg']) ? (float) $validated['declared_net_weight_per_unit_kg'] : null
        );

        return redirect()->route('enterprise.warehouses.show', $warehouse->id)->with('success', 'Unit conversion posted to inventory ledger.');
    }

    public function updateBuyerMemberStatus(
        Request $request,
        BuyerOrganization $organization,
        BuyerMember $member,
        OrganizationMembershipService $service
    ): RedirectResponse {
        $this->authorize('manageMembers', $organization);

        if ((int) $member->buyer_organization_id !== (int) $organization->id) {
            abort(403, 'Unauthorized action on another organization.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', [BuyerMember::STATUS_ACTIVE, BuyerMember::STATUS_INACTIVE, BuyerMember::STATUS_SUSPENDED])],
            'role_in_org' => ['nullable', 'string', 'in:'.implode(',', BuyerMember::ALLOWED_ROLES)],
        ]);

        if ($member->is_primary_contact && $validated['status'] !== BuyerMember::STATUS_ACTIVE) {
            return redirect()->back()->with('warning', 'Primary contact cannot be deactivated. Reassign primary contact first.');
        }

        $service->updateBuyerMembership($member, $validated['role_in_org'] ?? null, $validated['status'], Auth::user());

        return redirect()->back()->with('success', "Buyer member status updated to {$validated['status']}.");
    }

    public function updateLogisticsMemberStatus(
        Request $request,
        LogisticsOrganization $organization,
        LogisticsMember $member,
        OrganizationMembershipService $service
    ): RedirectResponse {
        $this->authorize('manageMembers', $organization);

        if ((int) $member->logistics_organization_id !== (int) $organization->id) {
            abort(403, 'Unauthorized action on another organization.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', [LogisticsMember::STATUS_ACTIVE, LogisticsMember::STATUS_INACTIVE, LogisticsMember::STATUS_SUSPENDED])],
            'role_in_org' => ['nullable', 'string', 'in:'.implode(',', LogisticsMember::ALLOWED_ROLES)],
        ]);

        if ($member->is_primary_contact && $validated['status'] !== LogisticsMember::STATUS_ACTIVE) {
            return redirect()->back()->with('warning', 'Primary contact cannot be deactivated. Reassign primary contact first.');
        }

        $service->updateLogisticsMembership($member, $validated['role_in_org'] ?? null, $validated['status'], Auth::user());

        return redirect()->back()->with('success', "Logistics member status updated to {$validated['status']}.");
    }

    public function updateWarehouseStaffStatus(
        Request $request,
        Warehouse $warehouse,
        WarehouseStaffMembership $membership,
        OrganizationMembershipService $service
    ): RedirectResponse {
        $this->authorize('manageStaff', $warehouse);

        if ((int) $membership->warehouse_id !== (int) $warehouse->id) {
            abort(403, 'Unauthorized action on another warehouse.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', [WarehouseStaffMembership::STATUS_ACTIVE, WarehouseStaffMembership::STATUS_INACTIVE, WarehouseStaffMembership::STATUS_SUSPENDED])],
            'role_in_facility' => ['nullable', 'string', 'in:'.implode(',', WarehouseStaffMembership::ALLOWED_ROLES)],
        ]);

        $service->updateWarehouseStaffMembership($membership, $validated['role_in_facility'] ?? null, $validated['status'], Auth::user());

        return redirect()->back()->with('success', "Warehouse staff status updated to {$validated['status']}.");
    }
}
