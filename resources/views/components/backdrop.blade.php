{{--
    Sfondo dell'app in stile vetro: due bagliori fissi (viola in alto a sinistra, lime in basso a destra)
    e un velo di "grana" leggerissimo. Sta dietro a tutto: i pannelli di vetro (bg-panel, glass) li sfocano.
--}}
<div {{ $attributes->merge(['class' => 'pointer-events-none fixed inset-0 -z-10 overflow-hidden bg-black']) }} aria-hidden="true">
    <div class="absolute -top-[20%] -left-[10%] h-[60vh] w-[55vw] rounded-full bg-grape/35 blur-[120px]"></div>
    <div class="absolute -right-[10%] -bottom-[25%] h-[55vh] w-[45vw] rounded-full bg-lime/[0.12] blur-[120px]"></div>
    <div class="absolute top-[35%] left-[45%] h-[35vh] w-[30vw] rounded-full bg-grape/10 blur-[100px]"></div>
</div>
