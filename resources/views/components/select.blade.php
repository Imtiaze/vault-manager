@props([
    'name' => '',
    'options' => [],
    'value' => '',
    'placeholder' => 'Select...',
    'triggerClass' => '',
])

<div
    x-data="{
        open: false,
        dropUp: false,
        value: @js((string) $value),
        options: @js(collect($options)->map(fn ($label, $key) => ['value' => (string) $key, 'label' => (string) $label])->values()->all()),
        get selectedLabel() {
            const match = this.options.find(o => o.value === String(this.value ?? ''));
            return match ? match.label : @js($placeholder);
        },
        toggle() {
            if (!this.open) {
                const rect = this.$refs.trigger.getBoundingClientRect();
                const spaceBelow = window.innerHeight - rect.bottom;
                const spaceAbove = rect.top;
                this.dropUp = spaceBelow < 240 && spaceAbove > spaceBelow;
            }
            this.open = !this.open;
        },
        choose(val) {
            this.value = val;
            this.open = false;
        }
    }"
    x-modelable="value"
    {{ $attributes->whereStartsWith('x-model') }}
    @keydown.escape.window="open = false"
    class="relative"
>
    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="value ?? ''">
    @endif

    <button
        x-ref="trigger"
        type="button"
        @click="toggle()"
        class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl vault-input text-xs sm:text-sm text-left cursor-pointer min-h-[40px] {{ $triggerClass }}"
        :aria-expanded="open"
    >
        <span class="truncate" :class="(value === '' || value === null) ? 'vault-text-muted' : 'vault-text'" x-text="selectedLabel"></span>
        <svg class="w-4 h-4 shrink-0 vault-text-muted transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    <div
        x-show="open"
        x-cloak
        @click.outside="open = false"
        x-transition:enter="transition ease-out duration-120"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        :class="dropUp ? 'bottom-full mb-1.5 origin-bottom' : 'top-full mt-1.5 origin-top'"
        class="absolute left-0 right-0 z-50 vault-surface border vault-border rounded-xl shadow-2xl py-1 max-h-60 overflow-y-auto"
    >
        @if ($placeholder !== '')
            <button
                type="button"
                @click="choose('')"
                class="w-full flex items-center justify-between px-3 py-2 text-xs sm:text-sm text-left transition cursor-pointer hover:bg-white/5"
                :class="(value === '' || value === null) ? 'vault-inner vault-text font-medium' : 'vault-text-muted'"
            >
                <span class="truncate">{{ $placeholder }}</span>
                <svg x-show="value === '' || value === null" class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </button>
        @endif

        <template x-for="opt in options" :key="opt.value">
            <button
                type="button"
                @click="choose(opt.value)"
                class="w-full flex items-center justify-between px-3 py-2 text-xs sm:text-sm text-left transition cursor-pointer hover:bg-white/5"
                :class="String(value) === opt.value ? 'vault-inner vault-text font-medium' : 'vault-text-secondary'"
            >
                <span class="truncate" x-text="opt.label"></span>
                <svg x-show="String(value) === opt.value" class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </button>
        </template>
    </div>
</div>
