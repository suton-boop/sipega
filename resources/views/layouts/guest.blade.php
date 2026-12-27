<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'SIPEGA - BPMP Kaltim') }}</title>

        <!-- Favicon -->
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=1">
        <link rel="icon" type="image/png" sizes="180x180" href="{{ asset('images/favicon-sipega.png') }}?v=1">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/favicon-sipega.png') }}?v=1">

        <!-- Fonts: Outfit & Montserrat (Official Branding) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
             body { 
                font-family: 'Outfit', sans-serif; 
                background-color: #f1f5f9;
                background-image: 
                    radial-gradient(at 0% 0%, hsla(210,100%,98%,1) 0, transparent 50%), 
                    radial-gradient(at 50% 0%, hsla(220,100%,97%,1) 0, transparent 50%), 
                    radial-gradient(at 100% 0%, hsla(210,100%,98%,1) 0, transparent 50%);
                background-attachment: fixed;
             }
             .font-montserrat { font-family: 'Montserrat', sans-serif; }
             .card-premium {
                background: rgba(255, 255, 255, 0.9);
                backdrop-filter: blur(20px);
                box-shadow: 0 40px 100px -20px rgba(0, 30, 60, 0.1);
                border: 1px solid rgba(255, 255, 255, 1);
             }
             .official-divider {
                width: 1.5px;
                height: 40px;
                background-color: #003366;
                opacity: 0.1;
                margin: 0 24px;
             }
             .soft-glow-1 {
                position: absolute;
                top: -10%;
                right: -10%;
                width: 600px;
                height: 600px;
                background: radial-gradient(circle, rgba(0, 51, 102, 0.03) 0%, transparent 70%);
                z-index: 0;
             }
             .soft-glow-2 {
                position: absolute;
                bottom: -10%;
                left: -10%;
                width: 600px;
                height: 600px;
                background: radial-gradient(circle, rgba(255, 140, 0, 0.03) 0%, transparent 70%);
                z-index: 0;
             }
        </style>
    </head>
    <body class="antialiased min-h-screen flex flex-col items-center justify-center py-4 sm:py-6 px-4 sm:px-6 relative overflow-y-auto">
        
        <!-- Decoration Backgrounds -->
        <div class="soft-glow-1"></div>
        <div class="soft-glow-2"></div>

        <div class="w-full max-w-md my-auto relative z-10">
            <div class="rounded-3xl sm:rounded-[2.5rem] card-premium p-6 sm:p-8 flex flex-col items-center shadow-2xl">
                
                <!-- Official Header Branding -->
                <div class="mb-5 sm:mb-6 text-center w-full flex items-center justify-center">
                    <img src="{{ asset('images/logo-kemendikdasmen-bpmp-kaltim.png') }}" class="h-9 sm:h-11 w-auto drop-shadow-sm" alt="Logo Kemendikdasmen">
                    <div class="official-divider !h-7 !my-0"></div>
                    <img src="{{ asset('images/jenaman-sipega.png') }}" class="h-7 sm:h-9 w-auto opacity-100" alt="Jenaman SIPEGA">
                </div>

                <div class="w-full">
                    {{ $slot }}
                </div>

                <!-- Footer Logos -->
                <div class="mt-5 sm:mt-6 w-full border-t border-gray-100 pt-4">
                    <div class="flex justify-center items-center gap-6 opacity-75">
                         <img src="{{ asset('images/ramah-bermutu.png') }}" class="h-8 sm:h-9 w-auto grayscale hover:grayscale-0 transition-all cursor-pointer">
                    </div>
                    
                    <p class="text-center text-[9px] text-gray-400 font-bold uppercase tracking-[0.25em] leading-relaxed mt-3">
                        &copy; 2026 BPMP KALIMANTAN TIMUR &bull; PORTAL SIPEGA ELITE
                    </p>
                </div>
            </div>

            <div class="mt-4 text-center">
                <a href="/" class="inline-flex items-center gap-2 text-[10px] font-bold text-gray-500 hover:text-[#003366] transition-colors uppercase tracking-[0.25em] bg-white/70 backdrop-blur-sm py-2 px-5 rounded-full shadow-sm hover:shadow-md border border-white/60">
                    &larr; Beranda Utama
                </a>
            </div>
        </div>
    </body>
</html>
