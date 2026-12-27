<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>SIPEGA — Sistem Informasi Performa dan Penugasan | BPMP Kalimantan Timur</title>
        <meta name="description" content="Portal resmi Sistem Informasi Performa dan Penugasan (SIPEGA) Balai Penjaminan Mutu Pendidikan Provinsi Kalimantan Timur, Kementerian Pendidikan Dasar dan Menengah.">

        <!-- Favicon -->
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=1">
        <link rel="icon" type="image/png" sizes="180x180" href="{{ asset('images/favicon-sipega.png') }}?v=1">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/favicon-sipega.png') }}?v=1">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            :root {
                --sp-bg: #040f1d;
                --sp-bg-elev: #07192e;
                --sp-navy: #0a2544;
                --sp-navy-deep: #001f3f;
                --sp-accent: #f59e0b;
                --sp-accent-strong: #ff8c00;
                --sp-accent-soft: rgba(245, 158, 11, 0.14);
                --sp-text: #f8fafc;
                --sp-text-muted: #94a3b8;
                --sp-text-soft: #cbd5e1;
                --sp-border: rgba(255, 255, 255, 0.08);
                --sp-border-strong: rgba(255, 255, 255, 0.14);
                --sp-surface: rgba(255, 255, 255, 0.035);
                --sp-surface-hover: rgba(255, 255, 255, 0.06);
                --sp-container: 1240px;
            }

            *, *::before, *::after {
                box-sizing: border-box;
            }

            html {
                scroll-behavior: smooth;
                background-color: var(--sp-bg);
                color: var(--sp-text);
                font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            }

            body.sp-body {
                margin: 0;
                min-height: 100vh;
                background-color: var(--sp-bg);
                color: var(--sp-text);
                overflow-x: hidden;
                -webkit-font-smoothing: antialiased;
                -moz-osx-font-smoothing: grayscale;
            }

            .sp-container {
                width: 100%;
                max-width: var(--sp-container);
                margin: 0 auto;
                padding: 0 1rem;
            }

            @media (min-width: 640px) {
                .sp-container {
                    padding: 0 2rem;
                }
            }

            /* Navigation Header */
            .sp-header {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                z-index: 100;
                padding: 0.9rem 0;
                transition: padding 0.3s ease, background-color 0.3s ease, border-color 0.3s ease;
            }

            .sp-header.is-scrolled {
                padding: 0.6rem 0;
                background: rgba(4, 15, 29, 0.78);
                backdrop-filter: blur(18px);
                -webkit-backdrop-filter: blur(18px);
                border-bottom: 1px solid var(--sp-border);
            }

            .sp-nav-bar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.5rem;
                padding: 0.5rem 0.5rem 0.5rem 0.75rem;
                border-radius: 0.95rem;
                background: rgba(255, 255, 255, 0.96);
                backdrop-filter: blur(16px);
                -webkit-backdrop-filter: blur(16px);
                border: 1px solid rgba(255, 255, 255, 0.85);
                box-shadow: 0 18px 45px -18px rgba(0, 0, 0, 0.65), 0 1px 0 rgba(255, 255, 255, 0.9) inset;
                transition: box-shadow 0.3s ease;
            }

            @media (min-width: 640px) {
                .sp-nav-bar {
                    gap: 1rem;
                    padding: 0.65rem 0.75rem 0.65rem 1.35rem;
                    border-radius: 1.125rem;
                }
            }

            .sp-brand-group {
                display: flex;
                align-items: center;
                gap: 0.5rem;
                min-width: 0;
                flex-shrink: 1;
                text-decoration: none;
            }

            .sp-brand-logo-main {
                height: 23px;
                width: auto;
                max-width: 145px;
                display: block;
                object-fit: contain;
            }

            .sp-brand-logo-app {
                height: 17px;
                width: auto;
                max-width: 78px;
                display: block;
                object-fit: contain;
            }

            @media (min-width: 480px) {
                .sp-brand-group {
                    gap: 0.7rem;
                }
                .sp-brand-logo-main {
                    height: 28px;
                    max-width: none;
                }
                .sp-brand-logo-app {
                    height: 22px;
                    max-width: none;
                }
            }

            @media (min-width: 640px) {
                .sp-brand-group {
                    gap: 1rem;
                }
                .sp-brand-logo-main {
                    height: 36px;
                }
                .sp-brand-logo-app {
                    height: 28px;
                }
            }

            .sp-brand-sep {
                width: 1px;
                height: 20px;
                background: rgba(10, 37, 68, 0.14);
                flex-shrink: 0;
            }

            @media (min-width: 640px) {
                .sp-brand-sep {
                    height: 30px;
                }
            }

            .sp-nav-actions {
                display: flex;
                align-items: center;
                gap: 0.35rem;
            }

            @media (min-width: 768px) {
                .sp-nav-actions {
                    gap: 0.5rem;
                }
            }

            .sp-nav-link {
                display: none;
                padding: 0.55rem 0.9rem;
                font-size: 0.8125rem;
                font-weight: 600;
                color: #334155;
                text-decoration: none;
                border-radius: 0.625rem;
                letter-spacing: 0.01em;
                transition: color 0.2s ease, background-color 0.2s ease;
            }

            .sp-nav-link:hover {
                color: var(--sp-navy-deep);
                background-color: rgba(10, 37, 68, 0.06);
            }

            @media (min-width: 768px) {
                .sp-nav-link {
                    display: inline-flex;
                    align-items: center;
                }
            }

            .sp-nav-cta {
                display: inline-flex;
                align-items: center;
                gap: 0.35rem;
                padding: 0.52rem 0.82rem;
                border-radius: 0.7rem;
                background: linear-gradient(135deg, #0a2544 0%, #05162b 100%);
                color: #ffffff;
                font-size: 0.75rem;
                font-weight: 700;
                letter-spacing: 0.02em;
                text-decoration: none;
                border: 1px solid rgba(255, 255, 255, 0.08);
                box-shadow: 0 8px 20px -8px rgba(4, 15, 29, 0.55);
                transition: transform 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
                white-space: nowrap;
                flex-shrink: 0;
            }

            @media (min-width: 640px) {
                .sp-nav-cta {
                    gap: 0.5rem;
                    padding: 0.68rem 1.35rem;
                    border-radius: 0.75rem;
                    font-size: 0.8125rem;
                }
            }

            .sp-nav-cta:hover {
                background: linear-gradient(135deg, #10355e 0%, #0a2544 100%);
                transform: translateY(-1px);
                box-shadow: 0 12px 24px -10px rgba(4, 15, 29, 0.7);
            }

            .sp-nav-cta svg {
                width: 15px;
                height: 15px;
                color: var(--sp-accent);
                transition: transform 0.2s ease;
            }

            .sp-nav-cta:hover svg {
                transform: translateX(2px);
            }

            /* Hero Section */
            .sp-hero {
                position: relative;
                min-height: 100vh;
                display: flex;
                align-items: center;
                padding: 6.25rem 0 3.75rem;
                overflow: hidden;
                background-color: var(--sp-bg);
            }

            @media (min-width: 1024px) {
                .sp-hero {
                    padding: 8.5rem 0 5rem;
                }
            }

            .sp-hero-bg-image {
                position: absolute;
                inset: 0;
                background-image: url("{{ asset('images/portal-bg.png') }}");
                background-size: cover;
                background-position: center;
                opacity: 0.44;
                filter: saturate(1.05);
                pointer-events: none;
            }

            .sp-hero-vignette {
                position: absolute;
                inset: 0;
                background:
                    radial-gradient(ellipse 75% 60% at 22% 28%, rgba(14, 58, 108, 0.42) 0%, transparent 65%),
                    radial-gradient(ellipse 55% 50% at 85% 60%, rgba(245, 158, 11, 0.12) 0%, transparent 65%),
                    linear-gradient(180deg, rgba(4, 15, 29, 0.78) 0%, rgba(4, 15, 29, 0.48) 45%, rgba(4, 15, 29, 0.96) 100%);
                pointer-events: none;
            }

            .sp-hero-grid-pattern {
                position: absolute;
                inset: 0;
                background-image:
                    linear-gradient(rgba(255, 255, 255, 0.025) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
                background-size: 64px 64px;
                mask-image: radial-gradient(ellipse 80% 70% at 50% 45%, #000 10%, transparent 75%);
                -webkit-mask-image: radial-gradient(ellipse 80% 70% at 50% 45%, #000 10%, transparent 75%);
                pointer-events: none;
            }

            .sp-hero-inner {
                position: relative;
                z-index: 10;
                display: grid;
                grid-template-columns: minmax(0, 1fr);
                gap: 2.5rem;
                align-items: center;
            }

            .sp-hero-inner > * {
                min-width: 0;
            }

            @media (min-width: 1024px) {
                .sp-hero-inner {
                    grid-template-columns: minmax(0, 1.18fr) minmax(0, 0.82fr);
                    gap: 4rem;
                }
            }

            .sp-eyebrow {
                display: inline-flex;
                align-items: center;
                gap: 0.55rem;
                max-width: 100%;
                padding: 0.4rem 0.85rem 0.4rem 0.65rem;
                border-radius: 9999px;
                background: rgba(255, 255, 255, 0.055);
                border: 1px solid rgba(245, 158, 11, 0.28);
                font-size: 0.68rem;
                font-weight: 600;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                line-height: 1.35;
                color: #fde68a;
                margin-bottom: 1.4rem;
                backdrop-filter: blur(8px);
            }

            @media (min-width: 640px) {
                .sp-eyebrow {
                    gap: 0.625rem;
                    padding: 0.42rem 0.95rem 0.42rem 0.7rem;
                    font-size: 0.75rem;
                    letter-spacing: 0.06em;
                    margin-bottom: 1.5rem;
                }
            }

            .sp-eyebrow-dot {
                width: 7px;
                height: 7px;
                border-radius: 9999px;
                background: var(--sp-accent);
                box-shadow: 0 0 12px rgba(245, 158, 11, 0.9);
                flex-shrink: 0;
            }

            .sp-hero-title {
                margin: 0 0 1.25rem;
                font-family: 'Plus Jakarta Sans', sans-serif;
                font-weight: 800;
                font-size: clamp(2.25rem, 4.6vw, 4.1rem);
                line-height: 1.07;
                letter-spacing: -0.03em;
                color: #ffffff;
            }

            .sp-hero-title-accent {
                display: block;
                background: linear-gradient(100deg, #fbbf24 0%, #f59e0b 45%, #ff8c00 100%);
                -webkit-background-clip: text;
                background-clip: text;
                color: transparent;
            }

            .sp-hero-desc {
                margin: 0 0 2.25rem;
                max-width: 560px;
                font-size: clamp(1rem, 1.25vw, 1.125rem);
                line-height: 1.72;
                font-weight: 400;
                color: var(--sp-text-soft);
            }

            .sp-hero-actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.9rem;
                margin-bottom: 2.5rem;
            }

            .sp-btn-primary {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 0.65rem;
                padding: 0.92rem 1.75rem;
                border-radius: 0.875rem;
                background: linear-gradient(135deg, #f59e0b 0%, #e07b00 100%);
                color: #0b1623;
                font-size: 0.9375rem;
                font-weight: 700;
                letter-spacing: 0.01em;
                text-decoration: none;
                border: 1px solid rgba(255, 255, 255, 0.2);
                box-shadow: 0 14px 32px -10px rgba(245, 158, 11, 0.55), 0 1px 0 rgba(255, 255, 255, 0.35) inset;
                transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
            }

            .sp-btn-primary:hover {
                transform: translateY(-2px);
                box-shadow: 0 20px 38px -12px rgba(245, 158, 11, 0.7), 0 1px 0 rgba(255, 255, 255, 0.45) inset;
                filter: brightness(1.04);
            }

            .sp-btn-primary svg {
                width: 17px;
                height: 17px;
                transition: transform 0.2s ease;
            }

            .sp-btn-primary:hover svg {
                transform: translateX(3px);
            }

            .sp-btn-secondary {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 0.55rem;
                padding: 0.92rem 1.5rem;
                border-radius: 0.875rem;
                background: rgba(255, 255, 255, 0.045);
                color: #e2e8f0;
                font-size: 0.9375rem;
                font-weight: 600;
                text-decoration: none;
                border: 1px solid var(--sp-border-strong);
                backdrop-filter: blur(8px);
                transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
            }

            .sp-btn-secondary:hover {
                background: rgba(255, 255, 255, 0.09);
                border-color: rgba(255, 255, 255, 0.26);
                color: #ffffff;
                transform: translateY(-1px);
            }

            .sp-trust-row {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 1.25rem 1.75rem;
                padding-top: 1.5rem;
                border-top: 1px solid var(--sp-border);
            }

            .sp-trust-item {
                display: inline-flex;
                align-items: center;
                gap: 0.55rem;
                font-size: 0.8125rem;
                font-weight: 500;
                color: var(--sp-text-muted);
            }

            .sp-trust-item svg {
                width: 16px;
                height: 16px;
                color: var(--sp-accent);
                flex-shrink: 0;
            }

            /* Right Portal Showcase Card */
            .sp-showcase {
                position: relative;
            }

            .sp-showcase-glow {
                position: absolute;
                inset: -24px;
                background: radial-gradient(circle at 60% 40%, rgba(245, 158, 11, 0.16), transparent 65%);
                filter: blur(28px);
                pointer-events: none;
                z-index: 0;
            }

            .sp-showcase-card {
                position: relative;
                z-index: 1;
                border-radius: 1.35rem;
                padding: 1.25rem;
                background: linear-gradient(160deg, rgba(13, 35, 62, 0.84) 0%, rgba(5, 18, 34, 0.92) 100%);
                border: 1px solid rgba(255, 255, 255, 0.12);
                backdrop-filter: blur(20px);
                -webkit-backdrop-filter: blur(20px);
                box-shadow: 0 32px 70px -24px rgba(0, 0, 0, 0.78), 0 1px 0 rgba(255, 255, 255, 0.14) inset;
            }

            @media (min-width: 640px) {
                .sp-showcase-card {
                    border-radius: 1.5rem;
                    padding: 2rem;
                }
            }

            .sp-showcase-head {
                display: flex;
                align-items: center;
                gap: 1rem;
                padding-bottom: 1.35rem;
                margin-bottom: 1.25rem;
                border-bottom: 1px solid var(--sp-border);
            }

            .sp-crest-box {
                width: 56px;
                height: 56px;
                border-radius: 0.95rem;
                background: #ffffff;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 0.45rem;
                flex-shrink: 0;
                box-shadow: 0 10px 24px -10px rgba(0, 0, 0, 0.55);
            }

            .sp-crest-box img {
                width: 100%;
                height: 100%;
                object-fit: contain;
            }

            .sp-showcase-title {
                margin: 0;
                font-family: 'Montserrat', sans-serif;
                font-size: 1.05rem;
                font-weight: 800;
                letter-spacing: 0.04em;
                color: #ffffff;
            }

            .sp-showcase-sub {
                margin: 0.25rem 0 0;
                font-size: 0.78rem;
                color: var(--sp-text-muted);
                line-height: 1.4;
            }

            .sp-feature-stack {
                display: flex;
                flex-direction: column;
                gap: 0.75rem;
            }

            .sp-feature-row {
                display: flex;
                align-items: center;
                gap: 0.9rem;
                padding: 0.85rem 1rem;
                border-radius: 0.95rem;
                background: rgba(255, 255, 255, 0.032);
                border: 1px solid rgba(255, 255, 255, 0.06);
                transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
            }

            .sp-feature-row:hover {
                background: rgba(255, 255, 255, 0.06);
                border-color: rgba(245, 158, 11, 0.24);
                transform: translateX(3px);
            }

            .sp-row-icon {
                width: 38px;
                height: 38px;
                border-radius: 0.7rem;
                display: flex;
                align-items: center;
                justify-content: center;
                background: rgba(245, 158, 11, 0.12);
                border: 1px solid rgba(245, 158, 11, 0.22);
                color: #fbbf24;
                flex-shrink: 0;
            }

            .sp-row-icon svg {
                width: 18px;
                height: 18px;
            }

            .sp-row-text {
                flex: 1;
                min-width: 0;
            }

            .sp-row-name {
                font-size: 0.875rem;
                font-weight: 600;
                color: #f1f5f9;
                line-height: 1.3;
            }

            .sp-row-desc {
                margin-top: 0.15rem;
                font-size: 0.75rem;
                color: var(--sp-text-muted);
                line-height: 1.4;
            }

            .sp-showcase-foot {
                margin-top: 1.35rem;
                padding-top: 1.15rem;
                border-top: 1px solid var(--sp-border);
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
                font-size: 0.75rem;
                color: var(--sp-text-muted);
            }

            .sp-status-pill {
                display: inline-flex;
                align-items: center;
                gap: 0.45rem;
                padding: 0.3rem 0.7rem;
                border-radius: 9999px;
                background: rgba(16, 185, 129, 0.12);
                border: 1px solid rgba(16, 185, 129, 0.25);
                color: #6ee7b7;
                font-weight: 600;
                font-size: 0.72rem;
            }

            .sp-status-dot {
                width: 6px;
                height: 6px;
                border-radius: 9999px;
                background: #34d399;
            }

            /* Section Common Styles */
            .sp-section {
                position: relative;
                padding: 5.5rem 0;
                border-top: 1px solid var(--sp-border);
            }

            @media (min-width: 1024px) {
                .sp-section {
                    padding: 6.5rem 0;
                }
            }

            .sp-section-alt {
                background: linear-gradient(180deg, rgba(7, 25, 46, 0.65) 0%, rgba(4, 15, 29, 0.95) 100%);
            }

            .sp-section-head {
                max-width: 720px;
                margin: 0 auto 3.5rem;
                text-align: center;
            }

            .sp-section-kicker {
                display: inline-block;
                font-size: 0.75rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.16em;
                color: var(--sp-accent);
                margin-bottom: 0.75rem;
            }

            .sp-section-title {
                margin: 0 0 0.9rem;
                font-size: clamp(1.75rem, 3vw, 2.45rem);
                font-weight: 800;
                letter-spacing: -0.025em;
                line-height: 1.18;
                color: #ffffff;
                text-wrap: balance;
            }

            .sp-section-subtitle {
                margin: 0;
                font-size: 0.975rem;
                line-height: 1.7;
                color: var(--sp-text-muted);
            }

            /* Modules Grid */
            .sp-modules-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 1.25rem;
            }

            @media (min-width: 640px) {
                .sp-modules-grid {
                    grid-template-columns: repeat(2, 1fr);
                }
            }

            @media (min-width: 1024px) {
                .sp-modules-grid {
                    grid-template-columns: repeat(3, 1fr);
                    gap: 1.5rem;
                }
            }

            .sp-module-card {
                padding: 1.75rem;
                border-radius: 1.25rem;
                background: var(--sp-surface);
                border: 1px solid var(--sp-border);
                transition: transform 0.25s ease, border-color 0.25s ease, background-color 0.25s ease, box-shadow 0.25s ease;
            }

            .sp-module-card:hover {
                transform: translateY(-4px);
                background: var(--sp-surface-hover);
                border-color: rgba(245, 158, 11, 0.3);
                box-shadow: 0 22px 44px -24px rgba(0, 0, 0, 0.75);
            }

            .sp-module-icon {
                width: 44px;
                height: 44px;
                border-radius: 0.85rem;
                display: flex;
                align-items: center;
                justify-content: center;
                background: linear-gradient(135deg, rgba(245, 158, 11, 0.16), rgba(245, 158, 11, 0.05));
                border: 1px solid rgba(245, 158, 11, 0.24);
                color: #fbbf24;
                margin-bottom: 1.25rem;
            }

            .sp-module-icon svg {
                width: 21px;
                height: 21px;
            }

            .sp-module-title {
                margin: 0 0 0.55rem;
                font-size: 1.0625rem;
                font-weight: 700;
                letter-spacing: -0.01em;
                color: #f8fafc;
            }

            .sp-module-desc {
                margin: 0;
                font-size: 0.875rem;
                line-height: 1.65;
                color: var(--sp-text-muted);
            }

            /* Philosophy Section */
            .sp-philosophy-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 2.5rem;
                align-items: center;
            }

            @media (min-width: 1024px) {
                .sp-philosophy-grid {
                    grid-template-columns: 1fr 1.05fr;
                    gap: 4rem;
                }
            }

            .sp-philosophy-copy .sp-section-kicker {
                margin-bottom: 0.75rem;
            }

            .sp-philosophy-copy .sp-section-title {
                text-align: left;
                margin-bottom: 1rem;
            }

            .sp-philosophy-text {
                margin: 0 0 1.75rem;
                font-size: 0.975rem;
                line-height: 1.75;
                color: var(--sp-text-soft);
            }

            .sp-campaign-badge {
                display: inline-flex;
                align-items: center;
                max-width: 100%;
                padding: 0.8rem 1.15rem;
                border-radius: 1rem;
                background: #ffffff;
                box-shadow: 0 18px 36px -20px rgba(0, 0, 0, 0.75);
            }

            .sp-campaign-badge img {
                height: 36px;
                width: auto;
                max-width: 100%;
                object-fit: contain;
                display: block;
            }

            @media (min-width: 640px) {
                .sp-campaign-badge img {
                    height: 44px;
                }
            }

            .sp-pillars {
                display: flex;
                flex-direction: column;
                gap: 1rem;
            }

            .sp-pillar {
                display: flex;
                gap: 1.1rem;
                padding: 1.4rem 1.5rem;
                border-radius: 1.15rem;
                background: rgba(255, 255, 255, 0.03);
                border: 1px solid var(--sp-border);
                transition: border-color 0.25s ease, background-color 0.25s ease;
            }

            .sp-pillar:hover {
                border-color: rgba(245, 158, 11, 0.28);
                background: rgba(255, 255, 255, 0.05);
            }

            .sp-pillar-num {
                font-family: 'Montserrat', sans-serif;
                font-size: 0.85rem;
                font-weight: 800;
                color: var(--sp-accent);
                padding-top: 0.15rem;
                letter-spacing: 0.08em;
                flex-shrink: 0;
            }

            .sp-pillar h3 {
                margin: 0 0 0.35rem;
                font-size: 1.02rem;
                font-weight: 700;
                color: #f8fafc;
            }

            .sp-pillar p {
                margin: 0;
                font-size: 0.875rem;
                line-height: 1.6;
                color: var(--sp-text-muted);
            }

            /* Closing CTA Band */
            .sp-cta-band {
                position: relative;
                padding: 3rem 1.75rem;
                border-radius: 1.75rem;
                background: linear-gradient(135deg, rgba(12, 42, 74, 0.9) 0%, rgba(6, 22, 41, 0.95) 100%);
                border: 1px solid rgba(255, 255, 255, 0.12);
                overflow: hidden;
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                justify-content: space-between;
                gap: 2rem;
                box-shadow: 0 32px 64px -28px rgba(0, 0, 0, 0.8);
            }

            @media (min-width: 768px) {
                .sp-cta-band {
                    padding: 3.5rem 3.5rem;
                    flex-direction: row;
                    align-items: center;
                }
            }

            .sp-cta-band::after {
                content: '';
                position: absolute;
                top: -60%;
                right: -12%;
                width: 420px;
                height: 420px;
                border-radius: 9999px;
                background: radial-gradient(circle, rgba(245, 158, 11, 0.18) 0%, transparent 65%);
                pointer-events: none;
            }

            .sp-cta-band-copy {
                position: relative;
                z-index: 1;
                max-width: 600px;
            }

            .sp-cta-band h2 {
                margin: 0 0 0.65rem;
                font-size: clamp(1.5rem, 2.6vw, 2.1rem);
                font-weight: 800;
                letter-spacing: -0.02em;
                color: #ffffff;
            }

            .sp-cta-band p {
                margin: 0;
                font-size: 0.95rem;
                line-height: 1.65;
                color: var(--sp-text-soft);
            }

            .sp-cta-band-action {
                position: relative;
                z-index: 1;
                flex-shrink: 0;
            }

            /* Footer */
            .sp-footer {
                padding: 3.5rem 0 2.5rem;
                background: #020913;
                border-top: 1px solid var(--sp-border);
            }

            .sp-footer-top {
                display: flex;
                flex-direction: column;
                gap: 2rem;
                padding-bottom: 2.25rem;
                border-bottom: 1px solid var(--sp-border);
            }

            @media (min-width: 768px) {
                .sp-footer-top {
                    flex-direction: row;
                    align-items: center;
                    justify-content: space-between;
                }
            }

            .sp-footer-brand {
                display: flex;
                align-items: center;
                gap: 1rem;
            }

            .sp-footer-crest {
                width: 48px;
                height: 48px;
                border-radius: 0.85rem;
                background: rgba(255, 255, 255, 0.95);
                padding: 0.4rem;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }

            .sp-footer-crest img {
                width: 100%;
                height: 100%;
                object-fit: contain;
            }

            .sp-footer-org {
                font-size: 0.9rem;
                font-weight: 700;
                color: #f8fafc;
                line-height: 1.35;
            }

            .sp-footer-sub {
                font-size: 0.78rem;
                color: var(--sp-text-muted);
                margin-top: 0.2rem;
            }

            .sp-footer-links {
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem 1.5rem;
            }

            .sp-footer-links a {
                font-size: 0.8125rem;
                font-weight: 500;
                color: var(--sp-text-muted);
                text-decoration: none;
                transition: color 0.2s ease;
            }

            .sp-footer-links a:hover {
                color: #ffffff;
            }

            .sp-footer-bottom {
                padding-top: 1.75rem;
                display: flex;
                flex-direction: column;
                gap: 0.75rem;
                font-size: 0.78rem;
                color: #64748b;
            }

            @media (min-width: 640px) {
                .sp-footer-bottom {
                    flex-direction: row;
                    align-items: center;
                    justify-content: space-between;
                }
            }

            /* Subtle Entrance Animation */
            @keyframes spFadeUp {
                from {
                    opacity: 0;
                    transform: translateY(16px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            .sp-animate {
                animation: spFadeUp 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
            }

            .sp-delay-1 { animation-delay: 0.08s; }
            .sp-delay-2 { animation-delay: 0.16s; }
            .sp-delay-3 { animation-delay: 0.24s; }

            @media (prefers-reduced-motion: reduce) {
                .sp-animate {
                    animation: none;
                }
                html {
                    scroll-behavior: auto;
                }
            }
        </style>
    </head>
    <body class="sp-body">
        <!-- Header Navigation -->
        <header id="spHeader" class="sp-header">
            <div class="sp-container">
                <div class="sp-nav-bar">
                    <a href="#beranda" class="sp-brand-group" aria-label="SIPEGA BPMP Kalimantan Timur">
                        <img src="{{ asset('images/logo-kemendikdasmen-bpmp-kaltim.png') }}" class="sp-brand-logo-main" alt="Kemendikdasmen BPMP Provinsi Kalimantan Timur">
                        <span class="sp-brand-sep" aria-hidden="true"></span>
                        <img src="{{ asset('images/jenaman-sipega.png') }}" class="sp-brand-logo-app" alt="SIPEGA">
                    </a>

                    <nav class="sp-nav-actions" aria-label="Navigasi utama">
                        <a href="#modul" class="sp-nav-link">Modul</a>
                        <a href="#filosofi" class="sp-nav-link">Filosofi</a>
                        @if (Route::has('login'))
                            @auth
                                <a href="{{ url('/dashboard') }}" class="sp-nav-cta">
                                    <span>Dashboard</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="sp-nav-cta">
                                    <span>Masuk</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                </a>
                            @endauth
                        @endif
                    </nav>
                </div>
            </div>
        </header>

        <!-- Hero Section -->
        <main>
            <section id="beranda" class="sp-hero">
                <div class="sp-hero-bg-image" aria-hidden="true"></div>
                <div class="sp-hero-vignette" aria-hidden="true"></div>
                <div class="sp-hero-grid-pattern" aria-hidden="true"></div>

                <div class="sp-container">
                    <div class="sp-hero-inner">
                        <!-- Left Column: Copy & CTA -->
                        <div>
                            <div class="sp-eyebrow sp-animate">
                                <span class="sp-eyebrow-dot" aria-hidden="true"></span>
                                <span>BPMP Provinsi Kalimantan Timur &middot; Kemendikdasmen</span>
                            </div>

                            <h1 class="sp-hero-title sp-animate sp-delay-1">
                                Akurasi Data,
                                <span class="sp-hero-title-accent">Ekselensi Kinerja.</span>
                            </h1>

                            <p class="sp-hero-desc sp-animate sp-delay-2">
                                Platform terpadu Sistem Informasi Performa dan Penugasan (SIPEGA) untuk mewujudkan tata kelola kehadiran, pelaporan kinerja, surat tugas, dan layanan kepegawaian yang presisi, transparan, dan akuntabel.
                            </p>

                            <div class="sp-hero-actions sp-animate sp-delay-3">
                                @if (Route::has('login'))
                                    @auth
                                        <a href="{{ url('/dashboard') }}" class="sp-btn-primary">
                                            <span>Buka Dashboard</span>
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                            </svg>
                                        </a>
                                    @else
                                        <a href="{{ route('login') }}" class="sp-btn-primary">
                                            <span>Masuk ke Sistem</span>
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                            </svg>
                                        </a>
                                    @endauth
                                @endif
                                <a href="#modul" class="sp-btn-secondary">
                                    <span>Jelajahi Modul</span>
                                </a>
                            </div>

                            <div class="sp-trust-row sp-animate sp-delay-3">
                                <div class="sp-trust-item">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                    </svg>
                                    <span>Autentikasi Terpusat NIP</span>
                                </div>
                                <div class="sp-trust-item">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z" />
                                    </svg>
                                    <span>Verifikasi Dokumen QR &amp; PDF417</span>
                                </div>
                                <div class="sp-trust-item">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.752 3.752 0 0118 19.5H6.75z" />
                                    </svg>
                                    <span>Arsip Terintegrasi Drive</span>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column: Portal Identity & Overview Card -->
                        <div class="sp-showcase sp-animate sp-delay-2">
                            <div class="sp-showcase-glow" aria-hidden="true"></div>
                            <div class="sp-showcase-card">
                                <div class="sp-showcase-head">
                                    <div class="sp-crest-box">
                                        <img src="{{ asset('images/logo-sipega.png') }}" alt="Lambang SIPEGA">
                                    </div>
                                    <div>
                                        <h2 class="sp-showcase-title">EKOSISTEM SIPEGA</h2>
                                        <p class="sp-showcase-sub">Sistem Informasi Performa dan Penugasan Aparatur</p>
                                    </div>
                                </div>

                                <div class="sp-feature-stack">
                                    <div class="sp-feature-row">
                                        <div class="sp-row-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </div>
                                        <div class="sp-row-text">
                                            <div class="sp-row-name">Presensi &amp; Kehadiran Rapat</div>
                                            <div class="sp-row-desc">Log kehadiran harian, rapat QR, dan rekap otomatis.</div>
                                        </div>
                                    </div>

                                    <div class="sp-feature-row">
                                        <div class="sp-row-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                                            </svg>
                                        </div>
                                        <div class="sp-row-text">
                                            <div class="sp-row-name">Kinerja &amp; Bukti Fisik e-Kinerja</div>
                                            <div class="sp-row-desc">Agenda harian, dokumentasi kegiatan, dan pemantauan bulanan.</div>
                                        </div>
                                    </div>

                                    <div class="sp-feature-row">
                                        <div class="sp-row-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                            </svg>
                                        </div>
                                        <div class="sp-row-text">
                                            <div class="sp-row-name">Surat Tugas &amp; Perjalanan Dinas</div>
                                            <div class="sp-row-desc">Penerbitan resmi dengan verifikasi keaslian barcode.</div>
                                        </div>
                                    </div>

                                    <div class="sp-feature-row">
                                        <div class="sp-row-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                                            </svg>
                                        </div>
                                        <div class="sp-row-text">
                                            <div class="sp-row-name">Tunjangan Kinerja, Cuti &amp; Piket</div>
                                            <div class="sp-row-desc">Perhitungan tukin transparan, persetujuan cuti, dan jadwal piket.</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="sp-showcase-foot">
                                    <span>Portal Internal ASN &amp; Pegawai</span>
                                    <span class="sp-status-pill">
                                        <span class="sp-status-dot" aria-hidden="true"></span>
                                        Sistem Aktif
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Modules Section -->
            <section id="modul" class="sp-section sp-section-alt">
                <div class="sp-container">
                    <div class="sp-section-head">
                        <span class="sp-section-kicker">Kapabilitas Terpadu</span>
                        <h2 class="sp-section-title">Satu Portal untuk Seluruh Layanan Kinerja</h2>
                        <p class="sp-section-subtitle">
                            Dirancang khusus untuk mendukung alur kerja pegawai dan pimpinan BPMP Provinsi Kalimantan Timur secara efisien, terukur, dan terverifikasi.
                        </p>
                    </div>

                    <div class="sp-modules-grid">
                        <article class="sp-module-card">
                            <div class="sp-module-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <h3 class="sp-module-title">Presensi &amp; Kehadiran</h3>
                            <p class="sp-module-desc">Pencatatan kehadiran harian, presensi rapat berbasis kode QR, impor log, dan ringkasan kedisiplinan terstruktur.</p>
                        </article>

                        <article class="sp-module-card">
                            <div class="sp-module-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />
                                </svg>
                            </div>
                            <h3 class="sp-module-title">Kinerja &amp; Bukti Fisik</h3>
                            <p class="sp-module-desc">Pengelolaan agenda kerja harian, laporan e-Kinerja, unggah bukti fisik bulanan, serta pemantauan skor performa oleh pimpinan.</p>
                        </article>

                        <article class="sp-module-card">
                            <div class="sp-module-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                            </div>
                            <h3 class="sp-module-title">Surat Tugas &amp; Perjadin</h3>
                            <p class="sp-module-desc">Penerbitan surat tugas elektronik lengkap dengan barcode verifikasi keaslian serta dokumentasi laporan perjalanan dinas.</p>
                        </article>

                        <article class="sp-module-card">
                            <div class="sp-module-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                                </svg>
                            </div>
                            <h3 class="sp-module-title">Tunjangan Kinerja</h3>
                            <p class="sp-module-desc">Perhitungan tunjangan kinerja yang transparan, rekapitulasi pembayaran, riwayat potongan, dan cetak slip tukin digital.</p>
                        </article>

                        <article class="sp-module-card">
                            <div class="sp-module-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                </svg>
                            </div>
                            <h3 class="sp-module-title">Cuti &amp; Jadwal Piket</h3>
                            <p class="sp-module-desc">Pengajuan cuti dengan alur persetujuan berjenjang serta manajemen jadwal piket cerdas yang mendeteksi bentrok dinas.</p>
                        </article>

                        <article class="sp-module-card">
                            <div class="sp-module-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                                </svg>
                            </div>
                            <h3 class="sp-module-title">Arsip Digital &amp; Tools</h3>
                            <p class="sp-module-desc">Penyimpanan arsip kedinasan dan kepegawaian, pembuatan notulen rapat, dokumen MiK, serta sinkronisasi Google Drive.</p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- Philosophy Section -->
            <section id="filosofi" class="sp-section">
                <div class="sp-container">
                    <div class="sp-philosophy-grid">
                        <div class="sp-philosophy-copy">
                            <span class="sp-section-kicker">Filosofi &amp; Komitmen</span>
                            <h2 class="sp-section-title">Menegakkan Standar Profesionalisme Aparatur</h2>
                            <p class="sp-philosophy-text">
                                SIPEGA hadir sebagai fondasi digital BPMP Provinsi Kalimantan Timur dalam memperkuat budaya kerja yang terukur, bersih, dan melayani. Setiap pencatatan kehadiran, penugasan, hingga evaluasi kinerja dibangun di atas prinsip integritas menuju Zona Integritas Wilayah Bebas dari Korupsi (ZI-WBK).
                            </p>
                            <div class="sp-campaign-badge">
                                <img src="{{ asset('images/ramah-bermutu.png') }}" alt="Pendidikan Bermutu Untuk Semua - Kemendikdasmen RAMAH">
                            </div>
                        </div>

                        <div class="sp-pillars">
                            <div class="sp-pillar">
                                <div class="sp-pillar-num">01</div>
                                <div>
                                    <h3>Presisi Data</h3>
                                    <p>Integrasi langsung antara kehadiran, jadwal tugas, perjalanan dinas, dan cuti meminimalkan kesalahan pencatatan manual.</p>
                                </div>
                            </div>
                            <div class="sp-pillar">
                                <div class="sp-pillar-num">02</div>
                                <div>
                                    <h3>Transparansi Kinerja</h3>
                                    <p>Setiap pegawai dan pimpinan memperoleh visibilitas yang jelas atas capaian agenda, bukti fisik, dan komponen tunjangan kinerja.</p>
                                </div>
                            </div>
                            <div class="sp-pillar">
                                <div class="sp-pillar-num">03</div>
                                <div>
                                    <h3>Akuntabilitas Institusional</h3>
                                    <p>Dokumen resmi dilengkapi verifikasi digital sehingga riwayat penugasan dan persetujuan dapat ditelusuri kapan saja.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Closing CTA -->
            <section class="sp-section" style="padding-top: 2rem; padding-bottom: 5rem; border-top: none;">
                <div class="sp-container">
                    <div class="sp-cta-band">
                        <div class="sp-cta-band-copy">
                            <h2>Siap Mengakses Portal SIPEGA?</h2>
                            <p>Masuk menggunakan NIP atau email dinas terdaftar untuk mengelola presensi, agenda kinerja, surat tugas, dan layanan kepegawaian Anda.</p>
                        </div>
                        <div class="sp-cta-band-action">
                            @if (Route::has('login'))
                                @auth
                                    <a href="{{ url('/dashboard') }}" class="sp-btn-primary">
                                        <span>Buka Dashboard</span>
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                        </svg>
                                    </a>
                                @else
                                    <a href="{{ route('login') }}" class="sp-btn-primary">
                                        <span>Masuk ke Sistem</span>
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                        </svg>
                                    </a>
                                @endauth
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Institutional Footer -->
        <footer class="sp-footer">
            <div class="sp-container">
                <div class="sp-footer-top">
                    <div class="sp-footer-brand">
                        <div class="sp-footer-crest">
                            <img src="{{ asset('images/logo-sipega.png') }}" alt="SIPEGA">
                        </div>
                        <div>
                            <div class="sp-footer-org">BPMP Provinsi Kalimantan Timur</div>
                            <div class="sp-footer-sub">Kementerian Pendidikan Dasar dan Menengah</div>
                        </div>
                    </div>

                    <div class="sp-footer-links">
                        <a href="#beranda">Beranda</a>
                        <a href="#modul">Modul</a>
                        <a href="#filosofi">Filosofi</a>
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}">Masuk Portal</a>
                        @endif
                    </div>
                </div>

                <div class="sp-footer-bottom">
                    <span>&copy; {{ date('Y') }} BPMP Provinsi Kalimantan Timur. Seluruh hak cipta dilindungi.</span>
                    <span>SIPEGA &middot; Sistem Informasi Performa dan Penugasan</span>
                </div>
            </div>
        </footer>

        <script>
            (function () {
                const header = document.getElementById('spHeader');
                if (!header) return;
                const onScroll = () => {
                    header.classList.toggle('is-scrolled', window.scrollY > 24);
                };
                onScroll();
                window.addEventListener('scroll', onScroll, { passive: true });
            })();
        </script>
    </body>
</html>
