@props(['errors' => []])

<div role="alert" class="bg-rose-50 border border-rose-200 text-rose-900 rounded-xl px-4 py-3 text-xs space-y-1">
    <p class="font-bold">Please review the following issue(s):</p>
    <ul class="list-disc list-inside space-y-0.5">
        @foreach($errors as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
