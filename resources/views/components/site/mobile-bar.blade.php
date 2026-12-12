<div class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 backdrop-blur lg:hidden">
    <div class="grid grid-cols-3">
        <a href="{{ tel_link() }}" class="flex flex-col items-center justify-center gap-1 py-3 text-xs font-medium text-slate-700">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 text-brand-700" aria-hidden="true"><path d="M4 5c0-.6.4-1 1-1h3l2 5-2.5 1.5a11 11 0 0 0 5 5L14 13l5 2v3c0 .6-.4 1-1 1A15 15 0 0 1 4 5z"/></svg>
            {{ __('Call') }}
        </a>
        <a href="{{ whatsapp_link() }}" target="_blank" rel="noopener" class="flex flex-col items-center justify-center gap-1 border-x border-slate-200 py-3 text-xs font-medium text-slate-700">
            <svg viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5 text-[#25D366]" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2z"/></svg>
            {{ __('WhatsApp') }}
        </a>
        <a href="{{ feature_enabled('repairs') ? route('repair.book') : route('contact') }}" class="flex flex-col items-center justify-center gap-1 bg-brand-700 py-3 text-xs font-semibold text-white">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            {{ feature_enabled('repairs') ? __('Book') : __('Help') }}
        </a>
    </div>
</div>
