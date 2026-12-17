@extends('layouts.lean-media')

@section('title', 'Dashboard · PT. Parkland World Indonesia 2')

@section('content')
<div class="lm-dashboard">
    @unless ($schemaReady)
        <div class="alert alert-warning" role="status">Database LEAN MEDIA belum siap. Dashboard tetap bisa dibuka, tetapi angka ringkasan belum tersedia.</div>
    @endunless

    <section class="lm-dashboard-hero" aria-labelledby="lm-dashboard-title">
        <div class="lm-hero-dots" aria-hidden="true"></div>
        <div class="lm-hero-content">
            <span class="lm-company-pill"><i class="bi bi-shield-check"></i> PT. Parkland World Indonesia 2</span>
            <h1 id="lm-dashboard-title">WELCOME TO DIGITALIZATION</h1>
            <p class="lm-hero-subtitle">Transforming Work Through Digital Innovation</p>
            <p class="lm-hero-description">Membangun ekosistem digital yang terintegrasi untuk mendukung transformasi proses kerja, pengelolaan informasi, dan inovasi operasional perusahaan.</p>
        </div>
    </section>

    <section class="lm-modules" aria-labelledby="lm-modules-title">
        <h2 id="lm-modules-title" class="lm-section-label">MODUL UTAMA</h2>
        <a href="{{ route('areas.index') }}" class="lm-module-card">
            <span class="lm-module-accent" aria-hidden="true"></span>
            <span class="lm-module-icon">
                <svg class="lm-shoe-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" role="img" aria-label="Ikon sepatu">
                    <path d="M3.2 14.2c.3-.8 1.1-1.3 2-1.2l3.1.4c1.2.1 2.2-.2 3.2-1l1.2-1a2 2 0 0 1 2.7.1l2.2 2.1c.5.5 1.2.8 1.9.9l1.2.2a2.4 2.4 0 0 1 2 2.4v1.1c0 1-.8 1.8-1.8 1.8H5.5c-.8 0-1.5-.5-1.8-1.2l-1-2.3a2.6 2.6 0 0 1 .5-2.3Zm4-4.3 1.4-1.4a1.1 1.1 0 0 1 1.6 0l1 1-1.4 1.2c-.6.5-1.3.8-2 .9l-.6-1.7Zm-4.7 7.4a.8.8 0 0 0 .8.8h14.6v-.1a.6.6 0 0 0-.5-.6l-1.2-.2a5.2 5.2 0 0 1-2.8-1.4l-2.2-2.1a.2.2 0 0 0-.3 0l-1.2 1a5.5 5.5 0 0 1-4.6 1.3L5 15a.4.4 0 0 0-.4.2l-1.2 1.4a.9.9 0 0 0-.1.7Z"/>
                </svg>
            </span>
            <span class="lm-module-copy">
                <strong>LEAN MEDIA</strong>
                <span>Model sepatu, proses kerja, SOP per halaman, dan video pendamping.</span>
                <span>Cari nama proses PDF dan kelola media kerja dari satu tempat.</span>
            </span>
            <span class="lm-module-cta">Masuk Lean Media <i class="bi bi-arrow-right"></i></span>
        </a>
    </section>
</div>

<style>
    .lm-dashboard{max-width:1700px;margin:0 auto;padding:18px 20px 34px;color:#17243b}
    .lm-dashboard-hero{position:relative;isolation:isolate;min-height:210px;overflow:hidden;display:flex;align-items:center;justify-content:center;padding:25px 32px;border-radius:20px;background:linear-gradient(112deg,#101e40 0%,#102b45 55%,#07505b 100%);box-shadow:0 16px 32px rgba(18,39,68,.17);text-align:center;color:#e9f4ff}
    .lm-hero-content{position:relative;z-index:2;max-width:900px}
    .lm-company-pill{display:inline-flex;align-items:center;gap:8px;padding:7px 13px;border:1px solid rgba(150,192,229,.2);border-radius:999px;background:rgba(11,25,48,.34);color:#d8e7f6;font-size:.75rem;font-weight:700}
    .lm-company-pill i{color:#32d3df}
    .lm-dashboard-hero h1{margin:17px 0 7px;color:#d7edff;font-size:clamp(1.65rem,3vw,2.5rem);font-weight:800;letter-spacing:.02em;line-height:1.15}
    .lm-hero-subtitle{margin:0;color:#e4f2ff;font-size:1rem}
    .lm-hero-description{margin:8px 0 0;color:#b9cede;font-size:.9rem}
    .lm-modules{margin-top:26px}
    .lm-section-label{display:flex;align-items:center;gap:8px;margin:0 0 11px;color:#5a718c;font-size:.7rem;font-weight:800;letter-spacing:.1em}
    .lm-section-label i{color:#31abc3;font-size:.86rem}
    .lm-module-card{position:relative;min-height:164px;display:flex;align-items:center;gap:20px;overflow:hidden;padding:28px 30px;border:1px solid #dfe7f1;border-radius:17px;background:#fff;color:inherit;text-decoration:none;box-shadow:0 6px 18px rgba(31,57,88,.06);transition:transform .16s ease,box-shadow .16s ease,border-color .16s ease}
    .lm-module-card:hover{transform:translateY(-2px);border-color:#b7cdf5;box-shadow:0 12px 24px rgba(31,57,88,.1);color:inherit}
    .lm-module-accent{position:absolute;left:0;top:16px;bottom:16px;width:5px;border-radius:0 4px 4px 0;background:linear-gradient(#3981fa,#1459d9)}
    .lm-module-icon{flex:0 0 112px;width:112px;height:82px;display:grid;place-items:center;overflow:hidden;border-radius:13px;background:#f0f4fa;color:#2368e8}
    .lm-shoe-icon{width:48px;height:48px;fill:currentColor}
    .lm-module-copy{display:flex;min-width:0;flex:1;flex-direction:column;gap:5px}
    .lm-module-copy strong{margin-bottom:2px;color:#172a46;font-size:1.18rem;font-weight:800;letter-spacing:.02em}
    .lm-module-copy>span{color:#6b7e96;font-size:.83rem}
    .lm-module-copy .lm-module-route{margin-top:4px;color:#54708f;font-size:.75rem;font-weight:700}
    .lm-module-route i{color:#1765e8}
    .lm-module-cta{flex:0 0 auto;display:inline-flex;align-items:center;gap:9px;padding:11px 15px;border-radius:9px;background:#1765e8;color:#fff;font-size:.8rem;font-weight:700}
    .lm-module-card:hover .lm-module-cta{background:#0e50c8}
    @media(max-width:600px){.lm-dashboard{padding:12px 10px 24px}.lm-dashboard-hero{min-height:200px;padding:24px 15px;border-radius:15px}.lm-dashboard-hero h1{font-size:1.55rem}.lm-hero-subtitle{font-size:.88rem}.lm-hero-description{font-size:.75rem}.lm-module-card{align-items:flex-start;flex-wrap:wrap;gap:12px;padding:20px 16px 18px 21px}.lm-module-icon{flex-basis:88px;width:88px;height:66px;border-radius:11px}.lm-module-copy{flex-basis:calc(100% - 102px)}.lm-module-copy strong{font-size:1rem}.lm-module-copy>span{font-size:.75rem}.lm-module-cta{margin-left:100px;padding:9px 11px;font-size:.74rem}}
</style>
@endsection
