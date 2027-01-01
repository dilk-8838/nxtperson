@extends('layouts.dashboard')

@section('title', 'Authorize Gate Exit Pass — FPO Operations — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">{{ $organization->name }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">Authorize Exit</p>
@endsection

@section('dashboard-content')
<div class="max-w-3xl space-y-5">
    <x-dashboard.page-header
        title="Authorize Gate Exit Pass"
        :context="'Grant formal departure authorization for dispatches, returns, or empty vehicles • ' . $organization->name"
        :breadcrumbs="[
            ['label' => 'Gate Exits', 'url' => route('fpo.gate-exits.index')],
            ['label' => 'Authorize Exit'],
        ]" />

    <div class="bg-white rounded-2xl border border-[#e3e5e8] p-5 sm:p-6 shadow-xs">

            <form method="POST" action="{{ route('fpo.gate-exits.store') }}" class="space-y-6">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Outgoing Movement Type <span class="text-rose-700">*</span>
                    </label>
                    <select aria-label="Outgoing Movement Type" name="movement_type" id="movementTypeSelect" required class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-emerald-500">
                        <option value="empty_exit" {{ (old('movement_type') === 'empty_exit' || ($gateEntry && $gateEntry->status === 'inventory_posted')) ? 'selected' : '' }}>
                            Empty Vehicle Departure (Inbound delivery unloaded and completed)
                        </option>
                        <option value="order_dispatch" {{ old('movement_type') === 'order_dispatch' ? 'selected' : '' }}>
                            Buyer Purchase Order Offtake Dispatch (Commercial sale)
                        </option>
                        <option value="return_rejected" {{ (old('movement_type') === 'return_rejected' || ($gateEntry && $gateEntry->status === 'rejected')) ? 'selected' : '' }}>
                            Return of Rejected Produce (Quality non-compliant stock sent back)
                        </option>
                        <option value="transfer" {{ old('movement_type') === 'transfer' ? 'selected' : '' }}>
                            Internal Transfer to Another Center / Storage Silo
                        </option>
                    </select>
                </div>

                {{-- Linked Inbound Gate Entry (If vehicle was already inside) --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Linked Inbound Delivery Vehicle (Optional)
                    </label>
                    <select aria-label="Linked Inbound Delivery Vehicle (Optional)" name="fpo_gate_entry_id" id="gateEntrySelect" class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-emerald-500">
                        <option value="">No Inbound Entry (Standalone outgoing vehicle)</option>
                        @foreach($vehiclesInside as $insideEntry)
                            <option value="{{ $insideEntry->id }}" data-vehicle="{{ $insideEntry->vehicle_number }}" data-driver="{{ $insideEntry->driver_name }}" data-phone="{{ $insideEntry->driver_phone }}"
                                {{ (old('fpo_gate_entry_id') == $insideEntry->id || ($gateEntry && $gateEntry->id === $insideEntry->id)) ? 'selected' : '' }}>
                                Entry #{{ $insideEntry->entry_number }} — {{ $insideEntry->vehicle_number ?? 'Manual' }} ({{ $insideEntry->crop_name }} &bull; {{ $insideEntry->getStatusLabel() }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Buyer Purchase Order Selector (Conditional for order_dispatch) --}}
                <div id="poSelectContainer">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Target Buyer Purchase Order <span class="text-rose-700">*</span>
                    </label>
                    <select aria-label="Target Buyer Purchase Order" name="purchase_order_id" class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-emerald-500">
                        <option value="">Select Confirmed Purchase Order...</option>
                        @foreach($eligibleOrders as $order)
                            <option value="{{ $order->id }}" {{ old('purchase_order_id') == $order->id ? 'selected' : '' }}>
                                #{{ $order->po_number }} &bull; {{ $order->item_description }} (Total Qty: {{ number_format((float)$order->quantity, 1) }} {{ $order->unit }} &bull; {{ $order->buyer->name ?? 'Buyer' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Vehicle & Driver Fields --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Vehicle Registration #</label>
                        <input aria-label="Vehicle Registration #" type="text" name="vehicle_number" id="vehicleNumber" value="{{ old('vehicle_number', $gateEntry?->vehicle_number) }}"
                            placeholder="e.g. GJ-03-BW-4821"
                            class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-3 py-2 text-xs font-mono text-slate-900 focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Driver Name</label>
                        <input aria-label="Driver Name" type="text" name="driver_name" id="driverName" value="{{ old('driver_name', $gateEntry?->driver_name) }}"
                            placeholder="e.g. Ramesh Patel"
                            class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-3 py-2 text-xs text-slate-900 focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Driver Phone</label>
                        <input aria-label="Driver Phone" type="tel" name="driver_phone" id="driverPhone" value="{{ old('driver_phone', $gateEntry?->driver_phone) }}"
                            placeholder="e.g. 9876543210"
                            class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-3 py-2 text-xs text-slate-900 focus:border-emerald-500">
                    </div>
                </div>

                {{-- Destination & Quantity Fields --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Destination Facility / Delivery Address</label>
                        <input aria-label="Destination Facility / Delivery Address" type="text" name="destination" value="{{ old('destination') }}"
                            placeholder="e.g. Saurashtra Agro Logistics Warehouse, Gandhidham Port"
                            class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-3 py-2 text-xs text-slate-900 focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Dispatched Quantity</label>
                        <div class="flex gap-2">
                            <input aria-label="Dispatched Quantity" type="number" step="0.01" name="dispatched_quantity" value="{{ old('dispatched_quantity', 0) }}" required
                                class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-3 py-2 text-xs font-mono text-slate-900 focus:border-emerald-500">
                            <select aria-label="Unit" name="unit" class="bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-2 text-xs text-slate-900">
                                <option value="kg">kg</option>
                                <option value="quintal">qtl</option>
                                <option value="tonne">MT</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Authorization Instructions / Gate Pass Notes</label>
                    <textarea aria-label="Authorization Instructions / Gate Pass Notes" name="notes" rows="2" placeholder="e.g. Authorized to depart. Verified empty tare container..."
                        class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl p-3 text-xs text-slate-900 focus:border-emerald-500">{{ old('notes') }}</textarea>
                </div>

                <div class="pt-4 border-t border-[#e3e5e8] flex items-center justify-between">
                    <a href="{{ route('fpo.gate-exits.index') }}" class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-white text-slate-700 hover:bg-slate-100 transition">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold bg-amber-700 text-white hover:bg-amber-800 shadow-lg shadow-amber-900/30 transition">
                        Sign & Authorize Gate Exit Pass &rarr;
                    </button>
                </div>
            </form>
        </div>

    </div>


<script>
    document.addEventListener('DOMContentLoaded', function () {
        const movementSelect = document.getElementById('movementTypeSelect');
        const poContainer = document.getElementById('poSelectContainer');
        const gateEntrySelect = document.getElementById('gateEntrySelect');

        function togglePO() {
            if (movementSelect.value === 'order_dispatch') {
                poContainer.style.display = 'block';
            } else {
                poContainer.style.display = 'none';
            }
        }

        movementSelect.addEventListener('change', togglePO);
        togglePO();

        gateEntrySelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (opt && opt.dataset.vehicle) {
                document.getElementById('vehicleNumber').value = opt.dataset.vehicle;
                document.getElementById('driverName').value = opt.dataset.driver || '';
                document.getElementById('driverPhone').value = opt.dataset.phone || '';
            }
        });
    });
</script>
@endsection
