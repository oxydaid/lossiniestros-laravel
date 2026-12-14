<!DOCTYPE html>
<html lang="id">
    @php
        // Theme colours come from the database; validated here because they land inside a <style> tag.
        $theme = array_filter(
            array_merge((array) config('faction.default_content.theme', []), (array) data_get($page, 'props.site.theme', [])),
            fn ($value): bool => is_string($value) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) === 1,
        );
    @endphp
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="{{ $theme['dark'] ?? '#141012' }}">
        <style>:root{@foreach ($theme as $name => $hex)--color-{{ $name }}:{{ $hex }};@endforeach}</style>

        <link rel="icon" type="image/svg+xml" href="/favicon.svg">
        <link rel="icon" type="image/png" href="/images/favicon.png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @unless (request()->is('admin*'))
            <link rel="preload" as="image" href="{{ data_get($page, 'props.site.brand.logoUrl') ?: '/images/emblem.webp' }}">
            <link rel="preload" as="image" href="/images/nmm.webp">
        @endunless

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;500;600;700;800;900&family=DM+Sans:wght@400;500;600;700&display=block"
            rel="stylesheet"
        >

        <style>
            @font-face {
                font-family: 'Barlow Condensed Fallback';
                src: local('Arial Narrow'), local('Arial'), local('Segoe UI');
                size-adjust: 86%;
                ascent-override: 102%;
                descent-override: 22%;
                line-gap-override: 0%;
            }

            html,
            body {
                background-color: var(--color-dark);
                color: var(--color-cream);
            }

            /* CCTV intro: a surveillance camera locks on the crest, then grants access. */
            #lst-preloader {
                position: fixed;
                inset: 0;
                z-index: 9999;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 1.5rem;
                overflow: hidden;
                text-align: center;
                background: #070a08;
                font-family: ui-monospace, Consolas, monospace;
                clip-path: inset(0 0 0 0);
                transition:
                    clip-path 0.6s cubic-bezier(0.77, 0, 0.18, 1),
                    opacity 0.6s cubic-bezier(0.77, 0, 0.18, 1),
                    visibility 0.6s step-end;
            }

            /* Exit: the monitor switches off. */
            #lst-preloader.is-leaving {
                clip-path: inset(50% 0 50% 0);
                opacity: 0.4;
                visibility: hidden;
                pointer-events: none;
            }

            #lst-preloader::after {
                content: '';
                position: absolute;
                inset: 0;
                background: repeating-linear-gradient(0deg, transparent 0 2px, rgba(0, 0, 0, 0.45) 2px 4px);
                pointer-events: none;
            }

            #lst-preloader::before {
                content: '';
                position: absolute;
                left: 0;
                right: 0;
                top: 0;
                height: 90px;
                background: linear-gradient(transparent, rgba(255, 255, 255, 0.08), transparent);
                animation: lstScan 1.6s linear infinite;
            }

            .lst-preloader-rec {
                position: absolute;
                top: 1.4rem;
                left: 1.6rem;
                font-size: 12px;
                letter-spacing: 0.2em;
                text-transform: uppercase;
                color: var(--color-cream);
            }

            .lst-preloader-rec i { font-style: normal; color: #ff3333; animation: lstBlink 0.8s steps(1) infinite; }

            .lst-preloader-lock {
                position: relative;
                padding: 26px;
                animation: lstZoom 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) both;
            }

            .lst-preloader-lock i {
                position: absolute;
                width: 34px;
                height: 34px;
                border: 0 solid var(--color-gold);
            }

            .lst-preloader-lock i:nth-of-type(1) { top: 0; left: 0; border-width: 3px 0 0 3px; }
            .lst-preloader-lock i:nth-of-type(2) { top: 0; right: 0; border-width: 3px 3px 0 0; }
            .lst-preloader-lock i:nth-of-type(3) { bottom: 0; left: 0; border-width: 0 0 3px 3px; }
            .lst-preloader-lock i:nth-of-type(4) { bottom: 0; right: 0; border-width: 0 3px 3px 0; }

            .lst-preloader-crest {
                display: block;
                width: clamp(130px, 25vw, 190px);
                height: clamp(130px, 25vw, 190px);
                object-fit: contain;
                animation: lstColor 0.1s 1.25s both;
            }

            .lst-preloader-log {
                list-style: none;
                margin: 1.4rem 0 0;
                padding: 0;
                font-size: 12px;
                line-height: 1.9;
                letter-spacing: 0.12em;
                color: #9fe0a8;
            }

            .lst-preloader-log li { animation: lstShow 0.05s both; }
            .lst-preloader-log li:nth-child(1) { animation-delay: 0.3s; }
            .lst-preloader-log li:nth-child(2) { animation-delay: 0.65s; }
            .lst-preloader-log li:nth-child(3) { animation-delay: 1s; }

            .lst-preloader-label {
                margin: 0.8rem 0 0;
                font-family: 'Barlow Condensed', 'Barlow Condensed Fallback', sans-serif;
                font-size: clamp(2.3rem, 8vw, 4.5rem);
                font-weight: 900;
                line-height: 1;
                text-transform: uppercase;
                color: var(--color-gold);
                text-shadow: 3px 0 rgba(103, 232, 249, 0.65);
                animation: lstStamp 0.2s 1.35s both;
            }

            @keyframes lstScan {
                from { transform: translateY(-90px); }
                to { transform: translateY(100vh); }
            }

            @keyframes lstBlink {
                50% { opacity: 0; }
            }

            @keyframes lstZoom {
                from { opacity: 0; transform: scale(2.6); }
                to { opacity: 1; transform: scale(1); }
            }

            @keyframes lstColor {
                from { filter: grayscale(1) contrast(1.3); }
                to { filter: none; }
            }

            @keyframes lstShow {
                from { opacity: 0; }
                to { opacity: 1; }
            }

            @keyframes lstStamp {
                from { opacity: 0; transform: scale(1.8); }
                to { opacity: 1; transform: scale(1); }
            }

            @media (prefers-reduced-motion: reduce) {
                #lst-preloader,
                #lst-preloader::before,
                #lst-preloader * {
                    animation: none !important;
                    transition-duration: 0.01ms !important;
                }
            }
        </style>
        <noscript>
            <style>
                #lst-preloader {
                    display: none !important;
                }
            </style>
        </noscript>

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])

        @php
            $meta = $seo ?? [];
        @endphp

        <x-inertia::head>
            <title inertia>{{ $meta['title'] ?? config('app.name', 'No Mercy Mob') }}</title>
            @if(!empty($meta['description']))
                <meta inertia head-key="description" name="description" content="{{ $meta['description'] }}">
            @endif
            @if(!empty($meta['keywords']))
                <meta inertia head-key="keywords" name="keywords" content="{{ $meta['keywords'] }}">
            @endif
            @if(!empty($meta['robots']))
                <meta inertia head-key="robots" name="robots" content="{{ $meta['robots'] }}">
            @endif
            @if(!empty($meta['canonical']))
                <link inertia head-key="canonical" rel="canonical" href="{{ $meta['canonical'] }}">
            @endif
            @if(!empty($meta['ogTitle']))
                <meta inertia head-key="og:title" property="og:title" content="{{ $meta['ogTitle'] }}">
            @endif
            @if(!empty($meta['ogDescription']))
                <meta inertia head-key="og:description" property="og:description" content="{{ $meta['ogDescription'] }}">
            @endif
            @if(!empty($meta['ogSiteName']))
                <meta inertia head-key="og:site_name" property="og:site_name" content="{{ $meta['ogSiteName'] }}">
            @endif
            @if(!empty($meta['ogUrl']))
                <meta inertia head-key="og:url" property="og:url" content="{{ $meta['ogUrl'] }}">
            @endif
            @if(!empty($meta['ogImage']))
                <meta inertia head-key="og:image" property="og:image" content="{{ $meta['ogImage'] }}">
            @endif
            @if(!empty($meta['ogType']))
                <meta inertia head-key="og:type" property="og:type" content="{{ $meta['ogType'] }}">
            @endif
            @if(!empty($meta['twitterCard']))
                <meta inertia head-key="twitter:card" name="twitter:card" content="{{ $meta['twitterCard'] }}">
            @endif
            @if(!empty($meta['ogTitle']))
                <meta inertia head-key="twitter:title" name="twitter:title" content="{{ $meta['ogTitle'] }}">
            @endif
            @if(!empty($meta['ogDescription']))
                <meta inertia head-key="twitter:description" name="twitter:description" content="{{ $meta['ogDescription'] }}">
            @endif
            @if(!empty($meta['ogImage']))
                <meta inertia head-key="twitter:image" name="twitter:image" content="{{ $meta['ogImage'] }}">
            @endif
            @if(!empty($meta['jsonLd']))
                <script inertia head-key="jsonld" type="application/ld+json">{!! json_encode($meta['jsonLd'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
            @endif
        </x-inertia::head>
    </head>
    <body class="bg-dark text-cream font-body antialiased selection:bg-gold selection:text-dark">
        @php
            $isPublicIntro = ! request()->is('admin*');
            $preloaderLogo = data_get($page, 'props.site.brand.logoUrl') ?: '/images/emblem.webp';
            $preloaderBrand = data_get($page, 'props.site.brand.name') ?: config('app.name', 'NO MERCY MOB');
        @endphp

        @if($isPublicIntro)
            <div id="lst-preloader" aria-hidden="true">
                <span class="lst-preloader-rec"><i>●</i> REC · CAM 04 · Vice Side</span>
                <div class="lst-preloader-lock">
                    <i></i><i></i><i></i><i></i>
                    <img
                        src="{{ $preloaderLogo }}"
                        alt=""
                        width="190"
                        height="190"
                        decoding="sync"
                        fetchpriority="high"
                        class="lst-preloader-crest"
                    >
                </div>
                <ul class="lst-preloader-log">
                    <li>&gt; melacak target...</li>
                    <li>&gt; wajah tidak dikenali</li>
                    <li>&gt; identitas: {{ $preloaderBrand }}</li>
                </ul>
                <p class="lst-preloader-label">Akses Diberikan</p>
            </div>
        @endif

        <x-inertia::app />

        <script>
            (function () {
                var root = document.documentElement;
                var overlay = document.getElementById('lst-preloader');
                var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                if (!overlay) {
                    root.dataset.lstReady = 'true';
                    return;
                }

                var startTime = performance.now();
                var minHoldMs = reducedMotion ? 0 : 1950;
                var maxHoldMs = reducedMotion ? 150 : 5000;
                var fontsReady = false;
                var appMounted = false;
                var dismissed = false;

                function hasHeadingStylesheetReady() {
                    var val = getComputedStyle(root).getPropertyValue('--font-heading');
                    return Boolean(val && val.trim().length > 0);
                }

                // Do not reveal the page while its logos and hero art are still downloading; maxHoldMs still caps the wait.
                function areImagesReady() {
                    var images = document.querySelectorAll('.lst-preloader-crest, #app header img, #app img[fetchpriority="high"]');
                    return Array.prototype.every.call(images, function (image) {
                        return image.complete;
                    });
                }

                function finishPreloader() {
                    if (dismissed) return;
                    dismissed = true;
                    root.dataset.lstReady = 'true';
                    overlay.classList.add('is-leaving');
                    window.dispatchEvent(new CustomEvent('lst:preloader-done'));

                    var removeOverlay = function () {
                        if (overlay && overlay.parentNode) {
                            overlay.parentNode.removeChild(overlay);
                        }
                    };
                    overlay.addEventListener('transitionend', removeOverlay, { once: true });
                    window.setTimeout(removeOverlay, 780);
                }

                function maybeFinish() {
                    if (dismissed || !fontsReady || !appMounted) {
                        return;
                    }
                    if (!hasHeadingStylesheetReady() || !areImagesReady()) {
                        if (performance.now() - startTime < maxHoldMs) {
                            requestAnimationFrame(maybeFinish);
                        }
                        return;
                    }
                    var elapsed = performance.now() - startTime;
                    var waitMs = Math.max(0, minHoldMs - elapsed);
                    window.setTimeout(finishPreloader, waitMs);
                }

                window.__lstAppMounted = function () {
                    appMounted = true;
                    maybeFinish();
                };

                var appEl = document.getElementById('app');
                if (appEl && appEl.children.length > 0) {
                    appMounted = true;
                } else if (appEl && 'MutationObserver' in window) {
                    var observer = new MutationObserver(function () {
                        if (appEl.children.length > 0) {
                            observer.disconnect();
                            appMounted = true;
                            maybeFinish();
                        }
                    });
                    observer.observe(appEl, { childList: true });
                }

                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(function () {
                        fontsReady = true;
                        maybeFinish();
                    });
                } else {
                    fontsReady = true;
                }

                window.setTimeout(finishPreloader, maxHoldMs);
            })();
        </script>
    </body>
</html>
