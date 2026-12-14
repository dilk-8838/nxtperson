@extends('layouts.app')

@section('title', 'Soil Test Request ' . $soilTestRequest->request_number . ' • NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-12 bg-slate-50 min-h-screen">
    <div class="agri-container max-w-4xl">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 mb-6" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#0c365b] transition-colors">Home</a>
            <span>/</span>
            <a href="{{ route('soil.index') }}" class="hover:text-[#0c365b] transition-colors">Know Your Soil</a>
            <span>/</span>
            <span class="text-slate-900 font-bold">Request {{ $soilTestRequest->request_number }}</span>
        </nav>

        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100 mb-6">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Diagnostic Request Status</span>
                    <h1 class="text-2xl font-black text-[#0c365b]">{{ $soilTestRequest->request_number }}</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Submitted on {{ $soilTestRequest->created_at->format('M d, Y h:i A') }}</p>
                </div>
                <div>
                    <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-black uppercase tracking-wider
                        @if($soilTestRequest->status === 'report_available' || $soilTestRequest->status === 'completed') bg-emerald-100 text-emerald-800
                        @elseif($soilTestRequest->status === 'scheduled') bg-purple-100 text-purple-800
                        @elseif($soilTestRequest->status === 'cancelled') bg-red-100 text-red-800
                        @else bg-amber-100 text-amber-800 @endif">
                        {{ $soilTestRequest->status_label }}
                    </span>
                </div>
            </div>

            <!-- Full Request Lifecycle Timeline -->
            @php
                $stages = [
                    'submitted' => '1. Request Submitted',
                    'under_review' => '2. Under Review',
                    'scheduled' => '3. Scheduled Visit',
                    'sample_collection' => '4. Core Sampling',
                    'testing_in_progress' => '5. Lab Analysis',
                    'report_available' => '6. Report Available',
                ];
                $allKeys = array_keys($stages);
                $currentIndex = array_search($soilTestRequest->status, $allKeys);
                if ($soilTestRequest->status === 'completed') $currentIndex = 6;
                if ($currentIndex === false) $currentIndex = 0;
            @endphp

            <div class="py-4 mb-6">
                <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-4">Request Progress Workflow</h3>
                <div class="grid grid-cols-2 sm:grid-cols-6 gap-2 text-center text-xs">
                    @foreach($stages as $key => $label)
                        @php
                            $stepIdx = array_search($key, $allKeys);
                            $isDone = $stepIdx <= $currentIndex;
                            $isCurrent = $soilTestRequest->status === $key;
                        @endphp
                        <div class="p-2.5 rounded-2xl border @if($isDone) bg-emerald-50 border-emerald-300 text-emerald-950 font-bold @else bg-slate-50 border-slate-200 text-slate-400 @endif">
                            <div class="w-6 h-6 mx-auto mb-1 rounded-full @if($isDone) bg-emerald-600 text-white @else bg-slate-200 text-slate-600 @endif flex items-center justify-center text-xs font-bold">
                                @if($isDone) <x-icon name="check-circle" class="w-4 h-4 inline-block" /> @else {{ $stepIdx + 1 }} @endif
                            </div>
                            <span class="text-[11px] block">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Request Details Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs border-t border-slate-100 pt-6">
                <div class="space-y-3">
                    <h4 class="font-bold text-slate-800 uppercase text-[11px]">Farm & Location Details</h4>
                    <div class="p-4 rounded-2xl bg-slate-50 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Farmer Name:</span>
                            <span class="font-bold text-slate-800">{{ $soilTestRequest->farmer_name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Farm Name:</span>
                            <span class="font-bold text-slate-800">{{ $soilTestRequest->farm_name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Acreage:</span>
                            <span class="font-bold text-slate-800">{{ $soilTestRequest->area_acres }} Acres</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Location:</span>
                            <span class="font-bold text-slate-800">{{ $soilTestRequest->village }}, {{ $soilTestRequest->taluka }}, {{ $soilTestRequest->district }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Target Crop:</span>
                            <span class="font-bold text-emerald-800">{{ $soilTestRequest->current_crop ?? 'N/A' }}</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    <h4 class="font-bold text-slate-800 uppercase text-[11px]">Testing Protocol & Schedule</h4>
                    <div class="p-4 rounded-2xl bg-slate-50 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Diagnostic Package:</span>
                            <span class="font-bold text-slate-800 capitalize">{{ str_replace('_', ' ', $soilTestRequest->testing_package) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Preferred Visit Date:</span>
                            <span class="font-bold text-slate-800">{{ $soilTestRequest->preferred_date ? $soilTestRequest->preferred_date->format('M d, Y') : 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Scheduled Visit:</span>
                            <span class="font-bold text-purple-800">{{ $soilTestRequest->scheduled_at ? $soilTestRequest->scheduled_at->format('M d, Y h:i A') : 'Pending Scheduling' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Assigned Agronomist:</span>
                            <span class="font-bold text-slate-800">Vijay Joshi (Senior Agronomist, Rajkot Hub)</span>
                        </div>
                    </div>
                </div>
            </div>

            @if($soilTestRequest->admin_notes)
                <div class="mt-6 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                    <strong class="font-bold block mb-1">Agronomist & Laboratory Remarks:</strong>
                    {{ $soilTestRequest->admin_notes }}
                </div>
            @endif

            <div class="mt-6 pt-5 border-t border-slate-100 flex items-center justify-between">
                <a href="{{ route('soil.index') }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-xl text-xs transition">
                    &larr; Back to Know Your Soil
                </a>

                @if($soilTestRequest->status === 'report_available' || $soilTestRequest->status === 'completed')
                    <a href="{{ route('soil.report', array_filter(['soilTestRequest' => $soilTestRequest->id, 'gen' => request()->query('gen'), 'epoch' => request()->query('epoch'), 'expires' => request()->query('expires'), 'signature' => request()->query('signature')])) }}" class="px-5 py-2.5 bg-[#00875a] hover:bg-emerald-800 text-white font-bold rounded-xl text-xs transition shadow-md flex items-center gap-2">
                        <x-icon name="file-text" class="w-4 h-4 text-white" />
                        <span>Download Soil Health Card</span>
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
