@extends('layouts.farmer-app')

@section('title', 'Get Crop Advisory — NxtPerson')

@section('content')
<div class="max-w-3xl mx-auto py-2 sm:py-4 space-y-5">

    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-amber-700 via-emerald-800 to-teal-900 rounded-3xl p-5 sm:p-7 text-white shadow-md relative overflow-hidden">
        <div class="relative z-10">
            <div class="inline-flex items-center gap-1.5 bg-white/20 backdrop-blur-xs text-white text-xs font-bold px-3 py-1 rounded-full mb-2">
                <x-icon name="microscope" class="w-4 h-4 inline-block text-white" /> AI Agronomic Diagnostics
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                {{ __('messages.farmer_app.action_advisory') }}
            </h1>
            <p class="text-emerald-100/90 text-xs sm:text-sm mt-1 max-w-xl">
                Upload crop photographs or describe pest & disease symptoms for automated diagnosis and agronomist-reviewed guidance.
            </p>
        </div>
    </div>

    <!-- Latest Diagnostic Result Box (Displayed when just generated) -->
    @if(isset($latestResult))
        <div class="bg-white rounded-3xl p-6 border-2 border-emerald-500 shadow-md space-y-4 animate-fadeIn">
            <div class="flex items-center justify-between pb-3 border-b border-stone-200">
                <div class="flex items-center gap-2">
                    <span class="text-2xl"><x-icon name="file-text" class="w-6 h-6 inline-block" /></span>
                    <div>
                        <span class="text-xs font-bold text-emerald-800 uppercase tracking-wider block">Diagnostic Report</span>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">{{ $latestResult->ticket_number }}</h2>
                    </div>
                </div>
                <span class="text-xs bg-emerald-100 text-emerald-900 font-bold px-3 py-1 rounded-full">
                    {{ $latestResult->ai_confidence }}
                </span>
            </div>

            <!-- Identified Disease/Issue -->
            <div class="bg-emerald-50/70 rounded-2xl p-4 border border-emerald-200/80">
                <span class="text-xs font-bold text-emerald-800 uppercase tracking-wider">Identified Condition</span>
                <h3 class="text-base sm:text-lg font-extrabold text-slate-900 mt-0.5">
                    {{ $latestResult->ai_diagnosis_title }}
                </h3>
                <p class="text-xs sm:text-sm text-stone-700 mt-1 leading-relaxed">
                    {{ $latestResult->ai_diagnosis_description }}
                </p>
            </div>

            <!-- Recommended Next Steps & IPM -->
            <div class="bg-stone-50 rounded-2xl p-4 border border-stone-200">
                <span class="text-xs font-bold text-stone-700 uppercase tracking-wider flex items-center gap-1.5">
                    <span><x-icon name="bolt" class="w-4 h-4 inline-block" /></span> Recommended Action & IPM Schedule
                </span>
                <p class="text-xs sm:text-sm text-stone-800 mt-1 leading-relaxed font-medium">
                    {{ $latestResult->ai_recommended_solution }}
                </p>
            </div>

            <!-- Demonstration Notice -->
            <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-xs text-amber-900 flex items-start gap-2">
                <span class="text-base"><x-icon name="info" class="w-5 h-5 inline-block" /></span>
                <span>
                    <strong>Agronomic Notice:</strong> This preliminary assessment is mapped from symptom rule bases. Always consult local Krishi Vigyan Kendra (KVK) or an extension agronomist before applying high-potency chemical inputs.
                </span>
            </div>
        </div>
    @endif

    <!-- Advisory Submission Form -->
    <form action="{{ route('farmer.advisory.store') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-3xl p-5 sm:p-7 border border-stone-200/90 shadow-sm space-y-4">
        @csrf

        <h2 class="text-base font-extrabold text-slate-900 border-b border-stone-100 pb-2">
            Submit New Crop Problem for Diagnosis
        </h2>

        <!-- Crop Selection -->
        <div>
            <label class="block text-xs font-bold text-stone-700 mb-1.5">
                Select Affected Crop <span class="text-red-500">*</span>
            </label>
            <select aria-label="Select Affected Crop" name="crop_slug" class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs sm:text-sm font-medium focus:outline-hidden focus:ring-2 focus:ring-emerald-500">
                @foreach($allCrops as $c)
                    <option value="{{ $c->slug }}" {{ $selectedCrop === $c->slug ? 'selected' : '' }}>
                        {{ $c->localized_name }} ({{ $c->en_name }})
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Common Symptoms Quick Select -->
        <div>
            <label class="block text-xs font-bold text-stone-700 mb-1.5">
                Observed Symptom Type
            </label>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                @php
                    $symptoms = [
                        'curl' => 'Leaf Curling / Cupping',
                        'bollworm' => 'Boll or Fruit Borer',
                        'blight' => 'Leaf Blight / Spotting',
                        'yellowing' => 'Chlorosis / Yellow Leaves',
                        'wilting' => 'Fusarium / Root Wilting',
                        'mites' => 'Thrips & Yellow Mites',
                    ];
                @endphp
                @foreach($symptoms as $key => $label)
                    <label class="cursor-pointer border border-stone-200 rounded-xl p-2.5 text-center text-xs font-semibold bg-stone-50 hover:bg-emerald-50 hover:border-emerald-300 has-checked:bg-emerald-100 has-checked:border-emerald-600 has-checked:text-emerald-900 transition-colors">
                        <input type="radio" name="symptom_key" value="{{ $key }}" class="sr-only" {{ $loop->first ? 'checked' : '' }}>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <!-- Issue Description -->
        <div>
            <label class="block text-xs font-bold text-stone-700 mb-1.5">
                Describe the Problem <span class="text-red-500">*</span>
            </label>
            <textarea aria-label="Describe the Problem" name="issue_description" 
                      rows="3" 
                      required
                      placeholder="e.g. પાંદડા પીળા પડીને કિનારીથી સુકાઈ રહ્યા છે. નવી કળીઓ ખરી પડે છે..." 
                      class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs sm:text-sm font-medium focus:outline-hidden focus:ring-2 focus:ring-emerald-500"></textarea>
            <span class="text-[11px] text-stone-500">Accepted in Gujarati, Hindi or English.</span>
        </div>

        <!-- Photo Upload -->
        <div>
            <label class="block text-xs font-bold text-stone-700 mb-1.5">
                Upload Plant Photograph <span class="text-stone-500 font-normal">(Optional, max 4MB)</span>
            </label>
            <input aria-label="Upload Plant Photograph (Optional, max 4MB)" type="file" name="photo" accept="image/*" class="w-full text-xs text-stone-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer border border-stone-200 rounded-xl p-1 bg-stone-50">
        </div>

        <!-- Submit Button -->
        <div class="pt-3">
            <button type="submit" class="w-full py-3 bg-emerald-700 hover:bg-emerald-800 active:scale-98 text-white font-extrabold text-sm rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
                <x-icon name="microscope" class="w-4 h-4 inline-block text-white" />
                <span>Run Crop Diagnostic Assessment</span>
            </button>
        </div>

    </form>

    <!-- Past Advisory Tickets History -->
    @if($pastTickets->isNotEmpty())
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-stone-200/90 shadow-sm space-y-3">
            <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">
                Recent Diagnostic Tickets for Your Farm
            </h3>
            <div class="space-y-2.5">
                @foreach($pastTickets as $ticket)
                    <div class="p-3.5 bg-stone-50 rounded-2xl border border-stone-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-extrabold text-slate-900">{{ $ticket->ticket_number }}</span>
                                <span class="text-[10px] bg-emerald-100 text-emerald-800 font-bold px-2 py-0.2 rounded-full uppercase">
                                    {{ $ticket->crop_slug }}
                                </span>
                            </div>
                            <h4 class="text-xs sm:text-sm font-bold text-emerald-900 mt-1">
                                {{ $ticket->ai_diagnosis_title }}
                            </h4>
                            <p class="text-[11px] text-stone-500 line-clamp-1 mt-0.5">
                                {{ $ticket->issue_description }}
                            </p>
                        </div>
                        <div class="text-left sm:text-right flex-shrink-0">
                            <span class="text-[10px] text-stone-500 block">{{ $ticket->created_at->format('M d, Y') }}</span>
                            <span class="text-[11px] font-bold text-emerald-700"><x-icon name="check-circle" class="w-4 h-4 inline-block" /> Reviewed</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection

