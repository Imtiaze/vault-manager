@extends('layouts.app')

@section('title', $partner->name . ' — ' . $space->name)

@section('content')
@include('partials.space-header')

<div class="space-y-6">
    <div>
        <a href="{{ route('spaces.partners.index', $space) }}" class="inline-flex items-center gap-1.5 text-xs vault-text-secondary hover:vault-text transition">
            &larr; Back to {{ $space->name }} Partners
        </a>
    </div>

    {{-- Portion 1: Client Details --}}
    <div x-data="partnerNid('{{ route('partners.reveal-nid', $partner) }}')" style="--space-color: {{ $space->color_code }}" class="vault-surface border vault-border rounded-xl p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h2 class="text-lg sm:text-xl font-semibold vault-text">{{ $partner->name }}</h2>
                    @if ($partner->role)
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-medium space-badge">{{ $partner->role }}</span>
                    @endif
                </div>
                @if ($partner->notes)
                    <p class="text-xs vault-text-secondary pt-1 whitespace-pre-line">{{ $partner->notes }}</p>
                @endif
            </div>

            <button
                @click="reveal()"
                :disabled="loading"
                type="button"
                class="px-3 py-1.5 rounded-lg text-xs font-medium border transition cursor-pointer shrink-0"
                :class="revealed ? 'bg-amber-500/10 border-amber-500/40 text-amber-300' : 'vault-btn'"
            >
                <span x-show="!loading && !revealed">Reveal NID</span>
                <span x-show="loading" x-cloak>Loading...</span>
                <span x-show="!loading && revealed" x-cloak x-text="`Hide (${countdown}s)`"></span>
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 text-xs">
            @if ($partner->phone)
                <div class="vault-inner border vault-border rounded-lg px-3 py-2 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[10px] uppercase tracking-wider vault-text-muted">Phone</div>
                        <div class="vault-text font-mono truncate">{{ $partner->phone }}</div>
                    </div>
                    <button type="button" onclick="window.vaultCopy(@js($partner->phone), 'Phone')" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer shrink-0">Copy</button>
                </div>
            @endif
            @if ($partner->email)
                <div class="vault-inner border vault-border rounded-lg px-3 py-2 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[10px] uppercase tracking-wider vault-text-muted">Email</div>
                        <div class="vault-text truncate">{{ $partner->email }}</div>
                    </div>
                    <button type="button" onclick="window.vaultCopy(@js($partner->email), 'Email')" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer shrink-0">Copy</button>
                </div>
            @endif
            @if ($partner->address)
                <div class="sm:col-span-2 lg:col-span-1 vault-inner border vault-border rounded-lg px-3 py-2 flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[10px] uppercase tracking-wider vault-text-muted">Address</div>
                        <div class="vault-text break-words">{{ $partner->address }}</div>
                    </div>
                    <button type="button" onclick="window.vaultCopy(@js($partner->address), 'Address')" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer shrink-0">Copy</button>
                </div>
            @endif
        </div>

        <div x-show="revealed" x-cloak class="vault-inner border border-amber-500/30 rounded-lg px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
            <span class="vault-text-secondary">NID / Voter ID:</span>
            <div class="flex items-center gap-3">
                <span class="font-mono text-amber-300 font-semibold" x-text="nid"></span>
                <button type="button" @click="if (nid && nid !== 'Not provided') window.vaultCopy(nid, 'NID')" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer">Copy</button>
            </div>
        </div>
    </div>

    {{-- Portion 2: Linked Project & Its Portioned Infrastructure --}}
    @if ($partner->entry)
        @php
            $proj = $partner->entry;
            $projMeta = collect($proj->metadata ?? [])->except(['progress', 'syllabus']);
            $hostingDbCreds = $proj->credentials->whereIn('credential_type', ['hosting', 'database']);
            $smsCreds = $proj->credentials->where('credential_type', 'sms_gateway');
            $paymentCreds = $proj->credentials->where('credential_type', 'payment_gateway');
            $otherCreds = $proj->credentials->reject(fn ($c) => in_array($c->credential_type, ['hosting', 'database', 'sms_gateway', 'payment_gateway'], true));
        @endphp

        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold vault-text">Linked Project: {{ $proj->title }}</h3>
                <a href="{{ route('spaces.entries.show', [$space, $proj]) }}" class="px-3 py-1.5 rounded-lg vault-btn text-xs">
                    Open Full Project &rarr;
                </a>
            </div>

            <div class="vault-surface border vault-border rounded-xl p-5 space-y-3">
                @if ($proj->url)
                    <div class="flex items-center gap-2 flex-wrap text-xs">
                        <span class="vault-text-muted">Live URL:</span>
                        <a href="{{ $proj->url }}" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:underline break-all">{{ $proj->url }} &#8599;</a>
                        <button type="button" onclick="window.vaultCopy(@js($proj->url), 'URL')" class="text-[11px] vault-text-muted hover:vault-text cursor-pointer">Copy</button>
                    </div>
                @endif
                @if ($projMeta->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                        @foreach ($projMeta as $mKey => $mVal)
                            @php
                                $valStr = is_array($mVal) ? json_encode($mVal) : (string) $mVal;
                                $isUrl = str_starts_with($valStr, 'http://') || str_starts_with($valStr, 'https://');
                            @endphp
                            <div class="px-3 py-2 rounded-lg vault-inner border vault-border text-xs flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-[10px] uppercase tracking-wider vault-text-muted">{{ str_replace('_', ' ', $mKey) }}</div>
                                    @if ($isUrl)
                                        <a href="{{ $valStr }}" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:underline font-medium break-all mt-0.5 block">{{ $valStr }} &#8599;</a>
                                    @else
                                        <div class="vault-text font-medium break-words mt-0.5">{{ $valStr }}</div>
                                    @endif
                                </div>
                                <button type="button" onclick="window.vaultCopy(@js($valStr), @js(str_replace('_', ' ', $mKey)))" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer shrink-0">Copy</button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($hostingDbCreds->isNotEmpty())
                <div class="space-y-2">
                    <h4 class="text-xs font-semibold uppercase tracking-wider vault-text-muted">cPanel, Hosting &amp; Database</h4>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach ($hostingDbCreds as $credential)
                            @include('partials.credential-card', ['credential' => $credential, 'space' => $space])
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($smsCreds->isNotEmpty())
                <div class="space-y-2">
                    <h4 class="text-xs font-semibold uppercase tracking-wider vault-text-muted">SMS Gateways</h4>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach ($smsCreds as $credential)
                            @include('partials.credential-card', ['credential' => $credential, 'space' => $space])
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($paymentCreds->isNotEmpty())
                <div class="space-y-2">
                    <h4 class="text-xs font-semibold uppercase tracking-wider vault-text-muted">Payment Gateways</h4>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach ($paymentCreds as $credential)
                            @include('partials.credential-card', ['credential' => $credential, 'space' => $space])
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($otherCreds->isNotEmpty())
                <div class="space-y-2">
                    <h4 class="text-xs font-semibold uppercase tracking-wider vault-text-muted">Other Logins &amp; APIs</h4>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach ($otherCreds as $credential)
                            @include('partials.credential-card', ['credential' => $credential, 'space' => $space])
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    @endif

    {{-- Client Documents --}}
    @include('partials.attachments', [
        'attachableType' => 'partner',
        'attachableId' => $partner->id,
        'attachments' => $partner->attachments,
        'title' => 'Client Documents (NID / Agreements)',
    ])
</div>
@endsection
