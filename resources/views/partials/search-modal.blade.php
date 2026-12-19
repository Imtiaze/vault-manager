<div
    x-data="searchPalette()"
    @keydown.window.ctrl.k.prevent="$store.search.show()"
    @keydown.window.meta.k.prevent="$store.search.show()"
    @keydown.escape.window="$store.search.hide()"
    x-show="$store.search.open"
    x-cloak
    class="fixed inset-0 z-50 flex items-start justify-center p-4 pt-12 md:pt-20 bg-black/60 backdrop-blur-xs"
>
    <div
        @click.outside="$store.search.hide()"
        class="w-full max-w-2xl vault-surface border vault-border rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[80dvh]"
    >
        {{-- Search Input --}}
        <div class="px-4 py-3 border-b vault-border flex items-center gap-3">
            <svg class="w-4 h-4 vault-text-muted shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input
                x-ref="searchInput"
                type="search"
                x-model="query"
                @input="onInput()"
                placeholder="Search anything: TIN, BIN, postal, ERP, bKash, Dhaka Bank..."
                class="flex-1 bg-transparent text-sm vault-text placeholder:text-(--text-muted) focus:outline-none"
            >
            <span x-show="loading" x-cloak class="text-[11px] vault-text-muted">Searching...</span>
            <button
                type="button"
                @click="$store.search.hide()"
                class="px-2 py-1 rounded text-[11px] vault-inner vault-text-muted border vault-border cursor-pointer"
            >
                ESC
            </button>
        </div>

        {{-- Space Filter Pills --}}
        <div class="px-4 py-2 border-b vault-border flex items-center gap-1.5 overflow-x-auto no-scrollbar text-[11px]">
            <button
                type="button"
                @click="selectSpace('')"
                class="px-2.5 py-1 rounded-lg border font-medium whitespace-nowrap transition cursor-pointer"
                :class="spaceId === '' ? 'vault-btn' : 'vault-inner vault-border vault-text-secondary hover:vault-text'"
            >
                All Spaces
            </button>
            @foreach ($sidebarSpaces as $filterSpace)
                <button
                    type="button"
                    @click="selectSpace('{{ $filterSpace->id }}')"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border font-medium whitespace-nowrap transition cursor-pointer"
                    :class="spaceId === '{{ $filterSpace->id }}' ? 'vault-btn' : 'vault-inner vault-border vault-text-secondary hover:vault-text'"
                >
                    <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $filterSpace->color_code }}"></span>
                    <span>{{ $filterSpace->name }}</span>
                </button>
            @endforeach
        </div>

        {{-- Results --}}
        <div class="overflow-y-auto p-3 space-y-4 text-xs">
            <template x-if="query.trim().length < 2">
                <div class="py-8 text-center vault-text-muted">
                    Type at least 2 characters to search across all Spaces, Entries, Metadata, Bank Accounts, and Credentials.
                </div>
            </template>

            <template x-if="query.trim().length >= 2 && !loading && !hasResults">
                <div class="py-8 text-center vault-text-muted">
                    No matching records found for "<span class="vault-text" x-text="query"></span>".
                </div>
            </template>

            {{-- Bank Accounts --}}
            <template x-if="results.bank_accounts.length > 0">
                <div class="space-y-1.5">
                    <div class="px-2 text-[10px] font-semibold uppercase tracking-wider vault-text-muted">Bank Accounts &amp; Wallets</div>
                    <template x-for="acc in results.bank_accounts" :key="'b-' + acc.id">
                        <div class="vault-inner border vault-border rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-3">
                            <a :href="acc.link" class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full shrink-0" :style="`background-color: ${acc.space?.color_code ?? '#6366F1'}`"></span>
                                    <span class="font-semibold vault-text truncate" x-text="acc.institution_name"></span>
                                    <span class="text-[11px] vault-text-muted" x-text="acc.space?.name"></span>
                                </div>
                                <div class="mt-0.5 font-mono vault-text-secondary truncate" x-text="`${acc.account_number}${acc.branch_name ? ' · ' + acc.branch_name : ''}`"></div>
                            </a>
                            <button
                                type="button"
                                @click="window.vaultCopy(acc.account_number, acc.institution_name + ' Account')"
                                class="px-2.5 py-1 rounded-lg vault-btn cursor-pointer shrink-0"
                            >
                                Copy
                            </button>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Entries & Metadata --}}
            <template x-if="results.entries.length > 0">
                <div class="space-y-1.5">
                    <div class="px-2 text-[10px] font-semibold uppercase tracking-wider vault-text-muted">Entries &amp; Quick Facts</div>
                    <template x-for="entry in results.entries" :key="'e-' + entry.id">
                        <div class="vault-inner border vault-border rounded-xl px-3.5 py-2.5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <a :href="entry.link" class="flex items-center gap-2 min-w-0">
                                    <span class="w-2 h-2 rounded-full shrink-0" :style="`background-color: ${entry.space?.color_code ?? '#6366F1'}`"></span>
                                    <span class="font-semibold vault-text hover:underline truncate" x-text="entry.title"></span>
                                    <span class="px-1.5 py-0.5 rounded vault-surface border vault-border text-[10px] vault-text-secondary" x-text="entry.type"></span>
                                    <span class="text-[11px] vault-text-muted truncate" x-text="entry.space?.name"></span>
                                </a>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <template x-if="entry.url">
                                        <button type="button" @click="window.vaultCopy(entry.url, 'URL')" class="px-2 py-1 rounded vault-btn text-[11px] cursor-pointer">Copy URL</button>
                                    </template>
                                    <a :href="entry.link" class="px-2 py-1 rounded vault-btn text-[11px]">Open &rarr;</a>
                                </div>
                            </div>

                            <template x-if="entry.metadata && Object.keys(entry.metadata).length > 0">
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="[k, v] in Object.entries(entry.metadata)" :key="k">
                                        <button
                                            type="button"
                                            @click="window.vaultCopy(v, k)"
                                            title="Click to copy"
                                            class="px-2 py-1 rounded-lg vault-surface border vault-border text-[11px] hover:border-indigo-500/50 transition cursor-pointer flex items-center gap-1.5"
                                        >
                                            <span class="vault-text-muted" x-text="k.replace(/_/g, ' ') + ':'"></span>
                                            <span class="vault-text font-medium" x-text="typeof v === 'object' ? JSON.stringify(v) : v"></span>
                                        </button>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Credentials (Labels & URLs only — secrets stay hidden) --}}
            <template x-if="results.credentials.length > 0">
                <div class="space-y-1.5">
                    <div class="px-2 text-[10px] font-semibold uppercase tracking-wider vault-text-muted">Credentials (Secrets Masked)</div>
                    <template x-for="cred in results.credentials" :key="'c-' + cred.id">
                        <a :href="cred.link" class="vault-inner border vault-border rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-3 hover:border-[#3B4252] transition">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full shrink-0" :style="`background-color: ${cred.space?.color_code ?? '#6366F1'}`"></span>
                                    <span class="font-semibold vault-text truncate" x-text="cred.label"></span>
                                    <span class="text-[11px] vault-text-muted" x-text="cred.space?.name"></span>
                                </div>
                                <div class="mt-0.5 font-mono vault-text-muted truncate" x-text="cred.host_or_url || cred.database_name || cred.type"></div>
                            </div>
                            <span class="text-[11px] vault-text-secondary shrink-0">Go to Vault &rarr;</span>
                        </a>
                    </template>
                </div>
            </template>

            {{-- Partners --}}
            <template x-if="results.partners.length > 0">
                <div class="space-y-1.5">
                    <div class="px-2 text-[10px] font-semibold uppercase tracking-wider vault-text-muted">Partners</div>
                    <template x-for="partner in results.partners" :key="'p-' + partner.id">
                        <div class="vault-inner border vault-border rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-3">
                            <a :href="partner.link" class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full shrink-0" :style="`background-color: ${partner.space?.color_code ?? '#6366F1'}`"></span>
                                    <span class="font-semibold vault-text truncate" x-text="partner.name"></span>
                                    <span class="text-[11px] vault-text-muted" x-text="partner.role || partner.space?.name"></span>
                                </div>
                                <div class="mt-0.5 vault-text-secondary truncate" x-text="[partner.phone, partner.email].filter(Boolean).join(' · ')"></div>
                            </a>
                            <template x-if="partner.phone">
                                <button type="button" @click="window.vaultCopy(partner.phone, 'Phone')" class="px-2.5 py-1 rounded-lg vault-btn cursor-pointer shrink-0">Copy Phone</button>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>
</div>
