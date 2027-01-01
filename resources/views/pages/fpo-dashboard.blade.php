@extends('layouts.dashboard')

@section('title', 'FPO Cooperative Management — ' . $organization->name)

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate" title="{{ $organization->name }}">{{ $organization->name }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">{{ $organization->district }}, {{ $organization->state }}</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        :title="$organization->name"
        :status="ucfirst((string) ($organization->verification_status ?? 'pending'))"
        :status-tone="$organization->verification_status ?? 'pending'"
        :context="$organization->organization_type . ' • Reg/CIN: ' . $organization->registration_number"
        :breadcrumbs="[
            ['label' => 'FPO'],
            ['label' => $organization->name],
        ]">
        <x-slot:actions>
            <a href="{{ route('fpo.gate-entries.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white text-[12px] font-semibold transition-colors">
                <x-icon name="truck" class="w-3.5 h-3.5" />
                <span>Gate Operations</span>
            </a>
            <a href="{{ route('fpo.collective.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-[#14532d] transition-colors">
                <x-icon name="crop" class="w-3.5 h-3.5" />
                <span>Collective Lots</span>
            </a>
            <button type="button" onclick="openFpoModal('edit-fpo-modal', this)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700 cursor-pointer transition-colors">
                Edit FPO
            </button>
            <button type="button" onclick="openFpoModal('add-farmer-modal', this)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white text-[12px] font-semibold cursor-pointer transition-colors">
                + Link Member
            </button>
        </x-slot:actions>
    </x-dashboard.page-header>

    {{-- Verification Status Alert Banners --}}
    @if($organization->verification_status === 'pending')
        <x-dashboard.alert-banner variant="warning" title="FPO Legal Verification Pending:" message="Your credentials (CIN: {{ $organization->registration_number }}) have been submitted for admin review. Member farmers can be linked immediately while collective produce marketing unlocks upon approval." />
    @elseif($organization->verification_status === 'rejected')
        <x-dashboard.alert-banner variant="danger" title="Verification Application Rejected:" :message="$organization->rejection_reason ?? 'The organization registration number or society certificate could not be validated. Please update your legal credentials.'" />
    @elseif($organization->verification_status === 'suspended')
        <x-dashboard.alert-banner variant="danger" title="Account Suspended:" message="Organization operations are restricted while account suspension is active." />
    @endif

    {{-- Organization Context Line --}}
    <div class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-3 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-600">
        <span class="inline-flex items-center gap-1.5"><x-icon name="map-pin" class="w-3.5 h-3.5 text-[#15803d]" />{{ $organization->registered_address }}, {{ $organization->district }}, {{ $organization->state }}</span>
        @if($organization->incorporation_year)
            <span class="inline-flex items-center gap-1.5 tabular-nums"><x-icon name="calendar" class="w-3.5 h-3.5 text-slate-500" />Est: <strong class="text-slate-800">{{ $organization->incorporation_year }}</strong></span>
        @endif
        @if($organization->bank_name)
            <span class="inline-flex items-center gap-1.5"><x-icon name="landmark" class="w-3.5 h-3.5 text-slate-500" />Bank: <strong class="text-slate-800">{{ $organization->bank_name }}</strong></span>
        @endif
    </div>

    {{-- 4-KPI Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        <x-dashboard.kpi-card label="Active Farmers" :value="number_format($activeMemberCount)" subtitle="Registered shareholder farmers" icon="users" tone="emerald" />
        <x-dashboard.kpi-card label="Aggregated Land" :value="number_format($totalAcreage, 1) . ' Acres'" subtitle="Verified member farm acreage" icon="map-pin" tone="blue" />
        <x-dashboard.kpi-card label="Member Crops" :value="count($memberCrops)" :subtitle="count($memberCrops) > 0 ? implode(', ', array_slice($memberCrops, 0, 3)) : 'No crops registered'" icon="leaf" tone="default" />
        <x-dashboard.kpi-card label="Share Units (Page)" :value="number_format($memberships->sum('share_units')) . ' Units'" subtitle="Current page total" icon="coins" tone="amber" />
    </div>

    {{-- Live Yard Operations Modules Strip (replaces stale Batch 3 placeholder) --}}
    <section aria-label="Live yard operations" class="bg-white border border-[#e3e5e8] rounded-xl p-4">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-[13px] font-bold text-[#0c365b]">Live Procurement &amp; Yard Modules</h2>
            <span class="text-[11px] text-slate-500">Active operational workflows</span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
            <a href="{{ route('fpo.gate-entries.index') }}" class="flex items-center gap-2 px-3 py-2.5 rounded-lg border border-[#d4e4d0] bg-[#fafcf7] hover:bg-[#eaf4e8] text-xs font-semibold text-[#14532d] transition-colors">
                <x-icon name="truck" class="w-4 h-4 text-[#15803d] shrink-0" />
                <span class="truncate">Gate Entries</span>
            </a>
            <a href="{{ route('fpo.collective.index') }}" class="flex items-center gap-2 px-3 py-2.5 rounded-lg border border-[#d4e4d0] bg-[#fafcf7] hover:bg-[#eaf4e8] text-xs font-semibold text-[#14532d] transition-colors">
                <x-icon name="crop" class="w-4 h-4 text-[#15803d] shrink-0" />
                <span class="truncate">Collective Lots</span>
            </a>
            <a href="{{ route('fpo.exceptions.index') }}" class="flex items-center gap-2 px-3 py-2.5 rounded-lg border border-[#d4e4d0] bg-[#fafcf7] hover:bg-[#eaf4e8] text-xs font-semibold text-[#14532d] transition-colors">
                <x-icon name="info" class="w-4 h-4 text-rose-700 shrink-0" />
                <span class="truncate">Exceptions</span>
            </a>
            <a href="{{ route('fpo.reconciliation') }}" class="flex items-center gap-2 px-3 py-2.5 rounded-lg border border-[#d4e4d0] bg-[#fafcf7] hover:bg-[#eaf4e8] text-xs font-semibold text-[#14532d] transition-colors">
                <x-icon name="bar-chart" class="w-4 h-4 text-blue-700 shrink-0" />
                <span class="truncate">Reconciliation</span>
            </a>
            <a href="{{ route('fpo.gate-exits.index') }}" class="flex items-center gap-2 px-3 py-2.5 rounded-lg border border-[#d4e4d0] bg-[#fafcf7] hover:bg-[#eaf4e8] text-xs font-semibold text-[#14532d] transition-colors">
                <x-icon name="arrow-right" class="w-4 h-4 text-amber-700 shrink-0" />
                <span class="truncate">Gate Exits</span>
            </a>
        </div>
    </section>

    {{-- Farmer Shareholder Members Directory (Desktop Table + Mobile Cards + Pagination) --}}
    <section class="bg-white border border-[#e3e5e8] rounded-xl overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-[#e3e5e8] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-[#0c365b]">Farmer Shareholder Members</h2>
                <p class="text-xs text-slate-500">Farmers linked to {{ $organization->name }} without duplicating personal records.</p>
            </div>
            <button type="button" onclick="openFpoModal('add-farmer-modal', this)" class="px-3.5 py-2 rounded-lg bg-[#eaf4e8] text-[#14532d] border border-[#b6d1b0] hover:bg-[#d4e4d0] text-xs font-bold transition-colors cursor-pointer self-start sm:self-auto">
                + Link Farmer by ID / Phone
            </button>
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <caption class="sr-only">Farmer shareholder members linked to {{ $organization->name }}</caption>
                <thead>
                    <tr class="bg-[#f8f9fb] border-b border-[#e3e5e8] text-slate-500 uppercase tracking-wider text-[10px] font-bold">
                        <th scope="col" class="py-3 px-4">Member / Farmer</th>
                        <th scope="col" class="py-3 px-4">Member Code</th>
                        <th scope="col" class="py-3 px-4">Village / District</th>
                        <th scope="col" class="py-3 px-4">Holding</th>
                        <th scope="col" class="py-3 px-4">Crops</th>
                        <th scope="col" class="py-3 px-4 text-right">Shares</th>
                        <th scope="col" class="py-3 px-4">Status</th>
                        <th scope="col" class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($memberships as $mem)
                        @php
                            $farmer = $mem->farmerUser;
                            $profile = $farmer?->farmerProfile;
                        @endphp
                        <tr class="hover:bg-[#f6f7f9] transition-colors">
                            <td class="py-3 px-4 font-bold text-slate-900">
                                <div>{{ $farmer->name ?? 'Unknown Farmer' }}</div>
                                <div class="text-[11px] text-slate-500 font-normal font-mono tabular-nums">{{ $farmer->phone ?? '' }}</div>
                            </td>
                            <td class="py-3 px-4 font-mono font-semibold text-slate-700">{{ $mem->member_code }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ $profile->village ?? '—' }}, {{ $farmer->district ?? 'Gujarat' }}</td>
                            <td class="py-3 px-4 font-bold text-[#0c365b] tabular-nums">{{ $profile->total_acreage ?? 0 }} Ac</td>
                            <td class="py-3 px-4 text-slate-600">
                                @if(!empty($profile->crops_cultivated))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($profile->crops_cultivated as $c)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] capitalize">{{ $c }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-slate-500">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-slate-700 tabular-nums">{{ $mem->share_units }}</td>
                            <td class="py-3 px-4">
                                <x-dashboard.status-badge :label="ucfirst($mem->status)" :status="$mem->status" />
                            </td>
                            <td class="py-3 px-4 text-right">
                                <form action="{{ route('fpo.members.status', $mem->id) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $mem->status === 'active' ? 'inactive' : 'active' }}">
                                    <button type="submit" class="text-[11.5px] font-semibold {{ $mem->status === 'active' ? 'text-amber-700 hover:text-amber-900' : 'text-emerald-700 hover:text-emerald-900' }} hover:underline cursor-pointer">
                                        {{ $mem->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-500">
                                No farmers linked to this FPO yet. Click "+ Link Farmer by ID / Phone" to add registered farmers.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards --}}
        <div class="md:hidden divide-y divide-[#e3e5e8]">
            @forelse($memberships as $mem)
                @php
                    $farmer = $mem->farmerUser;
                    $profile = $farmer?->farmerProfile;
                @endphp
                <article class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">{{ $farmer->name ?? 'Unknown Farmer' }}</h3>
                            <p class="text-[11px] font-mono text-slate-500">{{ $mem->member_code }} · {{ $farmer->phone ?? '' }}</p>
                        </div>
                        <x-dashboard.status-badge :label="ucfirst($mem->status)" :status="$mem->status" />
                    </div>
                    <dl class="grid grid-cols-3 gap-2 text-xs bg-[#f8f9fb] rounded-lg p-2.5 border border-[#e3e5e8]">
                        <div><dt class="text-[10px] text-slate-500">Area</dt><dd class="font-bold text-[#0c365b] tabular-nums">{{ $profile->total_acreage ?? 0 }} Ac</dd></div>
                        <div><dt class="text-[10px] text-slate-500">Shares</dt><dd class="font-bold text-slate-800 tabular-nums">{{ $mem->share_units }}</dd></div>
                        <div><dt class="text-[10px] text-slate-500">Location</dt><dd class="font-medium text-slate-700 truncate">{{ $farmer->district ?? 'Gujarat' }}</dd></div>
                    </dl>
                    <form action="{{ route('fpo.members.status', $mem->id) }}" method="POST" class="flex justify-end">
                        @csrf
                        <input type="hidden" name="status" value="{{ $mem->status === 'active' ? 'inactive' : 'active' }}">
                        <button type="submit" class="px-3 py-1.5 rounded-lg border text-xs font-bold cursor-pointer {{ $mem->status === 'active' ? 'border-amber-200 text-amber-800 bg-amber-50' : 'border-emerald-200 text-emerald-800 bg-emerald-50' }}">
                            {{ $mem->status === 'active' ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                </article>
            @empty
                <p class="py-8 px-4 text-center text-sm text-slate-500">No farmers linked to this FPO yet.</p>
            @endforelse
        </div>

        @if(method_exists($memberships, 'hasPages') && $memberships->hasPages())
            <div class="px-4 py-3 border-t border-[#e3e5e8] bg-[#f8f9fb]">
                {{ $memberships->links() }}
            </div>
        @endif
    </section>

    <section id="fpo-team" class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-4 sm:p-5 space-y-4 mt-5">
        <div>
            <h2 class="text-[14px] font-semibold text-[#0c365b]">FPO team</h2>
            <p class="text-[12px] text-slate-500">The person who tests quality cannot approve it, so keep at least two people here.</p>
        </div>
        <ul class="divide-y divide-[#f0f1f3]">
            @foreach($staff as $person)
                <li class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-[12px]">
                    <div class="min-w-0">
                        <span class="font-semibold text-slate-800">{{ $person->user?->name }}</span>
                        <span class="text-slate-500">· {{ $person->user?->email }} · {{ ucwords(str_replace('_', ' ', $person->role_in_fpo)) }}</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <x-dashboard.status-badge :label="ucfirst($person->status)" :status="$person->status" />
                        @unless($person->is_primary)
                            <form action="{{ route('fpo.staff-members.status', $person->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="status" value="{{ $person->status === 'active' ? 'inactive' : 'active' }}">
                                <button type="submit" class="font-semibold hover:underline cursor-pointer {{ $person->status === 'active' ? 'text-rose-700' : 'text-emerald-700' }}">{{ $person->status === 'active' ? 'Deactivate' : 'Reactivate' }}</button>
                            </form>
                        @endunless
                    </div>
                </li>
            @endforeach
        </ul>
        <form action="{{ route('fpo.staff-members.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2 text-[12px]">
            @csrf
            @foreach(['name' => ['text', 'Full name'], 'email' => ['email', 'Email'], 'phone' => ['tel', 'Phone']] as $field => [$type, $label])
                <input type="{{ $type }}" name="{{ $field }}" value="{{ old($field) }}" required placeholder="{{ $label }}" aria-label="{{ $label }}" class="h-9 rounded-lg border border-[#d6d9de] px-3">
            @endforeach
            <select name="role_in_fpo" aria-label="Role" class="h-9 rounded-lg border border-[#d6d9de] bg-white px-2">
                <option value="ceo">CEO (can approve quality)</option>
                <option value="board_director">Board director (can approve quality)</option>
                <option value="staff">Staff (gate, weighing, testing)</option>
            </select>
            <button type="submit" class="h-9 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold cursor-pointer">Add to team</button>
        </form>
    </section>

    {{-- Accessible Modal: Link Member Farmer --}}
    <div id="add-farmer-modal" role="dialog" aria-modal="true" aria-labelledby="add-farmer-modal-title"
         onclick="if(event.target === this) closeFpoModal('add-farmer-modal')"
         class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[#e3e5e8] space-y-4">
            <div class="flex items-center justify-between">
                <h2 id="add-farmer-modal-title" class="text-lg font-bold text-[#0c365b]">Link Member Farmer</h2>
                <button type="button" onclick="closeFpoModal('add-farmer-modal')" aria-label="Close link farmer dialog" class="text-slate-500 hover:text-slate-900 text-2xl leading-none font-bold px-1 rounded cursor-pointer">&times;</button>
            </div>

            <form action="{{ route('fpo.members.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="farmer_identifier" class="block text-xs font-bold text-slate-700 mb-1">Farmer Phone, Email, or User ID <span class="text-rose-700">*</span></label>
                    <input type="text" name="farmer_identifier" id="farmer_identifier" required placeholder="e.g. 9876543210 or email" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-[#15803d]">
                    <p class="text-[11px] text-slate-500 mt-1">Links an existing farmer profile without duplicating records.</p>
                </div>
                <div>
                    <label for="member_code" class="block text-xs font-bold text-slate-700 mb-1">Member Society Code</label>
                    <input type="text" name="member_code" id="member_code" placeholder="e.g. SKPC-MEM-002" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm uppercase focus:ring-2 focus:ring-[#15803d]">
                </div>
                <div>
                    <label for="share_units" class="block text-xs font-bold text-slate-700 mb-1">Subscribed Share Units</label>
                    <input type="number" name="share_units" id="share_units" value="10" min="1" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm tabular-nums focus:ring-2 focus:ring-[#15803d]">
                </div>
                <div>
                    <label for="membership_notes" class="block text-xs font-bold text-slate-700 mb-1">Notes / Cluster Info</label>
                    <textarea name="notes" id="membership_notes" rows="2" placeholder="e.g. Cotton grower cluster, Gondal village" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-[#15803d]"></textarea>
                </div>
                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeFpoModal('add-farmer-modal')" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-bold text-slate-700 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-[#0c365b] text-white text-xs font-bold cursor-pointer">Link Farmer</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Accessible Modal: Edit FPO Details --}}
    <div id="edit-fpo-modal" role="dialog" aria-modal="true" aria-labelledby="edit-fpo-modal-title"
         onclick="if(event.target === this) closeFpoModal('edit-fpo-modal')"
         class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-[#e3e5e8] space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between">
                <h2 id="edit-fpo-modal-title" class="text-lg font-bold text-[#0c365b]">Edit FPO Organization Profile</h2>
                <button type="button" onclick="closeFpoModal('edit-fpo-modal')" aria-label="Close edit FPO dialog" class="text-slate-500 hover:text-slate-900 text-2xl leading-none font-bold px-1 rounded cursor-pointer">&times;</button>
            </div>

            <form action="{{ route('fpo.profile.update') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="modal_fpo_name" class="block text-xs font-bold text-slate-700 mb-1">FPO Name</label>
                    <input type="text" name="name" id="modal_fpo_name" value="{{ $organization->name }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-[#15803d]">
                </div>
                <div>
                    <label for="modal_org_type" class="block text-xs font-bold text-slate-700 mb-1">Organization Type</label>
                    <select name="organization_type" id="modal_org_type" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-[#15803d]">
                        <option value="Farmer Producer Company (FPC)" @selected($organization->organization_type === 'Farmer Producer Company (FPC)')>Farmer Producer Company (FPC)</option>
                        <option value="Cooperative Society" @selected($organization->organization_type === 'Cooperative Society')>Cooperative Society</option>
                        <option value="Multi-State Cooperative" @selected($organization->organization_type === 'Multi-State Cooperative')>Multi-State Cooperative</option>
                    </select>
                </div>
                <div>
                    <label for="modal_reg_num" class="block text-xs font-bold text-slate-700 mb-1">CIN / Registration Number</label>
                    <input type="text" name="registration_number" id="modal_reg_num" value="{{ $organization->registration_number }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm uppercase focus:ring-2 focus:ring-[#15803d]">
                </div>
                <div>
                    <label for="modal_registered_address" class="block text-xs font-bold text-slate-700 mb-1">Registered Address</label>
                    <textarea name="registered_address" id="modal_registered_address" rows="2" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-[#15803d]">{{ $organization->registered_address }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="modal_village" class="block text-xs font-bold text-slate-700 mb-1">Village / Taluka</label>
                        <input type="text" name="village" id="modal_village" value="{{ $organization->village }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="modal_pincode" class="block text-xs font-bold text-slate-700 mb-1">Pincode</label>
                        <input type="text" name="pincode" id="modal_pincode" value="{{ $organization->pincode }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-mono tabular-nums">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="modal_district" class="block text-xs font-bold text-slate-700 mb-1">District <span class="text-rose-700">*</span></label>
                        <input type="text" name="district" id="modal_district" value="{{ $organization->district }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="modal_state" class="block text-xs font-bold text-slate-700 mb-1">State <span class="text-rose-700">*</span></label>
                        <input type="text" name="state" id="modal_state" value="{{ $organization->state }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                    </div>
                </div>
                <div>
                    <label for="modal_auth_rep" class="block text-xs font-bold text-slate-700 mb-1">Authorized Representative Name <span class="text-rose-700">*</span></label>
                    <input type="text" name="authorized_representative_name" id="modal_auth_rep" value="{{ $organization->authorized_representative_name }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="modal_contact_email" class="block text-xs font-bold text-slate-700 mb-1">Contact Email <span class="text-rose-700">*</span></label>
                        <input type="email" name="contact_email" id="modal_contact_email" value="{{ $organization->contact_email }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="modal_contact_phone" class="block text-xs font-bold text-slate-700 mb-1">Contact Phone <span class="text-rose-700">*</span></label>
                        <input type="tel" name="contact_phone" id="modal_contact_phone" value="{{ $organization->contact_phone }}" minlength="10" maxlength="20" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-mono tabular-nums">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="modal_bank" class="block text-xs font-bold text-slate-700 mb-1">Bank Name</label>
                        <input type="text" name="bank_name" id="modal_bank" value="{{ $organization->bank_name }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="modal_ifsc" class="block text-xs font-bold text-slate-700 mb-1">IFSC Code</label>
                        <input type="text" name="ifsc_code" id="modal_ifsc" value="{{ $organization->ifsc_code }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm uppercase font-mono">
                    </div>
                </div>
                <div>
                    <label for="modal_fpo_desc" class="block text-xs font-bold text-slate-700 mb-1">Description &amp; Crop Scope</label>
                    <textarea name="description" id="modal_fpo_desc" rows="3" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm">{{ $organization->description }}</textarea>
                </div>
                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeFpoModal('edit-fpo-modal')" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-bold text-slate-700 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-[#0c365b] text-white text-xs font-bold cursor-pointer">Save FPO Details</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let lastFpoTrigger = null;
        function openFpoModal(id, triggerEl) {
            lastFpoTrigger = triggerEl || document.activeElement;
            const modal = document.getElementById(id);
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.querySelector('input, select, textarea, button')?.focus();
        }
        function closeFpoModal(id) {
            const modal = document.getElementById(id);
            if (!modal || modal.classList.contains('hidden')) return;
            modal.classList.add('hidden');
            if (lastFpoTrigger && typeof lastFpoTrigger.focus === 'function') lastFpoTrigger.focus();
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeFpoModal('add-farmer-modal');
                closeFpoModal('edit-fpo-modal');
            }
        });
    </script>
@endsection
