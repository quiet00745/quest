{{-- Funzione 16: l'avviso del prof per tutti, se ce n'è uno attivo. Si mette in home, dashboard e Adesso. --}}
@php($announcement = \App\Models\Announcement::current())

@if ($announcement)
    <div {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-2xl bg-grape px-5 py-3 text-white shadow-lg']) }} role="status">
        <flux:icon.megaphone class="size-5 shrink-0" />
        <p class="font-semibold">{{ $announcement->message }}</p>
    </div>
@endif
