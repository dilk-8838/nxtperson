@extends('layouts.app')

@section('title', 'Account Settings & Profile Management — NxtPerson Agritech')

@section('content')
<div class="bg-slate-50 min-h-screen py-8 sm:py-12">
    <div class="agri-container max-w-5xl mx-auto px-4 sm:px-6 space-y-6">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#0c365b] transition-colors">Home</a>
            <span>/</span>
            <span class="text-slate-800 font-bold">Profile & Account Settings</span>
        </nav>

        <!-- Header Profile Banner Card -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                <div class="flex items-start sm:items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-[#0c365b] text-white flex items-center justify-center text-xl font-black shrink-0 shadow-md">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <h1 class="text-xl sm:text-2xl font-black text-[#0c365b] tracking-tight">
                                {{ $user->name }}
                            </h1>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider
                                @if($user->role === 'farmer') bg-emerald-100 text-emerald-800
                                @elseif($user->role === 'supplier') bg-amber-100 text-amber-800
                                @elseif($user->role === 'buyer') bg-blue-100 text-blue-800
                                @elseif($user->role === 'fpo') bg-teal-100 text-teal-800
                                @else bg-purple-100 text-purple-800 @endif">
                                {{ ucfirst($user->role) }}
                            </span>

                            @if($verificationStatus === 'verified' || $verificationStatus === 'approved')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                    <x-icon name="shield-check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>Verified</span>
                                </span>
                            @elseif($verificationStatus === 'pending')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 animate-pulse">
                                    <x-icon name="clock" class="w-3.5 h-3.5 text-amber-700" />
                                    <span>Pending Verification</span>
                                </span>
                            @elseif($verificationStatus === 'rejected')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-800">
                                    <x-icon name="alert-triangle" class="w-3.5 h-3.5 text-red-700" />
                                    <span>Verification Rejected</span>
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-800 capitalize">
                                    {{ $verificationStatus }}
                                </span>
                            @endif
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500">
                            {{ $user->email }} • {{ $user->phone }} • {{ $user->district ?? 'Gujarat' }}, {{ $user->state ?? 'Gujarat' }}
                        </p>
                    </div>
                </div>

                <!-- Role Dashboard Return Button -->
                <div class="self-start sm:self-auto">
                    @if($user->role === 'farmer')
                        <a href="{{ route('dashboard') }}" class="px-4 py-2.5 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5">
                            <span>Farmer Portal &rarr;</span>
                        </a>
                    @elseif($user->role === 'supplier')
                        <a href="{{ route('supplier.dashboard') }}" class="px-4 py-2.5 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5">
                            <span>Supplier Portal &rarr;</span>
                        </a>
                    @elseif($user->role === 'buyer')
                        <a href="{{ route('buyer.dashboard') }}" class="px-4 py-2.5 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5">
                            <span>Buyer Dashboard &rarr;</span>
                        </a>
                    @elseif($user->role === 'fpo')
                        <a href="{{ route('fpo.dashboard') }}" class="px-4 py-2.5 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5">
                            <span>FPO Portal &rarr;</span>
                        </a>
                    @elseif($user->role === 'admin')
                        <a href="{{ route('admin.index') }}" class="px-4 py-2.5 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5">
                            <span>Admin Portal &rarr;</span>
                        </a>
                    @endif
                </div>
            </div>

            @if(session('success'))
                <div class="mt-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs sm:text-sm flex items-center justify-between">
                    <div class="flex items-center gap-2 font-semibold">
                        <x-icon name="check-circle" class="w-4 h-4 text-emerald-600" />
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 font-bold text-base">&times;</button>
                </div>
            @endif

            @if($errors->any())
                <div class="mt-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 text-xs">
                    <div class="font-bold mb-1 flex items-center gap-1.5">
                        <x-icon name="alert-triangle" class="w-4 h-4 text-red-600" />
                        <span>Please correct the following:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-red-700">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- Verification Status Notice / Re-Submission Card -->
        @if($verificationStatus === 'rejected')
            <div class="p-6 rounded-3xl bg-red-50/90 border border-red-200 text-xs sm:text-sm text-red-900 space-y-4 shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="p-2 rounded-xl bg-red-100 text-red-700 shrink-0">
                        <x-icon name="alert-triangle" class="w-5 h-5" />
                    </span>
                    <div class="space-y-1">
                        <h3 class="font-bold text-sm text-red-950">Verification Notice: Action Required</h3>
                        <p class="text-red-800 text-xs">
                            Your verification application was reviewed and rejected by the platform compliance officers.
                        </p>
                        @if($rejectionReason)
                            <div class="p-3 rounded-xl bg-white/80 border border-red-200 mt-2 font-medium text-xs text-red-900">
                                <strong>Stated Reason:</strong> {{ $rejectionReason }}
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Re-Submission Form -->
                <form action="{{ route('profile.resubmit-verification') }}" method="POST" enctype="multipart/form-data" class="pt-3 border-t border-red-200/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    @csrf
                    <div>
                        <label for="verification_document" class="block text-xs font-bold text-red-950 mb-1">Upload Revised Verification Document (PDF, JPG, PNG up to 5MB):</label>
                        <input type="file" name="verification_document" id="verification_document" required accept=".pdf,.jpg,.jpeg,.png"
                               class="text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#0c365b] file:text-white hover:file:bg-[#071f37] cursor-pointer">
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs transition shadow-xs shrink-0 cursor-pointer">
                        Re-Submit for Verification &rarr;
                    </button>
                </form>
            </div>
        @elseif($verificationStatus === 'pending')
            <div class="p-5 rounded-3xl bg-amber-50/80 border border-amber-200 text-xs text-amber-900 flex items-start gap-3">
                <span class="p-2 rounded-xl bg-amber-100 text-amber-800 shrink-0">
                    <x-icon name="clock" class="w-5 h-5" />
                </span>
                <div class="space-y-1">
                    <h3 class="font-bold text-sm text-amber-950">Verification in Progress</h3>
                    <p class="text-xs text-amber-800">
                        Your submitted credentials and certificates are currently being audited by agricultural verification officers. Certain marketplace publishing privileges will unlock automatically once approved.
                    </p>
                    @if($documentPath)
                        <div class="pt-2">
                            <a href="{{ route('admin.verification-documents.show', ['type' => $user->role, 'id' => ($user->isSupplier() ? $supplierOrg?->id : ($user->isFpo() ? $fpoOrg?->id : ($user->isBuyer() ? $buyerProfile?->id : $farmerProfile?->id)))]) }}" 
                               target="_blank" 
                               class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0c365b] hover:underline">
                                <x-icon name="file-text" class="w-3.5 h-3.5" />
                                <span>Inspect Submitted Verification Document</span>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- 2-Column Configuration Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Left: Personal & Role Specific Information Form (8 cols) -->
            <div class="lg:col-span-8 bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-bold text-[#0c365b] flex items-center gap-2">
                        <x-icon name="user" class="w-5 h-5 text-[#00875a]" />
                        <span>Profile & Operational Credentials</span>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Manage your registered contact information and role-specific agricultural profile</p>
                </div>

                <form action="{{ route('profile.update') }}" method="POST" class="space-y-6">
                    @csrf

                    <!-- Core User Credentials -->
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">1. Personal & Contact Details</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="name" class="block text-xs font-bold text-slate-700 uppercase mb-1">Full Legal Name</label>
                                <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#00875a] outline-none">
                            </div>

                            <div>
                                <label for="phone" class="block text-xs font-bold text-slate-700 uppercase mb-1">Phone Number (10 Digits)</label>
                                <input type="tel" name="phone" id="phone" value="{{ old('phone', $user->phone) }}" required
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#00875a] outline-none">
                            </div>

                            <div>
                                <label for="email" class="block text-xs font-bold text-slate-700 uppercase mb-1">Email Address</label>
                                <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#00875a] outline-none">
                            </div>

                            <div>
                                <label for="district" class="block text-xs font-bold text-slate-700 uppercase mb-1">District</label>
                                <select name="district" id="district" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs bg-white">
                                    @foreach(['Rajkot', 'Anand', 'Banaskantha', 'Surat', 'Mehsana', 'Junagadh', 'Ahmedabad', 'Kheda', 'Vadodara', 'Surendranagar', 'Bhavnagar', 'Amreli'] as $dst)
                                        <option value="{{ $dst }}" {{ old('district', $user->district) === $dst ? 'selected' : '' }}>{{ $dst }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="state" class="block text-xs font-bold text-slate-700 uppercase mb-1">State</label>
                                <input type="text" name="state" id="state" value="{{ old('state', $user->state ?? 'Gujarat') }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">
                            </div>

                            <div>
                                <label for="pincode" class="block text-xs font-bold text-slate-700 uppercase mb-1">Postal Pincode</label>
                                <input type="text" name="pincode" id="pincode" value="{{ old('pincode', $user->pincode) }}"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">
                            </div>
                        </div>
                    </div>

                    <!-- Role-Specific Fields -->
                    @if($user->isFarmer())
                        <div class="pt-4 border-t border-slate-100">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">2. Farm Holding & Cultivation Specifications</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="farm_name" class="block text-xs font-bold text-slate-700 uppercase mb-1">Farm / Holding Name</label>
                                    <input type="text" name="farm_name" id="farm_name" value="{{ old('farm_name', $farmerProfile?->farm_name) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">
                                </div>
                                <div>
                                    <label for="village" class="block text-xs font-bold text-slate-700 uppercase mb-1">Village / Taluka</label>
                                    <input type="text" name="village" id="village" value="{{ old('village', $farmerProfile?->village) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">
                                </div>
                                <div>
                                    <label for="total_acreage" class="block text-xs font-bold text-slate-700 uppercase mb-1">Total Acreage (Acres)</label>
                                    <input type="number" step="0.1" name="total_acreage" id="total_acreage" value="{{ old('total_acreage', $farmerProfile?->total_acreage ?? 5.0) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">
                                </div>
                                <div>
                                    <label for="irrigation_type" class="block text-xs font-bold text-slate-700 uppercase mb-1">Irrigation Method</label>
                                    <select name="irrigation_type" id="irrigation_type" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs bg-white">
                                        @foreach(['drip' => 'Drip (Micro-irrigation)', 'borewell' => 'Borewell / Tube Well', 'canal' => 'Canal Gravity Flow', 'sprinkler' => 'Sprinkler System', 'rainfed' => 'Rainfed'] as $val => $lbl)
                                            <option value="{{ $val }}" {{ old('irrigation_type', $farmerProfile?->irrigation_type) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Cultivated Crops</label>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                        @php
                                            $cultivated = $farmerProfile?->crops_cultivated ?? ['cotton'];
                                        @endphp
                                        @foreach(['cotton' => 'Cotton (Kapas)', 'groundnut' => 'Groundnut (Magfali)', 'wheat' => 'Wheat (Ghau)', 'cumin' => 'Cumin (Jeeru)', 'mustard' => 'Mustard (Rai)', 'potato' => 'Potato (Batata)', 'banana' => 'Banana (Kela)', 'chilli' => 'Chilli (Mirch)'] as $slug => $cName)
                                            <label class="flex items-center gap-2 p-2 rounded-xl border border-slate-200 text-xs cursor-pointer hover:bg-slate-50">
                                                <input type="checkbox" name="crops_cultivated[]" value="{{ $slug }}" {{ in_array($slug, (array)$cultivated) ? 'checked' : '' }} class="rounded text-[#00875a]">
                                                <span>{{ $cName }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div>
                                    <label for="expected_harvest_date" class="block text-xs font-bold text-slate-700 uppercase mb-1">Expected Harvest Date</label>
                                    <input type="date" name="expected_harvest_date" id="expected_harvest_date" value="{{ old('expected_harvest_date', $farmerProfile?->expected_harvest_date?->format('Y-m-d')) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">
                                </div>
                                <div>
                                    <label for="estimated_harvest_quantity" class="block text-xs font-bold text-slate-700 uppercase mb-1">Estimated Yield (Quintals)</label>
                                    <input type="number" step="0.1" name="estimated_harvest_quantity" id="estimated_harvest_quantity" value="{{ old('estimated_harvest_quantity', $farmerProfile?->estimated_harvest_quantity) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">
                                </div>
                            </div>
                        </div>
                    @elseif($user->isSupplier())
                        <div class="pt-4 border-t border-slate-100">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">2. Supplier Enterprise & Licensing</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="business_name" class="block text-xs font-bold text-slate-700 uppercase mb-1">Enterprise Name</label>
                                    <input type="text" name="business_name" id="business_name" value="{{ old('business_name', $supplierOrg?->name) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">
                                </div>
                                <div>
                                    <label for="business_category" class="block text-xs font-bold text-slate-700 uppercase mb-1">Primary Product Category</label>
                                    <select name="business_category" id="business_category" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs bg-white">
                                        @foreach(['seeds' => 'Certified Seeds', 'fertilizers' => 'Fertilizers', 'crop_protection' => 'Crop Protection', 'equipment' => 'Smart Equipment', 'multi_category' => 'Multi-Category Inputs'] as $val => $lbl)
                                            <option value="{{ $val }}" {{ old('business_category', $supplierOrg?->category) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="gst_number" class="block text-xs font-bold text-slate-700 uppercase mb-1">GSTIN</label>
                                    <input type="text" name="gst_number" id="gst_number" value="{{ old('gst_number', $supplierOrg?->gst_number) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs uppercase">
                                </div>
                                <div>
                                    <label for="license_number" class="block text-xs font-bold text-slate-700 uppercase mb-1">Dealer / Manufacturing License</label>
                                    <input type="text" name="license_number" id="license_number" value="{{ old('license_number', $supplierOrg?->license_number) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs uppercase">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="operating_address" class="block text-xs font-bold text-slate-700 uppercase mb-1">Registered Business Address</label>
                                    <textarea name="operating_address" id="operating_address" rows="2"
                                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">{{ old('operating_address', $supplierOrg?->operating_address) }}</textarea>
                                </div>
                            </div>
                        </div>
                    @elseif($user->isBuyer())
                        <div class="pt-4 border-t border-slate-100">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">2. Buyer Procurement Enterprise Details</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="company_name" class="block text-xs font-bold text-slate-700 uppercase mb-1">Company / Firm Name</label>
                                    <input type="text" name="company_name" id="company_name" value="{{ old('company_name', $buyerProfile?->company_name) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">
                                </div>
                                <div>
                                    <label for="buyer_type" class="block text-xs font-bold text-slate-700 uppercase mb-1">Procurement Category</label>
                                    <select name="buyer_type" id="buyer_type" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs bg-white">
                                        @foreach(['processor' => 'Food Processor / Mill', 'exporter' => 'Commodity Exporter', 'wholesaler' => 'Mandi Wholesaler / Stockist', 'retail_chain' => 'Supermarket / Retail Chain', 'trader' => 'Agricultural Trader', 'institutional' => 'Institutional Procurement Entity', 'individual' => 'Direct Bulk Buyer'] as $val => $lbl)
                                            <option value="{{ $val }}" {{ old('buyer_type', $buyerProfile?->buyer_type) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="gst_number" class="block text-xs font-bold text-slate-700 uppercase mb-1">GSTIN</label>
                                    <input type="text" name="gst_number" id="gst_number" value="{{ old('gst_number', $buyerProfile?->gst_number) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs uppercase">
                                </div>
                                <div>
                                    <label for="pan_number" class="block text-xs font-bold text-slate-700 uppercase mb-1">Company PAN</label>
                                    <input type="text" name="pan_number" id="pan_number" value="{{ old('pan_number', $buyerProfile?->pan_number) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs uppercase">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="operating_address" class="block text-xs font-bold text-slate-700 uppercase mb-1">Operational Sourcing Address</label>
                                    <textarea name="operating_address" id="operating_address" rows="2"
                                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">{{ old('operating_address', $buyerProfile?->operating_address) }}</textarea>
                                </div>
                            </div>
                        </div>
                    @elseif($user->isFpo())
                        <div class="pt-4 border-t border-slate-100">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">2. FPO / Cooperative Legal Registration</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="fpo_name" class="block text-xs font-bold text-slate-700 uppercase mb-1">FPO Full Legal Name</label>
                                    <input type="text" name="fpo_name" id="fpo_name" value="{{ old('fpo_name', $fpoOrg?->name) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">
                                </div>
                                <div>
                                    <label for="organization_type" class="block text-xs font-bold text-slate-700 uppercase mb-1">Legal Form</label>
                                    <select name="organization_type" id="organization_type" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs bg-white">
                                        @foreach(['Farmer Producer Company (FPC)' => 'Farmer Producer Company (FPC)', 'Cooperative Society' => 'Cooperative Society', 'Multi-State Cooperative' => 'Multi-State Cooperative', 'Self-Help Group Federation' => 'SHG / JLGs Federation'] as $val => $lbl)
                                            <option value="{{ $val }}" {{ old('organization_type', $fpoOrg?->organization_type) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="registration_number" class="block text-xs font-bold text-slate-700 uppercase mb-1">CIN / Registration No.</label>
                                    <input type="text" name="registration_number" id="registration_number" value="{{ old('registration_number', $fpoOrg?->registration_number) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs uppercase">
                                </div>
                                <div>
                                    <label for="incorporation_year" class="block text-xs font-bold text-slate-700 uppercase mb-1">Incorporation Year</label>
                                    <input type="number" name="incorporation_year" id="incorporation_year" value="{{ old('incorporation_year', $fpoOrg?->incorporation_year) }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="operating_address" class="block text-xs font-bold text-slate-700 uppercase mb-1">Registered Society Office Address</label>
                                    <textarea name="operating_address" id="operating_address" rows="2"
                                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs">{{ old('operating_address', $fpoOrg?->registered_address) }}</textarea>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="pt-4 border-t border-slate-100 flex justify-end">
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-xs shadow-md transition cursor-pointer">
                            Save Profile Changes
                        </button>
                    </div>
                </form>
            </div>

            <!-- Right: Security & Password Update (4 cols) -->
            <div class="lg:col-span-4 space-y-6">
                <!-- Change Password Card -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-bold text-[#0c365b] flex items-center gap-2">
                            <x-icon name="lock" class="w-4 h-4 text-slate-600" />
                            <span>Security & Password</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Change your account access passphrase</p>
                    </div>

                    <form action="{{ route('profile.password') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="current_password" class="block text-xs font-bold text-slate-700 uppercase mb-1">Current Password</label>
                            <input type="password" name="current_password" id="current_password" required
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#0c365b] outline-none">
                        </div>

                        <div>
                            <label for="new_password" class="block text-xs font-bold text-slate-700 uppercase mb-1">New Password</label>
                            <input type="password" name="password" id="new_password" required minlength="8"
                                   placeholder="Min 8 characters"
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#0c365b] outline-none">
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase mb-1">Confirm New Password</label>
                            <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8"
                                   placeholder="Repeat new password"
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#0c365b] outline-none">
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition shadow-xs cursor-pointer">
                            Update Password
                        </button>
                    </form>
                </div>

                <!-- Account Status & Session Card -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-3 text-xs">
                    <h3 class="font-bold text-[#0c365b] uppercase tracking-wider text-[11px]">Account Status</h3>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-600">Access Status:</span>
                        <span class="font-bold text-emerald-700 uppercase">{{ $user->status ?? 'Active' }}</span>
                    </div>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-600">Registered On:</span>
                        <span class="font-bold text-slate-800">{{ $user->created_at->format('M d, Y') }}</span>
                    </div>

                    <form action="{{ route('logout') }}" method="POST" class="pt-2">
                        @csrf
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 font-bold text-xs border border-red-200 transition cursor-pointer flex items-center justify-center gap-1.5">
                            <x-icon name="log-out" class="w-4 h-4" />
                            <span>Sign Out of Account</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

