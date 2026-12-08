@extends('layouts.app')

@section('content')
    @php
        $date = \Carbon\Carbon::parse(config('wedding.date'))->locale('es');
        $start = str_replace([':', '-'], '', config('wedding.date')).'T'.str_replace(':', '', config('wedding.start_time')).'00';
        $end = str_replace([':', '-'], '', config('wedding.date')).'T'.str_replace(':', '', config('wedding.end_time')).'00';
        $googleCalUrl = 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => 'Boda '.config('wedding.names'),
            'dates' => $start.'/'.$end,
            'ctz' => 'America/Mexico_City',
            'location' => config('wedding.venue').', '.config('wedding.venue_address'),
            'details' => "¡Los esperamos en nuestra boda!\nMapa: ".config('wedding.maps_url'),
        ]);
        $memories = range(1, 8);
        $monthStart = $date->copy()->startOfMonth();
        $leadingBlanks = $monthStart->dayOfWeek;
    @endphp

    <style>
        :root { --green: #464a2f; --green-soft: #6b704f; }
        html { font-size: 18px; }
        html.lenis { height: auto; }
        .lenis.lenis-smooth { scroll-behavior: auto !important; }
        .js-hidden { opacity: 0; }
        .section-label { font-family: 'Outfit', sans-serif; font-size: .75rem; letter-spacing: .3em; text-transform: uppercase; color: var(--olive); }
        .section-rule { display: block; width: 40px; height: 1px; margin: 0 auto; background: linear-gradient(90deg, transparent, var(--bronze-light), transparent); }
        .sec { padding: 5rem 1.5rem; text-align: center; position: relative; overflow: hidden; }
        .sec h2 { font-family: 'Playfair Display', serif; font-weight: 400; color: var(--charcoal); font-size: 2rem; margin-bottom: 1rem; }
        .btn { display: inline-flex; align-items: center; gap: .5rem; padding: .9rem 2rem; background: var(--green); color: var(--cream); font-family: 'Outfit', sans-serif; font-size: .7rem; letter-spacing: .25em; text-transform: uppercase; border-radius: 2px; text-decoration: none; min-height: 48px; }
        .btn--ghost { background: transparent; color: var(--green); border: 1px solid var(--green); }
        #leaves-canvas { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; z-index: 2; }
        #hero { height: 100dvh; position: relative; overflow: hidden; display: flex; align-items: flex-end; }
        .hero-bg { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: center; }
        .hero-grad { position: absolute; inset: 0; background: linear-gradient(to bottom, rgba(20,22,12,.3), rgba(20,22,12,.1) 35%, rgba(20,22,12,.85)); z-index: 1; }
        .hero-names { font-family: 'Pinyon Script', cursive; color: #fff; font-size: clamp(3rem, 14vw, 6rem); line-height: 1; }
        .cd { display: flex; justify-content: center; gap: 1rem; margin: 1.5rem 0; }
        .cd-unit { min-width: 56px; } .cd-num { display: block; font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--green); } .cd-label { font-size: .6rem; letter-spacing: .2em; text-transform: uppercase; color: var(--olive-light); }
        .cal-card { max-width: 320px; margin: 1.5rem auto; padding: 1.25rem; border: 1px solid var(--parchment); background: rgba(255,255,255,.5); }
        .cal-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; font-size: .8rem; }
        .cal-head span { color: var(--bronze); font-size: .65rem; }
        .cal-day.is-event { background: var(--green); color: #fff; border-radius: 50%; }
        .it-row { display: flex; align-items: center; gap: 1rem; max-width: 360px; margin: 0 auto; padding: 1rem 0; border-bottom: 1px solid var(--parchment); text-align: left; }
        .it-time { font-family: 'Playfair Display', serif; color: var(--green); width: 90px; }
        .it-label { font-size: .75rem; letter-spacing: .25em; text-transform: uppercase; color: var(--charcoal); }
        .gift { display: block; max-width: 340px; margin: .75rem auto; padding: 1rem; border: 1px solid var(--parchment); background: rgba(255,255,255,.55); text-decoration: none; color: var(--charcoal); }
        .gift small { display: block; color: var(--olive-light); font-size: .7rem; }
        .hotel { display: block; padding: 1rem; border: 1px solid var(--parchment); text-decoration: none; color: var(--charcoal); font-size: .75rem; background: rgba(255,255,255,.5); }
        .swiper { padding: 2rem 0 3rem; }
        .swiper-slide { width: 240px; height: 340px; border-radius: 4px; overflow: hidden; box-shadow: 0 8px 28px rgba(0,0,0,.18); }
        .swiper-slide img { width: 100%; height: 100%; object-fit: cover; }
        .swiper-pagination-bullet-active { background: var(--green) !important; }
        #envelope-overlay { position: fixed; inset: 0; z-index: 50; background: #f3ece0; display: flex; align-items: center; justify-content: center; cursor: pointer; }
        #env-stage { position: relative; height: min(100dvh, 150vw); aspect-ratio: 4 / 5; perspective: 1400px; }
        #env-stage img { position: absolute; inset: 0; width: 100%; height: 100%; user-select: none; -webkit-user-drag: none; }
        #env-back { z-index: 1; } #env-front { z-index: 2; } #env-flap { z-index: 3; transform-origin: 50% 8.2%; backface-visibility: visible; } #env-seal { z-index: 4; }
        .swipe-hint { position: absolute; bottom: calc(1.75rem + env(safe-area-inset-bottom, 0px)); left: 0; right: 0; display: flex; flex-direction: column; align-items: center; gap: .25rem; color: #fff; font-family: 'Outfit', sans-serif; font-size: .7rem; letter-spacing: .35em; text-transform: uppercase; text-shadow: 0 1px 8px rgba(0,0,0,.6); animation: swipe-bounce 1.8s ease-in-out infinite; pointer-events: none; }
        #video::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 28%; background: linear-gradient(to top, rgba(0,0,0,.55), transparent); pointer-events: none; }
        .swipe-hint { z-index: 2; }
        .swipe-hint svg { width: 22px; height: 22px; }
        @keyframes swipe-bounce { 0%, 100% { transform: translateY(0); opacity: .6; } 50% { transform: translateY(10px); opacity: 1; } }
        .env-hint { position: absolute; bottom: calc(2rem + env(safe-area-inset-bottom, 0px)); left: 0; right: 0; text-align: center; font-family: 'Outfit', sans-serif; font-size: .75rem; letter-spacing: .3em; text-transform: uppercase; color: var(--green); animation: pulse 2s infinite; }
        @keyframes pulse { 50% { opacity: .4; } }
    </style>

    <audio id="env-audio" src="{{ asset('turning-page.mp3') }}" preload="auto" loop></audio>
    <button id="mute-btn" aria-label="Silenciar música"
        style="position:fixed;bottom:1.25rem;right:1.25rem;z-index:100;width:40px;height:40px;border-radius:50%;border:1px solid rgba(255,255,255,.18);background:rgba(44,42,38,.72);color:#fff;cursor:pointer;opacity:0;pointer-events:none;transition:opacity .4s;">♪</button>

    <div id="envelope-overlay" role="button" aria-label="Abrir invitación">
        <div id="env-stage">
            <img id="env-back" src="{{ asset('img/env-back.webp') }}" alt="" draggable="false">
            <img id="env-front" src="{{ asset('img/env-front.webp') }}" alt="" draggable="false">
            <img id="env-flap" src="{{ asset('img/env-flap.webp') }}" alt="" draggable="false">
            <img id="env-seal" src="{{ asset('img/env-seal.webp') }}" alt="Sello D&E" draggable="false">
        </div>
        <p class="env-hint">Toca el sello para abrir</p>
    </div>

    <main id="main-content" style="opacity:0;">

        {{-- Video de introducción --}}
        <section id="video" style="position:relative;height:100dvh;background:#000;overflow:hidden;">
            <video id="intro-video" muted loop playsinline preload="auto" poster="{{ asset('img/video-poster.jpg') }}"
                style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">
                <source src="{{ asset('video-intro-web.mp4') }}" type="video/mp4">
            </video>
            <div class="swipe-hint" aria-hidden="true">
                <span>Deslizar</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
            </div>
        </section>

        {{-- Foto y nombre --}}
        <section id="hero">
            <canvas id="leaves-canvas"></canvas>
            <img src="{{ asset('img/hero.jpg') }}" class="hero-bg" alt="Diego y Elizabeth">
            <div class="hero-grad"></div>
            <div class="relative w-full text-center px-6 pb-14" style="z-index:3;">
                <h1 class="hero-names hero-in">Diego <span style="color:var(--bronze-glow);">&</span> Elizabeth</h1>
                <p class="hero-in" style="color:rgba(255,255,255,.8);letter-spacing:.25em;margin-top:.5rem;">
                    {{ $date->format('d') }} · {{ mb_strtoupper($date->translatedFormat('F')) }} · {{ $date->format('Y') }}
                </p>
            </div>
        </section>

        {{-- Introducción, padres --}}
        <section class="sec" style="background:var(--ivory);">
            <img src="{{ asset('img/vid-corner.webp') }}" alt="" aria-hidden="true" style="position:absolute;top:0;left:0;width:150px;opacity:.9;pointer-events:none;">
            <img src="{{ asset('img/vid-corner.webp') }}" alt="" aria-hidden="true" style="position:absolute;bottom:0;right:0;width:150px;opacity:.9;pointer-events:none;transform:rotate(180deg);">
            <div class="max-w-lg mx-auto">
                <p class="section-label mb-4 js-hidden" data-anim>Con la bendición de nuestros padres</p>
                <p class="section-label mt-2 mb-1 js-hidden" data-anim>Padres del novio</p>
                @foreach (config('wedding.parents_groom') as $parent)
                    <p class="font-accent italic js-hidden" data-anim style="color:var(--olive);">{{ $parent }}</p>
                @endforeach
                <p class="section-label mt-6 mb-1 js-hidden" data-anim>Padres de la novia</p>
                @foreach (config('wedding.parents_bride') as $parent)
                    <p class="font-accent italic js-hidden" data-anim style="color:var(--olive);">{{ $parent }}</p>
                @endforeach
                <img src="{{ asset('img/vid-divider.webp') }}" alt="" aria-hidden="true" class="mx-auto my-6 js-hidden" data-anim style="width:min(70%,320px);">
                <h2 class="js-hidden" data-anim style="font-family:'Pinyon Script',cursive;font-size:3.5rem;">¡Nos casamos!</h2>
                @if ($invitation->personal_message)
                    <p class="font-accent italic js-hidden" data-anim style="color:var(--olive);">{{ $invitation->personal_message }}</p>
                @endif
            </div>
        </section>

        {{-- Versículo --}}
        <section class="sec" style="background:var(--cream);">
            <img src="{{ asset('img/vid-vertical.webp') }}" alt="" aria-hidden="true" style="position:absolute;top:50%;left:.5rem;height:80%;transform:translateY(-50%);opacity:.85;pointer-events:none;">
            <img src="{{ asset('img/vid-vertical.webp') }}" alt="" aria-hidden="true" style="position:absolute;top:50%;right:.5rem;height:80%;transform:translateY(-50%) scaleX(-1);opacity:.85;pointer-events:none;">
            <p class="font-accent italic text-xl max-w-md mx-auto js-hidden" data-anim style="color:var(--green);">“{{ config('wedding.verse') }}”</p>
            <p class="section-label mt-4 js-hidden" data-anim>{{ config('wedding.verse_ref') }}</p>
        </section>

        {{-- Fecha --}}
        <section id="fecha" class="sec" style="background:var(--ivory);">
            <p class="section-label mb-4 js-hidden" data-anim>Fecha del evento</p>
            <h2 class="js-hidden" data-anim>{{ ucfirst($date->translatedFormat('l j \d\e F, Y')) }}</h2>
            <div class="cd js-hidden" data-anim id="countdown" data-target="{{ config('wedding.date') }}T{{ config('wedding.start_time') }}:00-06:00">
                @foreach (['days' => 'Días', 'hours' => 'Horas', 'minutes' => 'Min', 'seconds' => 'Seg'] as $k => $l)
                    <div class="cd-unit"><span class="cd-num" data-cd="{{ $k }}">--</span><span class="cd-label">{{ $l }}</span></div>
                @endforeach
            </div>
            <div class="cal-card js-hidden" data-anim>
                <p class="font-display mb-2">{{ ucfirst($date->translatedFormat('F Y')) }}</p>
                <div class="cal-grid cal-head"><span>D</span><span>L</span><span>M</span><span>M</span><span>J</span><span>V</span><span>S</span></div>
                <div class="cal-grid">
                    @for ($i = 0; $i < $leadingBlanks; $i++)<span></span>@endfor
                    @for ($d = 1; $d <= $date->daysInMonth; $d++)
                        <span class="cal-day {{ $d === $date->day ? 'is-event' : '' }}">{{ $d }}</span>
                    @endfor
                </div>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 justify-center js-hidden" data-anim>
                <a href="{{ $googleCalUrl }}" target="_blank" rel="noopener" class="btn btn--ghost">Google Calendar</a>
                <a href="{{ route('invitation.calendar', $invitation->magic_link_token) }}" class="btn btn--ghost">Apple / iCal / Outlook</a>
            </div>
        </section>

        {{-- Imagen --}}
        <section class="js-hidden" data-anim style="height:60vh;">
            <img src="{{ asset('img/recuerdo-4.jpg') }}" alt="" loading="lazy" style="width:100%;height:100%;object-fit:cover;">
        </section>

        {{-- Ubicación --}}
        <section id="ubicacion" class="sec" style="background:var(--cream);">
            <p class="section-label mb-4 js-hidden" data-anim>Lugar del evento</p>
            <img src="{{ asset('img/lugar.jpg') }}" alt="{{ config('wedding.venue') }}" loading="lazy" class="mx-auto mb-6 js-hidden" data-anim
                style="width:100%;max-width:480px;aspect-ratio:3/2;object-fit:cover;border-radius:4px;">
            <h2 class="js-hidden" data-anim>{{ config('wedding.venue') }}</h2>
            <p class="mb-8 js-hidden" data-anim style="color:var(--olive);">{{ config('wedding.venue_address') }}</p>
            <a href="{{ config('wedding.maps_url') }}" target="_blank" rel="noopener" class="btn js-hidden" data-anim>Cómo llegar</a>
        </section>

        {{-- Itinerario --}}
        <section id="itinerario" class="sec" style="background:var(--ivory);">
            <p class="section-label mb-3 js-hidden" data-anim>El gran día</p>
            @if ($invitation->civil_ceremony)
                <img src="{{ asset('img/cronograma-civil.webp') }}" loading="lazy" class="mx-auto js-hidden" data-anim style="max-width:420px;width:100%;"
                    alt="Cronograma: 3:00 ceremonia religiosa, 4:00 boda civil, 5:00 recepción, 6:00 cena, 7:00 fiesta, 11:00 despedida">
            @else
                <img src="{{ asset('img/cronograma-cocktail.webp') }}" loading="lazy" class="mx-auto js-hidden" data-anim style="max-width:420px;width:100%;"
                    alt="Cronograma: 3:00 ceremonia religiosa, 4:00 cocktail, 5:00 recepción, 6:00 cena, 7:00 fiesta, 11:00 despedida">
            @endif
        </section>

        {{-- Vestimenta --}}
        <section id="vestimenta" class="sec" style="background:var(--cream);">
            <p class="section-label mb-3 js-hidden" data-anim>Código de vestimenta</p>
            <h2 class="js-hidden" data-anim>Formal</h2>
            <p class="font-accent italic mb-6 js-hidden" data-anim style="color:var(--olive);">Mujeres vestido largo · Hombres traje</p>
            <img src="{{ asset('img/paleta.webp') }}" alt="Paleta de colores: tonos sugeridos y colores reservados" loading="lazy" class="mx-auto js-hidden" data-anim style="max-width:460px;width:100%;">
        </section>

        {{-- Mesa de regalos --}}
        <section id="regalos" class="sec" style="background:var(--ivory);">
            <p class="section-label mb-3 js-hidden" data-anim>Mesa de regalos</p>
            <img src="{{ asset('img/vid-divider.webp') }}" alt="" aria-hidden="true" class="mx-auto mb-4 js-hidden" data-anim style="width:min(60%,260px);">
            <h2 class="js-hidden" data-anim>Tu presencia es nuestro mejor regalo</h2>
            <p class="font-accent italic mb-8 js-hidden" data-anim style="color:var(--olive);">Si deseas tener un detalle con nosotros:</p>
            @foreach (config('wedding.gifts') as $gift)
                @if (! empty($gift['transfer']))
                    <div class="gift js-hidden" data-anim>{{ $gift['name'] }}<small>{{ $gift['note'] }}</small>
                        @foreach ($gift['transfer'] as $label => $value)
                            <small style="margin-top:.6rem;text-transform:uppercase;letter-spacing:.15em;font-size:.6rem;">{{ $label }}</small>
                            <span style="font-size:.9rem;word-break:break-all;">{{ $value }}</span>
                        @endforeach
                        <button type="button" class="btn btn--ghost" style="margin-top:1rem;padding:.6rem 1.2rem;"
                            onclick="navigator.clipboard.writeText('{{ $gift['transfer']['CLABE'] }}');this.textContent='CLABE copiada'">Copiar CLABE</button>
                    </div>
                @elseif ($gift['url'])
                    <a href="{{ $gift['url'] }}" target="_blank" rel="noopener" class="gift js-hidden" data-anim>{{ $gift['name'] }}<small>{{ $gift['note'] }}</small></a>
                @else
                    <div class="gift js-hidden" data-anim>{{ $gift['name'] }}<small>{{ $gift['note'] }}</small></div>
                @endif
            @endforeach
        </section>

        {{-- Hospedaje --}}
        <section id="hoteles" class="sec" style="background:var(--cream);">
            <p class="section-label mb-3 js-hidden" data-anim>Para tu comodidad</p>
            <img src="{{ asset('img/vid-divider.webp') }}" alt="" aria-hidden="true" class="mx-auto mb-4 js-hidden" data-anim style="width:min(60%,260px);">
            <h2 class="js-hidden" data-anim>Hospedaje recomendado</h2>
            <div class="grid grid-cols-2 gap-3 max-w-lg mx-auto mt-6">
                @foreach (config('wedding.hotels') as $i => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="hotel js-hidden" data-anim>Opción {{ $i + 1 }}<br>Ver en mapa →</a>
                @endforeach
            </div>
        </section>

        {{-- Confirmación --}}
        <section id="rsvp" class="relative py-16 sm:py-24 px-0 overflow-hidden" style="background:var(--ivory);">
            <div class="text-center mb-8 px-6 js-hidden" data-anim>
                <p class="section-label mb-3">Confirmación de asistencia</p>
                <span class="section-rule"></span>
                <p style="font-size:1.1rem;color:var(--olive);margin-top:12px;">Los pases son personales y no transferibles.</p>
                <p style="font-size:1.1rem;color:var(--olive);margin-top:8px;"><strong>Confirma antes del {{ \Carbon\Carbon::parse(config('wedding.rsvp_deadline'))->locale('es')->translatedFormat('j \\d\\e F') }}.</strong></p>
            </div>
            <livewire:public.rsvp-form :invitation="$invitation" />
        </section>

        {{-- Recuerdos --}}
        <section id="fotos" class="sec" style="background:var(--cream);">
            <p class="section-label mb-3 js-hidden" data-anim>Momentos juntos</p>
            <img src="{{ asset('img/vid-divider.webp') }}" alt="" aria-hidden="true" class="mx-auto mb-4 js-hidden" data-anim style="width:min(60%,260px);">
            <h2 class="js-hidden" data-anim>Nuestros recuerdos</h2>
            <div class="swiper memories-swiper">
                <div class="swiper-wrapper">
                    @foreach ($memories as $n)
                        <div class="swiper-slide"><img src="{{ asset("img/recuerdo-$n.jpg") }}" alt="Diego y Elizabeth" loading="lazy"></div>
                    @endforeach
                </div>
                <div class="swiper-pagination"></div>
            </div>
        </section>

        <footer class="sec" style="background:var(--green);">
            <img src="{{ asset('img/sello.webp') }}" alt="Sello D&E" class="mx-auto mb-4" style="width:min(60%,220px);">
            <p class="font-accent italic" style="color:rgba(255,255,255,.7);">{{ $date->translatedFormat('j \d\e F, Y') }}</p>
            <img src="{{ asset('img/vid-divider-light.webp') }}" alt="" aria-hidden="true" class="mx-auto mt-6" style="width:min(70%,300px);opacity:.85;">
        </footer>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const { gsap, ScrollTrigger } = window;
            const lenis = new window.Lenis({ lerp: 0.09 });
            lenis.on('scroll', ScrollTrigger.update);
            gsap.ticker.add(t => lenis.raf(t * 1000));
            gsap.ticker.lagSmoothing(0);

            // Countdown
            const cd = document.getElementById('countdown');
            const target = new Date(cd.dataset.target).getTime();
            function tick() {
                let s = Math.max(0, Math.floor((target - Date.now()) / 1000));
                const v = { days: Math.floor(s / 86400), hours: Math.floor(s % 86400 / 3600), minutes: Math.floor(s % 3600 / 60), seconds: s % 60 };
                for (const k in v) cd.querySelector(`[data-cd="${k}"]`).textContent = String(v[k]).padStart(2, '0');
            }
            tick(); setInterval(tick, 1000);

            // Falling green leaves (2D canvas)
            function initLeaves() {
                const c = document.getElementById('leaves-canvas'), hero = document.getElementById('hero');
                const ctx = c.getContext('2d');
                const resize = () => { c.width = hero.offsetWidth; c.height = hero.offsetHeight; };
                resize(); window.addEventListener('resize', resize);
                const colors = ['#4f5a2e', '#6b7a3a', '#8a9a5b', '#3d4a26', '#a3b06f'];
                const n = c.width < 768 ? 34 : 55;
                const leaves = Array.from({ length: n }, () => ({
                    x: Math.random() * c.width, y: Math.random() * c.height,
                    s: 6 + Math.random() * 8, vy: .5 + Math.random() * .9, ph: Math.random() * 6.28,
                    r: Math.random() * 6.28, vr: (Math.random() - .5) * .04, col: colors[Math.floor(Math.random() * colors.length)],
                    a: .45 + Math.random() * .4,
                }));
                (function draw() {
                    ctx.clearRect(0, 0, c.width, c.height);
                    for (const l of leaves) {
                        l.ph += .02; l.y += l.vy; l.x += Math.sin(l.ph) * .6; l.r += l.vr;
                        if (l.y > c.height + 20) { l.y = -20; l.x = Math.random() * c.width; }
                        ctx.save(); ctx.translate(l.x, l.y); ctx.rotate(l.r); ctx.globalAlpha = l.a; ctx.fillStyle = l.col;
                        ctx.beginPath(); ctx.moveTo(0, -l.s); ctx.bezierCurveTo(l.s * .8, -l.s * .4, l.s * .8, l.s * .4, 0, l.s);
                        ctx.bezierCurveTo(-l.s * .8, l.s * .4, -l.s * .8, -l.s * .4, 0, -l.s); ctx.fill(); ctx.restore();
                    }
                    requestAnimationFrame(draw);
                })();
            }

            function initPage() {
                initLeaves();
                gsap.set('.hero-in', { opacity: 0, y: 20 });
                gsap.to('.hero-in', { opacity: 1, y: 0, duration: 1.2, stagger: .25 });
                document.querySelectorAll('[data-anim]').forEach(el => {
                    gsap.fromTo(el, { opacity: 0, y: 28 }, { opacity: 1, y: 0, duration: .9, ease: 'power2.out',
                        scrollTrigger: { trigger: el, start: 'top 90%', once: true } });
                });
                new window.Swiper('.memories-swiper', {
                    effect: 'coverflow', grabCursor: true, centeredSlides: true, slidesPerView: 'auto', loop: true,
                    coverflowEffect: { rotate: 20, stretch: 0, depth: 120, modifier: 1, slideShadows: false },
                    autoplay: { delay: 3000, disableOnInteraction: false },
                    pagination: { el: '.swiper-pagination', clickable: true },
                });
            }

            // The seal layer is a full-size cutout: shrink it onto the flap tip.
            gsap.set('#env-seal', { xPercent: 0.8, yPercent: 1.7, scale: 0.225, transformOrigin: '49.5% 50.1%' });
            const overlay = document.getElementById('envelope-overlay');
            const audio = document.getElementById('env-audio');
            const mute = document.getElementById('mute-btn');
            const main = document.getElementById('main-content');
            mute.addEventListener('click', () => {
                audio.muted = !audio.muted;
                mute.textContent = audio.muted ? '✕' : '♪';
            });

            const vid = document.getElementById('intro-video');

            let opened = false;
            overlay.addEventListener('click', function () {
                if (opened) return; opened = true;
                window.haptics?.trigger('light');
                audio.play().catch(() => {});
                vid.play().catch(() => {});
                mute.style.opacity = '1'; mute.style.pointerEvents = 'auto';
                document.querySelector('.env-hint').style.display = 'none';
                // Seal pops off, flap swings open, then the envelope drifts away.
                gsap.timeline()
                    .to('#env-seal', { scale: 0.25, duration: .25, ease: 'power2.out' })
                    .to('#env-seal', { y: 80, opacity: 0, scale: .2, duration: .6, ease: 'power2.in' })
                    .to('#env-flap', { rotateX: 180, duration: 1, ease: 'power2.inOut' }, '-=.3')
                    .set('#env-flap', { zIndex: 0 }, '-=.5')
                    .to('#env-stage', { y: '60vh', scale: .9, opacity: 0, duration: 1, ease: 'power2.in' }, '+=.1')
                    .to(overlay, { opacity: 0, duration: .5, onComplete: () => overlay.remove() }, '-=.4');
                gsap.to(main, { opacity: 1, duration: .8, onComplete: initPage });
            });
        });
    </script>
@endsection
