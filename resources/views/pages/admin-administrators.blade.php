@extends('layouts.dashboard')

@section('title', 'Administrators | NxTPerson')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Administrators</p>
    <p class="text-[10.5px] text-slate-600 truncate">Who runs this website</p>
@endsection

@section('dashboard-content')
<div class="space-y-5">
    <x-dashboard.page-header
        title="Administrators"
        context="The main admin adds and removes the other administrators."
        :breadcrumbs="[['label' => 'Admin Portal', 'url' => route('admin.index')], ['label' => 'Administrators']]" />

    @if($errors->any())
        <x-dashboard.alert-banner variant="danger" :message="$errors->first()" />
    @endif

    @if(session('setup_link'))
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 sm:p-5 space-y-2" aria-labelledby="setup-link-heading">
            <h2 id="setup-link-heading" class="text-sm font-bold text-emerald-900">Setup link for {{ session('setup_name') }}</h2>
            <p class="text-xs text-emerald-900">Copy it now and send it only to them. It works once, for 24 hours, and is not shown again.</p>
            <input aria-label="Setup link" type="text" readonly value="{{ session('setup_link') }}" onfocus="this.select()" class="w-full rounded-xl border border-emerald-300 bg-white px-3 py-2.5 text-xs font-mono text-slate-800">
        </section>
    @endif

    @if($isAlone)
        <x-dashboard.alert-banner variant="warning" title="You approve alone."
            message="No second admin is needed while you are the only one who decides about money. Refunds, invoice corrections and dispute settlements you approve alone are recorded below." />
    @elseif(! $isMain)
        <x-dashboard.alert-banner variant="info" message="Only the main admin can add or remove administrators." />
    @endif

    <div class="grid gap-5 {{ $isMain ? 'lg:grid-cols-[minmax(0,1fr)_320px]' : '' }} items-start">
        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm divide-y divide-slate-100" aria-label="All administrators">
            @foreach($admins as $admin)
                <div class="p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900 flex flex-wrap items-center gap-2">
                            <span>{{ $admin->name }}</span>
                            @if($admin->isMainAdmin())<span class="px-2 py-0.5 rounded-full bg-[#0c365b] text-white text-[10px]">Main admin</span>@endif
                            @if($admin->isTechnicalAdmin())<span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-900 text-[10px]">Technical admin</span>@endif
                            @if($admin->isActive())
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px]">Active</span>
                            @elseif($admin->isAwaitingSetup())
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px]">Password not set yet</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[10px]">Suspended</span>
                            @endif
                        </p>
                        <p class="text-xs text-slate-600 break-all">{{ $admin->email }}{{ $admin->phone ? ' · '.$admin->phone : '' }}</p>
                    </div>
                    @if($isMain && ! $admin->isMainAdmin())
                        <div class="flex gap-2">
                            @unless($admin->isActive())
                                <form action="{{ route('admin.administrators.link', $admin) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-[#0c365b] text-xs font-semibold cursor-pointer">New setup link</button>
                                </form>
                            @endunless
                            @unless($admin->isSuspended())
                                <form action="{{ route('admin.administrators.suspend', $admin) }}" method="POST" data-confirm="Stop {{ $admin->name }} from signing in?">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-800 text-xs font-semibold cursor-pointer">Suspend</button>
                                </form>
                            @endunless
                        </div>
                    @endif
                </div>
            @endforeach
        </section>

        @if($isMain)
            <form action="{{ route('admin.administrators.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-3">
                @csrf
                <h2 class="text-sm font-bold text-[#0c365b]">Add an administrator</h2>
                @foreach(['name' => ['Full name', 'text'], 'email' => ['Email', 'email'], 'phone' => ['Mobile number', 'tel']] as $field => [$label, $type])
                    <div>
                        <label for="admin-{{ $field }}" class="block text-xs font-semibold text-slate-700 mb-1">{{ $label }}</label>
                        <input id="admin-{{ $field }}" type="{{ $type }}" name="{{ $field }}" value="{{ old($field) }}" required maxlength="255" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    </div>
                @endforeach
                <label class="flex items-start gap-2 text-xs text-slate-700">
                    <input type="checkbox" name="technical" value="1" @checked(old('technical')) class="mt-0.5 h-4 w-4 rounded border-slate-300">
                    <span><strong>Technical admin.</strong> For repairs: sees everything but cannot approve money.</span>
                </label>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white text-sm font-bold cursor-pointer">Add and create link</button>
                <p class="text-[11px] text-slate-600">They choose their own password with the link.</p>
            </form>
        @endif
    </div>

    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" aria-labelledby="admin-record-heading">
        <h2 id="admin-record-heading" class="px-4 py-3 text-sm font-bold text-[#0c365b] border-b border-slate-200">Record of admin changes</h2>
        <ul class="divide-y divide-slate-100">
            @forelse($actions as $action)
                <li class="px-4 py-3 text-xs flex flex-wrap justify-between gap-x-4 gap-y-1">
                    <span class="text-slate-800">
                        @if(str_starts_with($action->action, \App\Models\AdminActionLog::ALONE))<span class="mr-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold">Approved alone</span>@endif
                        {{ $action->details }}
                    </span>
                    <span class="text-slate-600">{{ $action->actor->name }}, {{ $action->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
                </li>
            @empty
                <li class="px-4 py-6 text-center text-xs text-slate-600">Nothing recorded yet.</li>
            @endforelse
        </ul>
        @if($actions->hasPages())<div class="p-4 border-t border-slate-200">{{ $actions->links() }}</div>@endif
    </section>
</div>
@endsection
