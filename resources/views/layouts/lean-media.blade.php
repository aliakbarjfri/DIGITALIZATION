<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="dark light">
    <meta name="theme-color" content="#007bff">
    <title>PT. Parkland World Indonesia 2</title>
    <link rel="icon" type="image/png" href="{{ asset('qco-template/img/Logo PWI.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('qco-template/css/adminlte.css') }}">
    <link rel="stylesheet" href="{{ asset('qco-template/css/iot-theme.css') }}">
    <style>
        .lm-sidebar-parent{position:relative}.lm-sidebar-main{padding-right:42px!important}.lm-sidebar-tree-toggle{position:absolute;right:10px;top:7px;transform:none;display:grid;place-items:center;width:30px;height:30px;border:0;border-radius:8px;background:transparent;color:var(--iot-text-dim);z-index:2}.lm-sidebar-tree-toggle:hover{background:rgba(56,189,248,.12);color:#38bdf8}.lm-sidebar-tree-toggle .nav-arrow{transition:transform .2s ease}.lm-sidebar-parent.menu-open>.lm-sidebar-tree-toggle .nav-arrow{transform:rotate(90deg);color:var(--iot-accent)}.lm-inline-edit-form{display:flex;flex-wrap:wrap;align-items:flex-end;gap:7px}
        .lm-inline-edit-header,.lm-inline-edit-actions{display:flex;align-items:center;justify-content:space-between;gap:8px;flex:1 0 100%;width:100%}
        .lm-inline-edit-header{padding-bottom:6px;border-bottom:1px solid #e1e8f2;color:#173b70;font-size:.8rem}
        .lm-inline-edit-x{display:grid;place-items:center;width:28px;height:28px;border:1px solid #dce5f0;border-radius:8px;background:#fff;color:#52657f}
        .lm-inline-edit-actions{justify-content:flex-end;margin-top:3px}
        .digi-management .digi-actions details[open]{width:100%;min-width:0;flex:1 0 100%}
        .digi-management .digi-actions details[open]>.lm-inline-edit-form{box-sizing:border-box;width:100%;min-width:0;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-items:start;gap:10px;padding:12px;margin-top:8px;border:1px solid #dce6f4;border-radius:12px;background:linear-gradient(145deg,#f8faff,#f2f6fd);box-shadow:0 4px 12px rgba(23,59,112,.06)}
        .digi-management .lm-inline-edit-form>*{min-width:0}
        .digi-management .lm-inline-edit-form>label{display:block;margin:0;color:#52657f;font-size:.7rem;font-weight:700}
        .digi-management .lm-inline-edit-form>label input{display:block;width:100%;min-width:0;max-width:100%;margin-top:5px;box-sizing:border-box}
        .digi-management .lm-inline-edit-form>label:nth-of-type(3){grid-column:1/-1}
        .digi-management .lm-inline-edit-form>label input[type=file]{font-size:.68rem;padding:.35rem;overflow:hidden}
        .digi-management .lm-inline-edit-form>.lm-inline-edit-header,.digi-management .lm-inline-edit-form>.lm-inline-edit-actions{grid-column:1/-1;width:100%;min-width:0}
        .digi-management .lm-inline-edit-actions{justify-content:flex-end;flex-wrap:nowrap;margin-top:0;padding-top:9px;border-top:1px solid #e2eaf5}
        .digi-management .lm-inline-edit-actions .btn{white-space:nowrap;min-height:36px;padding:.4rem .7rem}
        .digi-management .lm-inline-edit-actions .btn-primary{min-width:0}
        @media (max-width: 700px) {
            body:has(.digi-detail) .app-content>.container-fluid{padding-left:0!important;padding-right:0!important}
            .digi-detail{width:100%;max-width:none;margin:0;padding:10px 4px 28px}
            .digi-detail-section{padding:10px}
            .digi-detail-heading{padding:10px}
            .digi-viewer-meta{gap:6px;font-size:.7rem}
            .digi-pdf-toolbar{padding-left:6px;padding-right:6px}
            .digi-pdf-toolbar{flex-wrap:wrap;justify-content:center;gap:5px}
            .digi-pdf-pages{gap:5px}
            .digi-pdf-pages>span{min-width:44px}
            .digi-management .digi-actions details[open]>.lm-inline-edit-form{gap:8px;padding:10px}
            .digi-management .lm-inline-edit-actions .btn{font-size:.72rem;padding:.4rem .6rem}
            .digi-pdf-zoom{gap:5px;margin-left:0;padding-left:0;border-left:0}
            .digi-pdf-arrow,.digi-pdf-tool{width:32px;height:32px}
            .digi-pdf-percent{min-width:44px}
        }
        .digi-pdf-fullscreen-header,.digi-pdf-fullscreen-footer{transition:opacity .25s ease}
        .digi-pdf-fullscreen-header.digi-pdf-controls-hidden,.digi-pdf-fullscreen-footer.digi-pdf-controls-hidden{opacity:0;pointer-events:none}
        @media (orientation: landscape) and (max-height: 520px) {
            .digi-pdf-fullscreen{padding:3px 10px 4px}
            .digi-pdf-fullscreen-header{min-height:36px;padding:0;border:0;gap:8px}
            .digi-pdf-fullscreen-title strong{font-size:.75rem}
            .digi-pdf-fullscreen-title span{display:none}
            .digi-pdf-fullscreen-header .digi-pdf-tool{width:32px;height:32px}
            .digi-pdf-fullscreen-stage{position:absolute;inset:0;z-index:0;padding:0;overflow:hidden}.digi-pdf-fullscreen-image{width:auto!important;height:100dvh!important;max-width:none!important;max-height:none!important;object-fit:contain}.digi-pdf-fullscreen-header,.digi-pdf-fullscreen-footer{z-index:2}.digi-pdf-fullscreen-header{position:relative;background:linear-gradient(#080f1ddd,transparent)}.digi-pdf-fullscreen-footer{background:linear-gradient(transparent,#080f1ddd)}
            .digi-pdf-fullscreen-footer{position:absolute;z-index:2;left:10px;right:10px;bottom:5px;padding:0;border:0;pointer-events:none}
            .digi-pdf-fullscreen-nav{min-height:32px;padding:0 10px;gap:5px;font-size:.7rem;background:rgba(21,34,53,.86);pointer-events:auto}
            .digi-pdf-fullscreen-counter{font-size:.75rem;text-shadow:0 1px 4px #000}
        }
    </style>
    <style>
        @media (max-width: 767.98px) {
            .app-wrapper{grid-template-areas:"lte-app-header" "lte-app-main" "lte-app-footer";grid-template-columns:minmax(0,1fr)}
            #display_sidebar,.sidebar-overlay{display:none!important}
            #display_header .container-fluid>.navbar-nav:first-of-type>.nav-item:first-child{display:none!important}
            #display_header,.app-main,.app-footer{grid-column:1;min-width:0}
        }
    </style>
    @stack('styles')
</head>
<body class="layout-fixed sidebar-expand-lg sidebar-mini iot-dark-page"
      data-bs-theme="dark" data-iot-preset="midnight">
<div class="app-wrapper">
    <nav class="app-header navbar navbar-expand bg-transparent" id="display_header">
        <div class="container-fluid">
            <ul class="navbar-nav align-items-center">
                <li class="nav-item">
                    <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Buka atau tutup navigasi">
                        <i class="bi bi-list"></i>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('areas.index') }}" class="nav-link">LEAN MEDIA</a>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item">
                    <button class="nav-link border-0 bg-transparent" id="theme-toggle" type="button" aria-label="Ganti tema">
                        <i id="theme-icon" class="bi bi-sun"></i>
                    </button>
                </li>
            </ul>
        </div>
    </nav>

    <aside class="app-sidebar iot-dark-sidebar shadow" id="display_sidebar" data-bs-theme="dark">
        <div class="sidebar-brand">
            <a href="{{ route('areas.index') }}" class="brand-link">
                <img src="{{ asset('qco-template/img/Logo PWI.png') }}" alt="Logo PWI"
                     class="brand-image rounded-circle bg-white p-1 shadow-sm">
                <span class="brand-text fw-semibold">PT. PWI 2</span>
            </a>
        </div>
        <div class="sidebar-wrapper">
            <nav class="mt-2" aria-label="Navigasi LEAN MEDIA">
                <ul class="nav sidebar-menu flex-column" role="navigation"
                    aria-label="Menu LEAN MEDIA" data-accordion="false" id="navigation">
                    @php($isEditing = request()->routeIs('management.*', 'operations.*') || request()->boolean('edit'))
<li class="nav-item lm-sidebar-parent {{ $isEditing ? 'menu-open' : '' }}">
    <a href="{{ route('areas.index') }}" class="nav-link lm-sidebar-main {{ request()->routeIs('areas.index', 'areas.models', 'media.show') && ! $isEditing ? 'active' : '' }}" aria-label="LEAN MEDIA - kembali ke daftar model">
        <svg class="nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M3.2 14.2c.3-.8 1.1-1.3 2-1.2l3.1.4c1.2.1 2.2-.2 3.2-1l1.2-1a2 2 0 0 1 2.7.1l2.2 2.1c.5.5 1.2.8 1.9.9l1.2.2a2.4 2.4 0 0 1 2 2.4v1.1c0 1-.8 1.8-1.8 1.8H5.5c-.8 0-1.5-.5-1.8-1.2l-1-2.3a2.6 2.6 0 0 1 .5-2.3Zm4-4.3 1.4-1.4a1.1 1.1 0 0 1 1.6 0l1 1-1.4 1.2c-.6.5-1.3.8-2 .9l-.6-1.7Z"/></svg>
        <p>LEAN MEDIA</p>
    </a>
    <button type="button" class="lm-sidebar-tree-toggle" data-lte-toggle="treeview" aria-label="{{ $isEditing ? 'Tutup submenu manajemen' : 'Buka submenu manajemen' }}" aria-expanded="{{ $isEditing ? 'true' : 'false' }}">
        <i class="nav-arrow bi bi-chevron-right" aria-hidden="true"></i>
    </button>
    <ul class="nav nav-treeview">
        <li class="nav-item"><a href="{{ route('management.index') }}" class="nav-link {{ $isEditing ? 'active' : '' }}"><i class="nav-icon bi bi-pencil-square" aria-hidden="true"></i><p>Manajemen LEAN MEDIA</p></a></li>
    </ul>
</li></ul>
            </nav>
        </div>
    </aside>

    <main class="app-main">
        @hasSection('content-header')
            <div class="app-content-header"><div class="container-fluid">@yield('content-header')</div></div>
        @endif
        <div class="app-content"><div class="container-fluid">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="status">
                    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <strong>Periksa kembali data yang dikirim.</strong>
                    <ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </div></div>
    </main>

    <footer class="app-footer"><strong>PT. Parkland World Indonesia 2</strong><span class="float-end d-none d-sm-inline">LEAN Project</span></footer>
</div>

<script>
    (() => {
        const body = document.body;
        const button = document.getElementById('theme-toggle');
        const icon = document.getElementById('theme-icon');
        const stored = localStorage.getItem('lean_media_theme');
        const applyTheme = (theme) => {
            body.setAttribute('data-bs-theme', theme);
            body.classList.toggle('iot-dark-page', theme === 'dark');
            icon?.classList.toggle('bi-sun', theme === 'dark');
            icon?.classList.toggle('bi-moon', theme !== 'dark');
            localStorage.setItem('lean_media_theme', theme);
        };
        applyTheme(stored || 'dark');
        button?.addEventListener('click', () => applyTheme(body.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark'));
    })();
</script>
<script>
(() => {
    const enhanceUpdateForm = (details) => {
        if (!details?.open || details.dataset.cancelControls === 'ready') return;
        const form = details.querySelector(':scope > form');
        if (!form) return;

        details.dataset.cancelControls = 'ready';
        form.classList.add('lm-inline-edit-form');

        const header = document.createElement('div');
        header.className = 'lm-inline-edit-header';
        const title = document.createElement('strong');
        title.textContent = 'Edit data';
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'lm-inline-edit-x';
        close.setAttribute('aria-label', 'Tutup tanpa menyimpan');
        close.dataset.lmCancelUpdate = 'true';
        close.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
        header.append(title, close);
        form.prepend(header);

        const submit = form.querySelector('button[type="submit"], button:not([type])');
        const actions = document.createElement('div');
        actions.className = 'lm-inline-edit-actions';
        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'btn btn-sm btn-outline-secondary';
        cancel.dataset.lmCancelUpdate = 'true';
        cancel.textContent = 'Batal';
        actions.append(cancel);
        if (submit) actions.append(submit);
        form.append(actions);
    };

    document.addEventListener('click', (event) => {
        const summary = event.target.closest('details > summary');
        if (summary) window.setTimeout(() => enhanceUpdateForm(summary.parentElement), 0);

        if (event.target.closest('[data-lm-cancel-update]')) {
            const details = event.target.closest('details');
            const form = details?.querySelector(':scope > form');
            form?.reset();
            if (details) details.open = false;
        }
    });

    document.querySelectorAll('details[open]').forEach(enhanceUpdateForm);
})();
</script>
<script>
(() => {
    const closePdfScreen = () => {
        try { screen.orientation?.unlock?.(); } catch (_) {}
        if (document.fullscreenElement) document.exitFullscreen?.().catch(() => {});
    };

    document.addEventListener('click', (event) => {
        if (event.target.closest('.digi-pdf-fullscreen-button, .digi-pdf-page-image')) {
            const enterFullscreen = document.documentElement.requestFullscreen?.({ navigationUI: 'hide' });
            if (enterFullscreen) {
                Promise.resolve(enterFullscreen)
                    .then(() => screen.orientation?.lock?.('landscape'))
                    .catch(() => {});
            } else {
                try { screen.orientation?.lock?.('landscape')?.catch?.(() => {}); } catch (_) {}
            }
        }

        const stage = event.target.closest('.digi-pdf-fullscreen-stage');
        if (event.target.closest('.digi-pdf-close') || (stage && event.target === stage)) closePdfScreen();
    });

    document.addEventListener('fullscreenchange', () => {
        if (!document.fullscreenElement) {
            try { screen.orientation?.unlock?.(); } catch (_) {}
        }
    });
})();
</script>
@stack('scripts')
</body>
</html>
