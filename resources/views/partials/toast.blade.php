<div
    class="fixed top-[calc(4rem+env(safe-area-inset-top))] inset-x-4 md:top-auto md:left-auto md:bottom-6 md:right-5 md:max-w-sm md:w-full z-[70] flex flex-col gap-2 pointer-events-none"
    aria-live="polite"
>
    <template x-for="item in $store.toast.items" :key="item.id">
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2 md:translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2 md:translate-y-2"
            class="pointer-events-auto flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl border shadow-xl text-xs sm:text-sm font-medium backdrop-blur-md"
            :class="{
                'bg-emerald-950/90 border-emerald-800/70 text-emerald-200': item.type === 'success',
                'bg-rose-950/90 border-rose-800/70 text-rose-200': item.type === 'error',
                'bg-zinc-900/95 border-zinc-700 text-zinc-200': item.type === 'info'
            }"
        >
            <span x-text="item.message"></span>
            <button
                @click="$store.toast.dismiss(item.id)"
                class="text-current/70 hover:text-current text-xs cursor-pointer"
                aria-label="Dismiss"
            >
                &times;
            </button>
        </div>
    </template>
</div>
