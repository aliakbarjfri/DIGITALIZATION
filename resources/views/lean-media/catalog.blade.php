@extends('layouts.lean-media')

@section('title', 'Model Sepatu · LEAN MEDIA')

@section('content')
<div class="lm-page container-fluid">
    @if (! $schemaReady)
        <div class="alert alert-warning" role="status"><strong>Pratinjau antarmuka.</strong> Tabel LEAN MEDIA di DIGITALIZATION_DB belum tersedia, jadi katalog data belum ditampilkan.</div>
    @endif
    <div class="lm-page-heading">
        <div>
            <div class="lm-eyebrow"><svg class="lm-shoe-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M3.2 14.2c.3-.8 1.1-1.3 2-1.2l3.1.4c1.2.1 2.2-.2 3.2-1l1.2-1a2 2 0 0 1 2.7.1l2.2 2.1c.5.5 1.2.8 1.9.9l1.2.2a2.4 2.4 0 0 1 2 2.4v1.1c0 1-.8 1.8-1.8 1.8H5.5c-.8 0-1.5-.5-1.8-1.2l-1-2.3a2.6 2.6 0 0 1 .5-2.3Zm4-4.3 1.4-1.4a1.1 1.1 0 0 1 1.6 0l1 1-1.4 1.2c-.6.5-1.3.8-2 .9l-.6-1.7Zm-4.7 7.4a.8.8 0 0 0 .8.8h14.6v-.1a.6.6 0 0 0-.5-.6l-1.2-.2a5.2 5.2 0 0 1-2.8-1.4l-2.2-2.1a.2.2 0 0 0-.3 0l-1.2 1a5.5 5.5 0 0 1-4.6 1.3L5 15a.4.4 0 0 0-.4.2l-1.2 1.4a.9.9 0 0 0-.1.7Z"/></svg> LEAN MEDIA</div>
            <h1>Model Sepatu</h1>
            <p>Pilih model untuk melihat proses kerja dan media pendukungnya.</p>
        </div>
        <div class="lm-total"><span>{{ number_format($catalog->total(), 0, ',', '.') }}</span><small>model tersedia</small></div>
    </div>

    <form method="GET" action="{{ route('areas.index') }}" class="lm-filters">
        <label class="lm-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari model, brand, atau proses..." aria-label="Cari model, brand, atau proses">
        </label>
        <button type="submit" class="btn lm-search-button"><i class="bi bi-search me-1" aria-hidden="true"></i>Cari</button>
        @if ($search !== '')<a href="{{ route('areas.index') }}" class="lm-reset">Reset</a>@endif
    </form>

    <div class="lm-results-line">
        <span>{{ number_format($catalog->total(), 0, ',', '.') }} model ditemukan{{ $search !== '' ? ' untuk “'.$search.'”' : '' }}</span>
        <span class="lm-readonly"><i class="bi bi-database-check"></i> Data produksi</span>
    </div>

    @if ($catalog->isEmpty())
        <div class="lm-empty"><i class="bi bi-search"></i><h2>Model tidak ditemukan</h2><p>Coba kata kunci yang berbeda.</p></div>
    @else
        <div class="lm-model-grid">
            @foreach ($catalog as $model)
                <a href="{{ route('media.show', $model->id) }}" class="lm-model-card">
                    <div class="lm-cover-wrap">
                        @if ($model->cover_url)
                            <img src="{{ $model->cover_url }}" alt="Cover {{ $model->model_sepatu }}" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.classList.remove('d-none')">
                            <div class="lm-cover-fallback d-none"><i class="bi bi-image"></i><span>LEAN MEDIA</span></div>
                        @else
                            <div class="lm-cover-fallback"><i class="bi bi-image"></i><span>Cover tidak tersedia</span></div>
                        @endif
                    </div>
                    <div class="lm-card-body">
                        <div class="lm-brand">{{ is_numeric($model->brand) ? 'New Balance' : ($model->brand ?: 'LEAN MEDIA') }}</div>
                        <h2>{{ $model->model_sepatu }}</h2>
                        <div class="lm-card-meta">
                            <span><i class="bi bi-list-check"></i> {{ (int) $model->process_count }} pilihan proses</span>
                            <span>{{ (int) $model->sop_count }} gambar SOP</span>
                        </div>
                        <div class="lm-card-link">Lihat proses <i class="bi bi-arrow-right"></i></div>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="lm-pagination">{{ $catalog->links() }}</div>
    @endif
</div>

<style>
    .lm-page{padding:24px 28px 42px;max-width:1600px;margin:0 auto;color:#17243b}
    .lm-page-heading{display:flex;justify-content:space-between;align-items:center;gap:18px;margin:0 0 20px}
    .lm-eyebrow{display:flex;align-items:center;gap:5px;font-size:.72rem;font-weight:800;letter-spacing:.12em;color:#2563eb;text-transform:uppercase;margin-bottom:5px}.lm-shoe-icon{flex:0 0 auto}
    .lm-page-heading h1{font-size:clamp(1.55rem,2.1vw,2rem);font-weight:750;line-height:1.2;margin:0;color:#10213c}
    .lm-page-heading p{margin:6px 0 0;color:#718096;font-size:.9rem}
    .lm-total{background:#fff;border:1px solid #e4eaf2;border-radius:13px;padding:9px 15px;min-width:116px;text-align:right;box-shadow:0 4px 14px #203a5d0a}
    .lm-total span,.lm-total small{display:block}.lm-total span{font-size:1.25rem;line-height:1.25;font-weight:750;color:#173b70}.lm-total small{color:#7b8799;font-size:.7rem}
    .lm-filters{display:flex;gap:9px;align-items:center;background:#fff;padding:9px;border:1px solid #e4eaf2;border-radius:13px;box-shadow:0 4px 14px #203a5d08;margin-bottom:16px}
    .lm-search{height:42px;display:flex;align-items:center;gap:10px;padding:0 12px;border:1px solid #dce4ee;border-radius:9px;flex:1;color:#8290a3;min-width:180px;margin:0}
    .lm-search i{flex:0 0 auto;font-size:.9rem}.lm-search input{height:100%;min-width:0;border:0!important;outline:0!important;box-shadow:none!important;padding:0!important;width:100%;background:transparent!important;color:#17243b!important;font-size:.86rem}
    .lm-search input::placeholder{color:#8996a8;opacity:1}.lm-search-button{height:42px!important;min-width:86px;padding:0 16px!important;background:#155eef!important;color:#fff!important;border:0!important;border-radius:9px!important;font-size:.86rem;font-weight:650}.lm-search-button:hover{background:#0e4dc9!important;color:#fff!important}.lm-reset{color:#687990;text-decoration:none;padding:8px;font-size:.85rem}
    .lm-results-line{display:flex;justify-content:space-between;align-items:center;color:#718096;font-size:.82rem;margin:0 2px 10px}.lm-readonly{color:#68809f;font-size:.76rem}
    .lm-model-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
    .lm-model-card{display:block;min-width:0;overflow:hidden;background:#fff;border:1px solid #e4eaf2;border-radius:14px;color:inherit!important;text-decoration:none!important;box-shadow:0 5px 18px #203a5d0a;transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease}
    .lm-model-card:hover{transform:translateY(-2px);border-color:#b7cdf5;box-shadow:0 10px 22px #173b7015}
    .lm-cover-wrap{height:164px;position:relative;background:linear-gradient(145deg,#f8fafc,#eef3f9);display:flex;align-items:center;justify-content:center;padding:12px}
    .lm-cover-wrap img{width:100%;height:100%;object-fit:contain}.lm-cover-fallback{height:100%;width:100%;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:7px;color:#92a0b3;font-size:.68rem;letter-spacing:.08em;font-weight:700}.lm-cover-fallback i{font-size:2rem}
    .lm-card-body{padding:12px 14px 13px}.lm-brand{font-size:.7rem;color:#8290a3;font-weight:650;margin-bottom:3px}.lm-card-body h2{font-size:.98rem;font-weight:750;line-height:1.35;color:#142543;margin:0;min-height:2.55rem;display:flex;align-items:center}
    .lm-card-meta{display:flex;justify-content:space-between;gap:7px;color:#75849a;font-size:.69rem;padding:9px 0;border-top:1px solid #edf1f6;margin-top:8px;white-space:nowrap}.lm-card-meta i{color:#2563eb}.lm-card-link{color:#155eef;font-weight:700;font-size:.78rem}.lm-pagination{display:flex;justify-content:center;margin-top:22px}.lm-empty{text-align:center;background:#fff;border:1px dashed #cad4e2;border-radius:16px;padding:48px 20px;color:#718096}.lm-empty>i{font-size:2rem;color:#8da0bb}.lm-empty h2{font-size:1.1rem;color:#263a58;margin-top:10px}
    @media(max-width:1200px){.lm-model-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
    @media(max-width:800px){.lm-model-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}.lm-page{padding:20px 16px 32px}.lm-cover-wrap{height:145px}.lm-card-body{padding:11px 12px}.lm-page-heading{align-items:center}}
    @media(max-width:560px){.lm-page{padding:16px 12px 28px}.lm-page-heading{align-items:flex-start;margin-bottom:16px}.lm-total{padding:8px 11px;min-width:93px}.lm-total span{font-size:1.1rem}.lm-page-heading p{font-size:.82rem;max-width:240px}.lm-filters{gap:6px;padding:7px}.lm-search{height:40px;min-width:0;padding:0 9px;gap:7px}.lm-search-button{height:40px!important;min-width:70px;padding:0 10px!important}.lm-model-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.lm-cover-wrap{height:116px;padding:8px}.lm-card-body{padding:9px}.lm-brand{font-size:.64rem}.lm-card-body h2{font-size:.84rem;min-height:2.2rem}.lm-card-meta{font-size:.62rem;display:block;padding:7px 0}.lm-card-meta span{display:block}.lm-card-link{font-size:.73rem}.lm-results-line{font-size:.75rem;margin-top:12px}}
body[data-bs-theme="light"]:has(.lm-page) .app-main,body[data-bs-theme="light"]:has(.lm-page) .app-content{background:#fff!important}.lm-page{background:#fff}.lm-cover-wrap{background:#fff}body[data-bs-theme="dark"] .lm-page{background:transparent}
</style>
@endsection
