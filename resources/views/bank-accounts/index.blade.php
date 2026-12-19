@extends('layouts.app')

@section('title', 'Bank Accounts — ' . $space->name)

@section('content')
@include('partials.space-header')

@php
    $accountTypes = [
        'bank' => 'Bank Account',
        'mobile_wallet' => 'Mobile Wallet',
        'global_payment' => 'Global Payment',
        'card' => 'Card',
    ];
@endphp

<div
    x-data="{
        search: '',
        modalOpen: false,
        isEdit: false,
        actionUrl: '{{ route('spaces.bank-accounts.store', $space) }}',
        form: {
            institution_name: '',
            account_type: 'bank',
            account_holder: '',
            account_number: '',
            branch_name: '',
            routing_number: '',
            swift_code: '',
            currency: 'BDT',
            ibanking_username: '',
            ibanking_password: '',
            card_number: '',
            card_expiry: '',
            pin_or_tpin: '',
            notes: ''
        },
        openCreate() {
            this.isEdit = false;
            this.actionUrl = '{{ route('spaces.bank-accounts.store', $space) }}';
            this.form = {
                institution_name: '',
                account_type: '{{ $type ?: 'bank' }}',
                account_holder: '',
                account_number: '',
                branch_name: '',
                routing_number: '',
                swift_code: '',
                currency: 'BDT',
                ibanking_username: '',
                ibanking_password: '',
                card_number: '',
                card_expiry: '',
                pin_or_tpin: '',
                notes: ''
            };
            this.modalOpen = true;
        },
        openEdit(url, acc) {
            this.isEdit = true;
            this.actionUrl = url;
            this.form = {
                institution_name: acc.institution_name ?? '',
                account_type: acc.account_type ?? 'bank',
                account_holder: acc.account_holder ?? '',
                account_number: acc.account_number ?? '',
                branch_name: acc.branch_name ?? '',
                routing_number: acc.routing_number ?? '',
                swift_code: acc.swift_code ?? '',
                currency: acc.currency ?? 'BDT',
                ibanking_username: '',
                ibanking_password: '',
                card_number: '',
                card_expiry: acc.card_expiry ?? '',
                pin_or_tpin: '',
                notes: acc.notes ?? ''
            };
            this.modalOpen = true;
        }
    }"
    class="space-y-6"
>
    {{-- Filter Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('spaces.bank-accounts.index', $space) }}"
                class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ !$type ? 'vault-btn' : 'vault-surface vault-border vault-text-secondary hover:vault-text' }}"
            >
                All
            </a>
            @foreach ($accountTypes as $typeKey => $typeLabel)
                <a
                    href="{{ route('spaces.bank-accounts.index', [$space, 'type' => $typeKey]) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ $type === $typeKey ? 'vault-btn' : 'vault-surface vault-border vault-text-secondary hover:vault-text' }}"
                >
                    {{ $typeLabel }}
                </a>
            @endforeach
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <input
                type="search"
                x-model="search"
                placeholder="Search bank or wallet..."
                class="w-full sm:w-48 px-3 py-2 rounded-xl vault-input text-xs min-h-[40px]"
            >
            <button
                @click="openCreate()"
                type="button"
                class="px-3.5 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer shrink-0 min-h-[40px]"
            >
                + Add Account
            </button>
        </div>
    </div>

    {{-- Bank Account Cards (Blink-of-an-eye Quick Info + Masked Secrets) --}}
    @if ($bankAccounts->isEmpty())
        <div class="vault-surface border vault-border rounded-xl p-8 text-center text-sm vault-text-muted">
            No bank accounts or wallets added in this space yet.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach ($bankAccounts as $account)
                @php
                    $accSearch = strtolower(implode(' ', array_filter([
                        $account->institution_name,
                        $account->account_number,
                        $account->account_holder,
                        $account->branch_name,
                        $account->routing_number,
                        $account->swift_code,
                    ])));
                @endphp
                <div
                    x-data="bankAccountCard('{{ route('bank-accounts.reveal', $account) }}')"
                    x-show="!search.trim() || @js($accSearch).includes(search.trim().toLowerCase())"
                    style="--space-color: {{ $space->color_code }}"
                    class="vault-surface border vault-border rounded-xl p-5 space-y-4 flex flex-col justify-between"
                >
                    <div class="space-y-3">
                        {{-- Header --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-base font-semibold vault-text truncate">{{ $account->institution_name }}</h3>
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium space-badge">
                                        {{ $accountTypes[$account->account_type] ?? ucfirst($account->account_type) }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-mono vault-inner vault-text-secondary border vault-border">
                                        {{ $account->currency }}
                                    </span>
                                </div>
                                @if ($account->account_holder)
                                    <p class="mt-1 text-xs vault-text-secondary">{{ $account->account_holder }}</p>
                                @endif
                            </div>

                            <button
                                @click="reveal()"
                                :disabled="loading"
                                type="button"
                                class="px-3 py-1.5 rounded-lg text-xs font-medium border transition cursor-pointer shrink-0"
                                :class="revealed ? 'bg-amber-500/10 border-amber-500/40 text-amber-300' : 'vault-btn'"
                            >
                                <span x-show="!loading && !revealed">Reveal Secrets</span>
                                <span x-show="loading" x-cloak>Loading...</span>
                                <span x-show="!loading && revealed" x-cloak x-text="`Hide (${countdown}s)`"></span>
                            </button>
                        </div>

                        {{-- Always-Visible Account Number (Blink of an eye + 1-click Copy) --}}
                        <div class="vault-inner border vault-border rounded-lg px-3.5 py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[10px] uppercase tracking-wider vault-text-muted">Account / Wallet Number</div>
                                <div class="text-sm font-semibold font-mono vault-text truncate">{{ $account->account_number }}</div>
                            </div>
                            <button
                                @click="copyPlain(@js($account->account_number), 'Account Number')"
                                type="button"
                                class="px-2.5 py-1 rounded-lg vault-btn text-xs cursor-pointer shrink-0"
                            >
                                Copy
                            </button>
                        </div>

                        {{-- Branch / Routing / SWIFT --}}
                        @if ($account->branch_name || $account->routing_number || $account->swift_code)
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                                @if ($account->branch_name)
                                    <div class="vault-inner border vault-border rounded-lg px-3 py-2">
                                        <div class="text-[10px] uppercase tracking-wider vault-text-muted">Branch</div>
                                        <div class="vault-text truncate">{{ $account->branch_name }}</div>
                                    </div>
                                @endif
                                @if ($account->routing_number)
                                    <div class="vault-inner border vault-border rounded-lg px-3 py-2 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="text-[10px] uppercase tracking-wider vault-text-muted">Routing</div>
                                            <div class="vault-text font-mono truncate">{{ $account->routing_number }}</div>
                                        </div>
                                        <button @click="copyPlain(@js($account->routing_number), 'Routing No.')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer shrink-0">Copy</button>
                                    </div>
                                @endif
                                @if ($account->swift_code)
                                    <div class="vault-inner border vault-border rounded-lg px-3 py-2 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="text-[10px] uppercase tracking-wider vault-text-muted">SWIFT</div>
                                            <div class="vault-text font-mono truncate">{{ $account->swift_code }}</div>
                                        </div>
                                        <button @click="copyPlain(@js($account->swift_code), 'SWIFT Code')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer shrink-0">Copy</button>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Masked / Revealed Secrets (iBanking, Card, PIN) --}}
                        <div x-show="revealed" x-cloak class="vault-inner border border-amber-500/30 rounded-lg p-3 space-y-2 text-xs">
                            <div class="text-[10px] uppercase tracking-wider text-amber-300 font-semibold">Encrypted Secrets</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div class="flex items-center justify-between gap-2 vault-surface border vault-border rounded px-2.5 py-1.5">
                                    <div class="min-w-0">
                                        <span class="vault-text-muted block text-[10px]">iBanking User</span>
                                        <span class="font-mono vault-text truncate block" x-text="secrets.ibanking_username || '—'"></span>
                                    </div>
                                    <button @click="copyPlain(secrets.ibanking_username, 'iBanking User')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer">Copy</button>
                                </div>
                                <div class="flex items-center justify-between gap-2 vault-surface border vault-border rounded px-2.5 py-1.5">
                                    <div class="min-w-0">
                                        <span class="vault-text-muted block text-[10px]">iBanking Password</span>
                                        <span class="font-mono vault-text truncate block" x-text="secrets.ibanking_password || '—'"></span>
                                    </div>
                                    <button @click="copyPlain(secrets.ibanking_password, 'iBanking Password')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer">Copy</button>
                                </div>
                                <div class="flex items-center justify-between gap-2 vault-surface border vault-border rounded px-2.5 py-1.5">
                                    <div class="min-w-0">
                                        <span class="vault-text-muted block text-[10px]">Card No. <span x-show="secrets.card_expiry" x-text="`(${secrets.card_expiry})`"></span></span>
                                        <span class="font-mono vault-text truncate block" x-text="secrets.card_number || '—'"></span>
                                    </div>
                                    <button @click="copyPlain(secrets.card_number, 'Card Number')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer">Copy</button>
                                </div>
                                <div class="flex items-center justify-between gap-2 vault-surface border vault-border rounded px-2.5 py-1.5">
                                    <div class="min-w-0">
                                        <span class="vault-text-muted block text-[10px]">PIN / TPIN</span>
                                        <span class="font-mono vault-text truncate block" x-text="secrets.pin_or_tpin || '—'"></span>
                                    </div>
                                    <button @click="copyPlain(secrets.pin_or_tpin, 'PIN / TPIN')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer">Copy</button>
                                </div>
                            </div>
                        </div>

                        @if ($account->notes)
                            <p class="text-xs vault-text-secondary">{{ $account->notes }}</p>
                        @endif

                        {{-- Optional Collapsible Attachments --}}
                        @if ($account->attachments->isNotEmpty())
                            @include('partials.attachments', [
                                'attachableType' => 'bank_account',
                                'attachableId' => $account->id,
                                'attachments' => $account->attachments,
                                'title' => 'Account Documents',
                            ])
                        @else
                            <div x-data="{ showUpload: false }">
                                <button type="button" @click="showUpload = !showUpload" class="text-[11px] vault-text-muted hover:vault-text cursor-pointer" x-text="showUpload ? 'Hide attachment form' : '+ Attach cheque / card / statement'"></button>
                                <div x-show="showUpload" x-cloak class="mt-2">
                                    @include('partials.attachments', [
                                        'attachableType' => 'bank_account',
                                        'attachableId' => $account->id,
                                        'attachments' => $account->attachments,
                                        'title' => 'Account Documents',
                                    ])
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="pt-3 border-t vault-border flex items-center justify-between gap-2 text-xs">
                        <form method="POST" action="{{ route('spaces.bank-accounts.toggle-pin', [$space, $account]) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="px-2.5 py-1 rounded-lg border vault-border transition cursor-pointer {{ $account->is_pinned ? 'bg-indigo-500/15 border-indigo-500/40 text-indigo-300' : 'vault-text-muted hover:vault-text' }}">
                                {{ $account->is_pinned ? 'Pinned' : 'Pin' }}
                            </button>
                        </form>
                        <div class="flex items-center gap-2">
                            <button
                                @click="openEdit('{{ route('spaces.bank-accounts.update', [$space, $account]) }}', @js($account))"
                                type="button"
                                class="px-2.5 py-1 rounded-lg vault-btn cursor-pointer"
                            >
                                Edit
                            </button>
                            <form method="POST" action="{{ route('spaces.bank-accounts.destroy', [$space, $account]) }}" onsubmit="return confirm('Delete this bank account?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded-lg text-rose-400 hover:bg-rose-500/10 transition cursor-pointer">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Create/Edit Modal --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs">
        <div
            @click.outside="modalOpen = false"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));"
            class="w-full max-w-lg vault-surface border vault-border rounded-t-2xl md:rounded-2xl p-6 md:pb-6 space-y-4 max-h-[90dvh] overflow-y-auto md:my-8"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold vault-text" x-text="isEdit ? 'Edit Bank / Wallet' : 'Add Bank / Wallet'"></h2>
                <button @click="modalOpen = false" class="vault-text-secondary hover:vault-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center -mr-2">&times;</button>
            </div>

            <form :action="actionUrl" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Bank / Wallet Name</label>
                        <input type="text" name="institution_name" x-model="form.institution_name" required placeholder="Dhaka Bank, bKash, Payoneer" class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Type</label>
                        <x-select name="account_type" x-model="form.account_type" placeholder="" :options="$accountTypes" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Account / Wallet Number</label>
                        <input type="text" name="account_number" x-model="form.account_number" required class="w-full px-3 py-2 rounded-xl vault-input text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Currency</label>
                        <input type="text" name="currency" x-model="form.currency" placeholder="BDT" class="w-full px-3 py-2 rounded-xl vault-input text-sm font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Account Holder</label>
                        <input type="text" name="account_holder" x-model="form.account_holder" class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Branch Name</label>
                        <input type="text" name="branch_name" x-model="form.branch_name" class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Routing Number</label>
                        <input type="text" name="routing_number" x-model="form.routing_number" class="w-full px-3 py-2 rounded-xl vault-input text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">SWIFT Code</label>
                        <input type="text" name="swift_code" x-model="form.swift_code" class="w-full px-3 py-2 rounded-xl vault-input text-sm font-mono">
                    </div>
                </div>

                <div class="p-3.5 rounded-xl vault-inner border vault-border space-y-3">
                    <div class="text-xs font-semibold vault-text">Encrypted Secrets (Optional — masked by default)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] vault-text-secondary mb-1">iBanking Username</label>
                            <input type="text" name="ibanking_username" x-model="form.ibanking_username" class="w-full px-2.5 py-1.5 rounded-lg vault-input text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] vault-text-secondary mb-1">iBanking Password</label>
                            <x-password-input name="ibanking_password" x-model="form.ibanking_password" class="px-2.5 py-1.5 text-xs font-mono" />
                        </div>
                        <div>
                            <label class="block text-[11px] vault-text-secondary mb-1">Card Number</label>
                            <input type="text" name="card_number" x-model="form.card_number" class="w-full px-2.5 py-1.5 rounded-lg vault-input text-xs font-mono">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] vault-text-secondary mb-1">Expiry</label>
                                <input type="text" name="card_expiry" x-model="form.card_expiry" placeholder="MM/YY" class="w-full px-2.5 py-1.5 rounded-lg vault-input text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] vault-text-secondary mb-1">PIN / TPIN</label>
                                <x-password-input name="pin_or_tpin" x-model="form.pin_or_tpin" class="px-2.5 py-1.5 text-xs font-mono" />
                            </div>
                        </div>
                    </div>
                    <p x-show="isEdit" class="text-[11px] vault-text-muted">Leave secret fields blank to keep existing values.</p>
                </div>

                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">Notes</label>
                    <textarea name="notes" x-model="form.notes" rows="2" class="w-full px-3 py-2 rounded-xl vault-input text-sm"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer">Save Account</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
