@extends('layouts.app')

@section('title', __('nav.labels.crops').' | NxTPerson')
@section('meta_description', __('nav.descs.crops'))

@section('content')
<div class="bg-[#fafcf7] py-10 sm:py-14">
    <div class="agri-container space-y-8">
        <div class="max-w-2xl space-y-3">
            <nav class="flex items-center gap-2 text-xs text-[#3f5a47]" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-[#15803d]">{{ __('messages.nav.home') }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('services.agriculture') }}" class="hover:text-[#15803d]">{{ __('messages.nav.agriculture') }}</a>
            </nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-[#14532d] tracking-tight">{{ __('nav.labels.crops') }}</h1>
            <p class="text-sm sm:text-base text-slate-600 leading-relaxed">{{ __('nav.descs.crops') }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($crops as $crop)
                <x-crop-card :crop="$crop" />
            @endforeach
        </div>
    </div>
</div>
@endsection
