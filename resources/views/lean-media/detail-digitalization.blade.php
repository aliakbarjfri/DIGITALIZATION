@extends('layouts.lean-media')
@section('title', $shoe->model_name.' · Detail LEAN MEDIA')
@section('content')
@php
    $viewerProcesses = $shoe->modelProcesses->map(function ($assignment) use ($pageVideoSchemaReady) {
        $media = $assignment->process->media;
        return [
            'id' => $assignment->id,
            'process_id' => $assignment->process_id,
            'process_name' => $assignment->process->name,
            'media_id' => $media->id,
            'media_name' => $media->name,
            'media_code' => strtoupper((string) $media->code),
            'documents' => $assignment->documents->map(fn ($document) => [
                'id' => $document->id,
                'name' => $document->original_name,
                'url' => asset('storage/'.$document->file_path),
                'mime' => (string) $document->mime_type,
                'size' => $document->file_size,
                'infoUrl' => route('media.documents.info', $document->id),
                'pageUrl' => route('media.documents.page', ['document' => $document->id, 'page' => 1]),
                'pageVideos' => $pageVideoSchemaReady ? $document->pageVideos->map(fn ($video) => [
                    'id' => $video->id,
                    'page' => $video->page_number,
                    'name' => $video->original_name,
                    'url' => asset('storage/'.$video->video_path),
                    'mime' => $video->mime_type,
                    'size' => $video->file_size,
                ])->values() : [],
            ])->values(),
        ];
    })->values();
@endphp
<div class="digi-detail container-fluid" x-data="{
    processCatalog: @js($viewerProcesses),
    managementUrl: @js(route('management.models.show', $shoe->id)),
    activeProcessId: @js($viewerProcesses->first()['id'] ?? null),
    viewingVideo: false,
    activeDocumentIndex: 0,
    pdfPage: 1,
    pdfPageCount: 0,
    pdfPageProcessNames: [],
    pdfPageProcessStatuses: [],
    pdfOcrPageLoading: null,
    pdfZoom: 100,
    pdfLoading: false,
    pdfError: '',
    pdfRequest: 0,
    pdfFullscreen: false,
    pdfControlsVisible: true,
    pdfControlsTimer: null,
    activeProcess() { return this.processCatalog.find(item => Number(item.id) === Number(this.activeProcessId)) || null; },
    activeDocuments() { return this.activeProcess()?.documents || []; },
    activeDocument() { return this.activeDocuments()[this.activeDocumentIndex] || null; },
    currentPageVideo() {
        const video = this.activeDocument()?.pageVideos?.find(item => Number(item.page) === Number(this.pdfPage));
        return video || null;
    },
    viewerProcess() {
        const process = this.activeProcess();
        return this.viewingVideo && process ? { ...process, media_name: 'Video' } : process;
    },
    viewerDocument() { return this.viewingVideo ? this.currentPageVideo() : this.activeDocument(); },
    pageProcessName() {
        const pageName = this.pdfPageProcessNames[this.pdfPage - 1] || '';
        return pageName === 'PROSES tidak ada' ? '' : pageName;
    },
    async recognizePdfPageProcess() {
        const pageIndex = this.pdfPage - 1;
        const pageNumber = this.pdfPage;
        const processId = this.activeProcessId;
        const documentId = this.activeDocument()?.id;
        const requestId = this.pdfRequest;
        const loadingKey = [requestId, processId, documentId, pageNumber].join(':');
        if (pageIndex < 0 || this.pdfPageProcessNames[pageIndex] || this.pdfPageProcessStatuses[pageIndex] || this.activeProcess()?.media_code === 'SOP' || this.pdfOcrPageLoading === loadingKey || !this.isPdfDocument()) return;
        this.pdfOcrPageLoading = loadingKey;
        try {
            const image = new Image();
            image.src = this.pdfPageUrl();
            await image.decode();
            const headerCrop = { y: 0.05, width: 0.69, height: 0.15, scale: 2 };
            const headerCanvas = document.createElement('canvas');
            headerCanvas.width = Math.round(image.naturalWidth * headerCrop.width * headerCrop.scale);
            headerCanvas.height = Math.round(image.naturalHeight * headerCrop.height * headerCrop.scale);
            const headerContext = headerCanvas.getContext('2d');
            headerContext.drawImage(image, 0, Math.round(image.naturalHeight * headerCrop.y), Math.round(image.naturalWidth * headerCrop.width), Math.round(image.naturalHeight * headerCrop.height), 0, 0, headerCanvas.width, headerCanvas.height);
            const headerText = await window.recognizePdfProcessCrop(headerCanvas, true);
            const headerLines = headerText.split(/\r?\n/).map(line => line.replace(/\s+/g, ' ').trim()).filter(Boolean);
            const processLineIndex = headerLines.findIndex(line => /PROSES/i.test(line));
            let pageName = '';
            if (processLineIndex >= 0) {
                const processLine = headerLines[processLineIndex];
                const labelEnd = processLine.search(/PROSES/i) + 'PROSES'.length;
                pageName = processLine.slice(labelEnd).trim().replace(/^:/, '').trim();
                if (!pageName) {
                    for (const line of headerLines.slice(processLineIndex + 1, processLineIndex + 4)) {
                        const candidate = line.trim().replace(/^:/, '').trim();
                        if (candidate && !/^(STANDARD OPERATION PROCEDURE|PREPARATION|ASSEMBLING(?:\b|$)|MAIN QUALITY CHECKING POINT|NAMA MODEL|PT\.)/i.test(candidate)) { pageName = candidate; break; }
                    }
                }
            }
            pageName = pageName
                .replace(/[^A-Z0-9&'./() -]/gi, ' ')
                .replace(/\s+/g, ' ')
                .trim();
            if (!pageName || /^(STANDARD OPERATION PROCEDURE|PREPARATION|ASSEMBLING(?:\b|$)|MAIN QUALITY CHECKING POINT)$/i.test(pageName)) pageName = 'PROSES tidak ada';
            if (pageName && this.pdfRequest === requestId && this.activeProcessId === processId && this.activeDocument()?.id === documentId && this.pdfPage === pageNumber) {
                this.pdfPageProcessNames[pageIndex] = pageName;
                try { localStorage.setItem('digi-process-name-v6:' + documentId + ':' + (this.activeDocument()?.size || 0) + ':' + pageNumber, pageName); } catch {}
            }
        } catch (error) {
            console.warn('OCR nama proses halaman PDF gagal.', error);
        } finally {
            if (this.pdfOcrPageLoading === loadingKey) this.pdfOcrPageLoading = null;
        }
    },
    formattedProcessName() {
        const process = this.viewerProcess();
        if (!process) return '';
        const pageName = this.pageProcessName();
        return process.media_name + ' ' + process.process_name + (pageName ? ' - ' + pageName : '');
    },
    isPdfDocument() { return this.activeDocument()?.mime === 'application/pdf' || this.activeDocument()?.name?.toLowerCase().endsWith('.pdf'); },
    isPdf() { return !this.viewingVideo && this.isPdfDocument(); },
    pdfPageUrl() { return this.isPdfDocument() ? this.activeDocument().pageUrl.replace(/\/1$/, '/' + this.pdfPage) + '?v=' + this.pdfZoom : ''; },
    initPdfViewer() { this.$nextTick(() => this.loadPdfInfo()); },
    async loadPdfInfo() {
        const request = ++this.pdfRequest;
        this.pdfError = ''; this.pdfPageCount = 0; this.pdfPageProcessNames = []; this.pdfPageProcessStatuses = []; this.pdfOcrPageLoading = null; this.pdfPage = 1; this.pdfZoom = 100;
        if (!this.isPdfDocument()) { this.pdfLoading = false; return; }
        this.pdfLoading = true;
        try {
            const response = await fetch(this.activeDocument().infoUrl, { headers: { 'Accept': 'application/json' } });
            if (!response.ok) {
                let detail = '';
                try {
                    const error = await response.json();
                    detail = error.message || error.error || '';
                } catch {}
                throw new Error(detail || `Info halaman PDF gagal dimuat (HTTP ${response.status}).`);
            }
            const data = await response.json();
            if (request === this.pdfRequest) {
                this.pdfPageCount = Number(data.page_count) || 1;
                const document = this.activeDocument();
                this.pdfPageProcessNames = Array.from({ length: this.pdfPageCount }, (_, index) => {
                    if (this.activeProcess()?.media_code === 'SOP') return data.page_processes?.[index] || null;
                    try { return localStorage.getItem('digi-process-name-v6:' + document.id + ':' + (document.size || 0) + ':' + (index + 1)) || null; }
                    catch { return null; }
                });
                this.pdfPageProcessStatuses = Array.from({ length: this.pdfPageCount }, (_, index) => data.page_process_statuses?.[index] || null);
            }
        } catch (error) {
            if (request === this.pdfRequest) this.pdfError = error.message || 'PDF tidak dapat dibuka.';
        } finally {
            if (request === this.pdfRequest) this.pdfLoading = false;
        }
        if (request === this.pdfRequest && this.pdfPageCount > 0) this.$nextTick(() => this.recognizePdfPageProcess());
    },
    selectProcess(id) { this.viewingVideo = false; this.activeProcessId = Number(id); this.activeDocumentIndex = 0; this.loadPdfInfo(); },
    toggleVideo() { this.viewingVideo = !this.viewingVideo; },
    moveDocument(direction) {
        const count = this.activeDocuments().length;
        if (count) { this.activeDocumentIndex = (this.activeDocumentIndex + direction + count) % count; this.loadPdfInfo(); }
    },
    movePdfPage(direction) { this.pdfPage = Math.min(this.pdfPageCount, Math.max(1, this.pdfPage + direction)); this.$nextTick(() => this.recognizePdfPageProcess()); },
    changePdfZoom(direction) { this.pdfZoom = Math.min(250, Math.max(50, this.pdfZoom + direction)); },
    openPdfFullscreen() { this.pdfFullscreen = true; this.showPdfControls(); },
    showPdfControls() {
        this.pdfControlsVisible = true;
        clearTimeout(this.pdfControlsTimer);
        this.pdfControlsTimer = setTimeout(() => { this.pdfControlsVisible = false; }, 1800);
    },
    closePdfFullscreen() { this.pdfFullscreen = false; this.pdfControlsVisible = true; clearTimeout(this.pdfControlsTimer); },
    acceptFor(code) { return ['VIDEO','SWCS'].includes(code) ? 'video/*' : ['CCQP','BPFC'].includes(code) ? 'image/*' : '.pdf,application/pdf'; }
}" x-init="initPdfViewer()" @keydown.escape.window="closePdfFullscreen()">
    <a class="digi-back" href="{{ route('areas.index') }}"><i class="bi bi-arrow-left"></i> Kembali ke model</a>
    <header class="digi-detail-heading">
        <div class="digi-detail-cover">@if($shoe->cover_path)<img src="{{ asset('storage/'.$shoe->cover_path) }}" alt="Cover {{ $shoe->model_name }}">@else<i class="bi bi-image"></i>@endif</div>
        <div><span class="digi-kicker">{{ $shoe->brand }} / MODEL SEPATU</span><h1>{{ $shoe->model_name }}</h1><p>Pilih proses untuk melihat dokumen dan media kerjanya.</p></div>

    </header>

    <section class="digi-detail-section digi-process-picker">
        <div class="digi-section-heading"><div><span class="digi-kicker">PROSES MODEL</span><h2>Pilih Proses</h2></div><span>{{ $shoe->modelProcesses->count() }} proses</span></div>
        @forelse($shoe->media->sortBy('sort_order') as $mediaItem)
            @php($mediaAssignments = $shoe->modelProcesses->filter(fn ($assignment) => (int) $assignment->process->media_id === (int) $mediaItem->id))
            @if($mediaAssignments->isNotEmpty())
                <div class="digi-process-choice-group">
                    <h3>{{ $mediaItem->name }}</h3>
                    <div class="digi-process-choices">
                        @foreach($mediaAssignments as $assignment)
                            <button type="button" class="digi-process-choice" :class="Number(activeProcessId) === {{ $assignment->id }} ? 'is-active' : ''" @click="selectProcess({{ $assignment->id }})">
                                <i class="bi bi-gear"></i> {{ $assignment->process->name }} <small>{{ $assignment->documents->count() }} media</small>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        @empty
            <p class="digi-empty-line">Belum ada proses untuk model ini.</p>
        @endforelse
        @if($shoe->media->isNotEmpty() && $shoe->modelProcesses->isEmpty())
            <p class="digi-empty-line">Belum ada proses yang ditetapkan untuk model ini.</p>
        @endif
    </section>

    <section class="digi-detail-section digi-viewer-section" x-show="activeProcess()" x-cloak>
        <div class="digi-section-heading">
            <div><span class="digi-kicker">DOKUMEN &amp; MEDIA</span><h2>Media Kerja <small x-text="activeProcess()?.media_name"></small></h2></div>
            <div class="digi-viewer-media-actions">
                <span><b x-text="activeProcess()?.process_name"></b></span>
                <button type="button" class="btn btn-sm" :class="viewingVideo ? 'btn-primary' : 'btn-outline-primary'" x-show="isPdfDocument()" @click="toggleVideo()"><i class="bi" :class="viewingVideo ? 'bi-file-earmark-richtext' : 'bi-play-btn'"></i> <span x-text="viewingVideo ? 'Kembali ke dokumen' : 'Video'"></span></button>
            </div>
        </div>
        <div class="digi-viewer-meta">
            <div><i class="bi" :class="viewingVideo ? 'bi-camera-video' : 'bi-file-earmark-richtext'"></i><span x-text="formattedProcessName()"></span></div>
            <div class="digi-viewer-controls" x-show="activeDocuments().length > 1">
                <button type="button" class="btn btn-sm btn-outline-primary" aria-label="Media sebelumnya" @click="moveDocument(-1)"><i class="bi bi-chevron-left"></i></button>
                <span><b x-text="activeDocumentIndex + 1"></b> / <span x-text="activeDocuments().length"></span></span>
                <button type="button" class="btn btn-sm btn-outline-primary" aria-label="Media berikutnya" @click="moveDocument(1)"><i class="bi bi-chevron-right"></i></button>
            </div>
        </div>
        <div class="digi-document-viewer" x-show="activeDocument()" x-cloak>
            <template x-if="!viewingVideo && activeDocument()?.mime.startsWith('image/')">
                <img class="digi-viewer-image" :src="activeDocument().url" :alt="activeDocument().name">
            </template>
            <template x-if="(viewingVideo && currentPageVideo()) || (!viewingVideo && activeDocument()?.mime.startsWith('video/'))">
                <video class="digi-viewer-video" :src="viewingVideo ? currentPageVideo()?.url : activeDocument()?.url" controls playsinline></video>
            </template>
            <template x-if="!viewingVideo && isPdf()">
                <div class="digi-pdf-viewer">
                    <div class="digi-pdf-toolbar">
                        <div class="digi-pdf-pages">
                            <button type="button" class="digi-pdf-arrow" aria-label="Halaman sebelumnya" :disabled="pdfPage <= 1 || pdfLoading" @click="movePdfPage(-1)"><i class="bi bi-chevron-left"></i></button>
                            <span><b x-text="pdfPage"></b><small> / <span x-text="pdfPageCount || '…'"></span></small></span>
                            <button type="button" class="digi-pdf-arrow" aria-label="Halaman berikutnya" :disabled="!pdfPageCount || pdfPage >= pdfPageCount || pdfLoading" @click="movePdfPage(1)"><i class="bi bi-chevron-right"></i></button>
                        </div>
                        <div class="digi-pdf-zoom">
                            <button type="button" class="digi-pdf-tool" aria-label="Perkecil" @click="changePdfZoom(-25)"><i class="bi bi-zoom-out"></i></button>
                            <button type="button" class="digi-pdf-percent" x-text="pdfZoom + '%'" @click="pdfZoom = 100"></button>
                            <button type="button" class="digi-pdf-tool" aria-label="Perbesar" @click="changePdfZoom(25)"><i class="bi bi-zoom-in"></i></button>
                            <button type="button" class="digi-pdf-tool digi-pdf-fullscreen-button" aria-label="Buka PDF layar penuh" @click="openPdfFullscreen()"><i class="bi bi-arrows-fullscreen"></i></button>
                        </div>
                    </div>
                    <div class="digi-pdf-canvas" x-show="!pdfLoading && !pdfError">
                        <img class="digi-pdf-page-image" :src="pdfPageUrl()" :alt="'Halaman ' + pdfPage + ' dari ' + activeDocument()?.name" :style="'transform:scale(' + (pdfZoom / 100) + ')'" @click="openPdfFullscreen()" title="Ketuk untuk melihat layar penuh">
                    </div>
                    <div class="digi-pdf-state" x-show="pdfLoading"><span class="spinner-border spinner-border-sm" role="status"></span> Menyiapkan halaman PDF…</div>
                    <div class="digi-pdf-state text-danger" x-show="pdfError" x-text="pdfError"></div>
                </div>
            </template>
            <template x-if="!viewingVideo && activeDocument() && !isPdf() && !activeDocument().mime.startsWith('image/') && !activeDocument().mime.startsWith('video/')">
                <a class="digi-viewer-empty" :href="activeDocument().url" target="_blank" rel="noopener"><i class="bi bi-file-earmark"></i><strong>Buka dokumen</strong></a>
            </template>
        </div>
        <div class="digi-viewer-empty" x-show="viewingVideo && !currentPageVideo()" x-cloak><i class="bi bi-camera-video"></i><strong>Belum ada video untuk halaman ini</strong><span>Unggah video untuk halaman PDF ini melalui menu Kelola Proses.</span></div>
        <div class="digi-pdf-mobile-navigation" x-show="viewingVideo && pdfPageCount > 0" x-cloak>
            <button type="button" class="btn btn-outline-primary" :disabled="pdfPage <= 1" @click="movePdfPage(-1)"><i class="bi bi-chevron-left"></i> Halaman sebelumnya</button>
            <span class="digi-pdf-page-counter"><span class="digi-pdf-page-number"><b x-text="pdfPage"></b>/<span x-text="pdfPageCount"></span></span><small x-show="pageProcessName()" x-text="pageProcessName()"></small></span>
            <button type="button" class="btn btn-outline-primary" :disabled="pdfPage >= pdfPageCount" @click="movePdfPage(1)">Halaman berikutnya <i class="bi bi-chevron-right"></i></button>
        </div>
        <div class="digi-pdf-mobile-navigation" x-show="isPdf() && pdfPageCount > 0" x-cloak>
            <button type="button" class="btn btn-outline-primary" :disabled="pdfPage <= 1 || pdfLoading" @click="movePdfPage(-1)"><i class="bi bi-chevron-left"></i> Sebelumnya</button>
            <span class="digi-pdf-page-counter"><span class="digi-pdf-page-number"><b x-text="pdfPage"></b>/<span x-text="pdfPageCount"></span></span></span>
            <button type="button" class="btn btn-outline-primary" :disabled="pdfPage >= pdfPageCount || pdfLoading" @click="movePdfPage(1)">Berikutnya <i class="bi bi-chevron-right"></i></button>
        </div>
        <div class="digi-viewer-caption" x-show="viewerDocument()" x-cloak>
            <strong x-text="viewerProcess()?.process_name"></strong><span x-text="viewerDocument()?.name"></span>
            <a class="btn btn-sm btn-outline-primary" :href="viewerDocument()?.url" target="_blank" rel="noopener">Buka file</a>
        </div>
        <div class="digi-viewer-empty" x-show="!activeDocuments().length" x-cloak><i class="bi bi-file-earmark-plus"></i><strong>Belum ada media untuk proses ini</strong><span>PDF diinput melalui Manajemen LEAN MEDIA.</span><a class="btn btn-primary digi-empty-manage-link" :href="managementUrl"><i class="bi bi-upload"></i> Kelola &amp; Unggah PDF</a></div>
    </section>

    <div class="digi-pdf-fullscreen" x-show="pdfFullscreen && isPdf()" x-cloak x-transition.opacity @click="showPdfControls()">
        <div class="digi-pdf-fullscreen-header" :class="{'digi-pdf-controls-hidden': !pdfControlsVisible}">
            <button type="button" class="digi-pdf-tool digi-pdf-close" aria-label="Tutup layar penuh" @click="closePdfFullscreen()"><i class="bi bi-x-lg"></i></button>
            <div class="digi-pdf-fullscreen-title"><strong x-text="formattedProcessName() + ' · Halaman ' + pdfPage"></strong><span x-text="activeDocument()?.name"></span></div>
            <div class="digi-pdf-zoom">
                <button type="button" class="digi-pdf-tool" aria-label="Perkecil" @click="changePdfZoom(-25)"><i class="bi bi-zoom-out"></i></button>
                <button type="button" class="digi-pdf-percent" x-text="pdfZoom + '%'" @click="pdfZoom = 100"></button>
                <button type="button" class="digi-pdf-tool" aria-label="Perbesar" @click="changePdfZoom(25)"><i class="bi bi-zoom-in"></i></button>
            </div>
        </div>
        <div class="digi-pdf-fullscreen-stage" @click.self="showPdfControls()">
            <img class="digi-pdf-fullscreen-image" :src="pdfPageUrl()" :alt="'Halaman ' + pdfPage" :style="'transform:scale(' + (pdfZoom / 100) + ')'">
        </div>
        <div class="digi-pdf-fullscreen-footer" :class="{'digi-pdf-controls-hidden': !pdfControlsVisible}">
            <button type="button" class="digi-pdf-fullscreen-nav" :disabled="pdfPage <= 1 || pdfLoading" @click="movePdfPage(-1)"><i class="bi bi-chevron-left"></i><span>Sebelumnya</span></button>
            <span class="digi-pdf-fullscreen-counter"><b x-text="pdfPage"></b> / <span x-text="pdfPageCount"></span></span>
            <button type="button" class="digi-pdf-fullscreen-nav" :disabled="pdfPage >= pdfPageCount || pdfLoading" @click="movePdfPage(1)"><span>Berikutnya</span><i class="bi bi-chevron-right"></i></button>
        </div>
    </div>
</div>
@endsection
@push('styles')
<style>
.digi-detail{max-width:1400px;padding:22px 24px 50px;color:#142847}.digi-back{display:inline-flex;gap:7px;align-items:center;margin:4px 0 16px;color:#1b5fc9;text-decoration:none}.digi-detail-heading{display:flex;align-items:center;gap:18px;padding:18px;border:1px solid #dfe7f1;border-radius:16px;background:#fff}.digi-detail-cover{width:100px;height:84px;display:grid;place-items:center;flex:none;background:#fff;border-radius:12px;color:#8091a8;font-size:1.5rem}.digi-detail-cover img{width:100%;height:100%;object-fit:contain}.digi-detail-heading h1{font-size:1.5rem;font-weight:800;margin:2px 0}.digi-detail-heading p{margin:0;color:#77869d;font-size:.84rem}.digi-detail-section{margin-top:16px;padding:18px;border:1px solid #dfe7f1;border-radius:16px;background:#fff}.digi-section-heading{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}.digi-section-heading h2{font-size:1.1rem;font-weight:800;margin:1px 0}.digi-section-heading h2 small{font-size:.8rem;font-weight:500;color:#72829a;margin-left:5px}.digi-section-heading>span{font-size:.72rem;color:#71829a;background:#eff4fb;padding:6px 10px;border-radius:20px}.digi-process-choice-group{padding:8px 0 12px;border-top:1px solid #e9eef5}.digi-process-choice-group:first-of-type{border-top:0}.digi-process-choice-group h3{font-size:.78rem;font-weight:800;color:#647993;margin:0 0 8px}.digi-process-choices{display:flex;gap:8px;flex-wrap:wrap}.digi-process-choice{display:inline-flex;align-items:center;gap:7px;padding:9px 12px;border:1px solid #d9e3f0;border-radius:10px;background:#fff;color:#28466f;font-size:.77rem;font-weight:700}.digi-process-choice.is-active{border-color:#1765ef;background:#1765ef;color:#fff}.digi-process-choice small{font-size:.65rem;font-weight:500;opacity:.8}.digi-viewer-section{min-height:440px}.digi-viewer-meta{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:0 0 10px;border-bottom:1px solid #e9eef5;color:#536b89;font-size:.76rem}.digi-viewer-meta>div:first-child{display:flex;align-items:center;gap:8px}.digi-viewer-meta i{color:#1765ef}.digi-viewer-controls{display:flex;align-items:center;gap:10px}.digi-pdf-controls{display:flex;align-items:center;justify-content:flex-end;gap:8px;padding:8px 0 2px;color:#536b89;font-size:.74rem}.digi-pdf-zoom{display:flex;align-items:center;gap:8px;margin-left:10px;padding-left:12px;border-left:1px solid #dfe7f1}.digi-document-viewer{height:min(72vh,820px);min-height:420px;margin-top:12px;display:grid;place-items:center;overflow:hidden;border:1px solid #dfe7f1;border-radius:12px;background:#f1f5fa}.digi-viewer-image{width:100%;height:100%;object-fit:contain}.digi-viewer-video{max-width:100%;max-height:100%}.digi-viewer-pdf{width:100%;height:100%;border:0;background:#fff}.digi-viewer-caption{display:flex;align-items:center;gap:10px;margin-top:10px;color:#526985;font-size:.77rem}.digi-viewer-caption strong{color:#18365f}.digi-viewer-caption span{flex:1;overflow-wrap:anywhere}.digi-viewer-empty{min-height:300px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:#71829a;text-align:center}.digi-viewer-empty i{font-size:2rem;color:#1765ef}.digi-viewer-empty strong{color:#25476f}.digi-kicker{font-size:.65rem;letter-spacing:.12em;font-weight:800;color:#1765ef}
@media(max-width:700px){.digi-detail{padding:14px 10px 32px}.digi-detail-heading{align-items:flex-start;gap:10px;padding:12px}.digi-detail-cover{width:68px;height:66px}.digi-detail-heading h1{font-size:1.15rem}.digi-detail-heading .btn{font-size:.65rem;padding:.35rem .5rem}.digi-detail-section{padding:12px}.digi-viewer-section{min-height:0}.digi-document-viewer{height:62vh;min-height:300px}.digi-viewer-caption{flex-wrap:wrap}.digi-viewer-caption span{flex-basis:100%;order:3}.digi-attach-process{align-items:stretch;flex-direction:column}.digi-attach-process label{width:100%}.digi-document-row{flex-wrap:wrap}.digi-document-row>a{flex-basis:calc(100% - 45px)}.digi-upload-row{align-items:stretch;flex-direction:column}.digi-assignment-heading{align-items:flex-start;flex-direction:column}}
@media(max-width:700px){.digi-pdf-controls{justify-content:center;flex-wrap:wrap}.digi-pdf-zoom{margin-left:0;padding-left:8px}}
.digi-document-viewer:has(.digi-pdf-viewer){display:block;background:#263449}.digi-pdf-viewer{height:100%;display:flex;flex-direction:column;background:#263449}.digi-pdf-toolbar{display:flex;justify-content:center;align-items:center;gap:20px;min-height:48px;padding:6px 12px;background:#263449;color:#fff}.digi-pdf-pages,.digi-pdf-zoom{display:flex;align-items:center;gap:10px}.digi-pdf-pages>span{min-width:68px;text-align:center;font-size:.86rem}.digi-pdf-pages small{color:#cbd7e6}.digi-pdf-arrow,.digi-pdf-tool{width:34px;height:34px;display:grid;place-items:center;border:1px solid #58677c;border-radius:8px;background:#34445a;color:#fff}.digi-pdf-arrow:hover:not(:disabled),.digi-pdf-tool:hover{background:#1765ef;border-color:#1765ef}.digi-pdf-arrow:disabled{opacity:.4;cursor:not-allowed}.digi-pdf-zoom{padding-left:18px;border-left:1px solid #59677b}.digi-pdf-percent{min-width:50px;border:0;background:transparent;color:#fff;font-size:.8rem}.digi-pdf-canvas{flex:1;min-height:0;overflow:auto;display:flex;justify-content:center;align-items:flex-start;padding:14px;background:#dce4ee}.digi-pdf-page-image{height:auto;max-width:none;flex:none;background:#fff;box-shadow:0 3px 14px #10233c33}.digi-pdf-state{flex:1;display:flex;align-items:center;justify-content:center;gap:10px;color:#6b7e97;background:#f1f5fa}
@media(max-width:700px){.digi-document-viewer:has(.digi-pdf-viewer){height:68vh;min-height:320px}.digi-pdf-toolbar{justify-content:space-between;gap:8px;padding:5px 8px}.digi-pdf-canvas{padding:8px}.digi-pdf-zoom{padding-left:8px}}
.digi-pdf-page-image{cursor:zoom-in}.digi-pdf-mobile-navigation{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:10px}.digi-pdf-mobile-navigation>span{color:#536b89;font-size:.8rem}.digi-pdf-fullscreen{position:fixed;inset:0;z-index:3000;display:flex;flex-direction:column;background:#080f1d;color:#fff;padding:12px 18px max(12px,env(safe-area-inset-bottom))}.digi-pdf-fullscreen-header{display:flex;align-items:center;gap:12px;min-height:52px;border-bottom:1px solid #ffffff22;padding-bottom:10px}.digi-pdf-fullscreen-title{min-width:0;flex:1;display:flex;flex-direction:column;gap:2px}.digi-pdf-fullscreen-title strong,.digi-pdf-fullscreen-title span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.digi-pdf-fullscreen-title strong{font-size:.95rem}.digi-pdf-fullscreen-title span{font-size:.72rem;color:#aebcd0}.digi-pdf-fullscreen-stage{flex:1;min-height:0;overflow:auto;display:flex;align-items:center;justify-content:center;padding:12px 0}.digi-pdf-fullscreen-image{height:auto;max-width:none;flex:none;background:#fff}.digi-pdf-fullscreen-footer{display:flex;justify-content:space-between;align-items:center;gap:10px;padding-top:10px;border-top:1px solid #ffffff22}.digi-pdf-fullscreen-nav{min-height:48px;display:flex;align-items:center;gap:9px;padding:0 18px;border:1px solid #65758b;border-radius:12px;background:#152235;color:#fff;font-weight:700}.digi-pdf-fullscreen-nav:hover:not(:disabled){background:#1765ef;border-color:#1765ef}.digi-pdf-fullscreen-nav:disabled{opacity:.4}.digi-pdf-fullscreen-counter{font-size:.9rem;white-space:nowrap}.digi-pdf-fullscreen .digi-pdf-zoom{border-left:0;padding-left:0}.digi-pdf-close{border-radius:50%;width:40px;height:40px}
@media(max-width:700px){.digi-pdf-mobile-navigation{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.digi-pdf-mobile-navigation .digi-pdf-page-counter{grid-column:1/-1;grid-row:1;order:-1}.digi-pdf-mobile-navigation .btn{order:1;flex:none;width:100%;min-width:0;min-height:46px;padding:6px 8px;white-space:normal;overflow-wrap:anywhere;border-radius:12px;font-size:.72rem}.digi-pdf-fullscreen{padding:calc(8px + env(safe-area-inset-top)) 10px max(8px,env(safe-area-inset-bottom))}.digi-pdf-fullscreen-header{gap:8px}.digi-pdf-fullscreen-title strong{font-size:.8rem}.digi-pdf-fullscreen-title span{font-size:.65rem}.digi-pdf-fullscreen-header .digi-pdf-zoom{gap:5px}.digi-pdf-fullscreen-header .digi-pdf-tool{width:38px;height:40px}.digi-pdf-fullscreen-header .digi-pdf-percent{min-width:40px;font-size:.72rem}.digi-pdf-fullscreen-stage{padding:8px 0}.digi-pdf-fullscreen-footer{gap:6px}.digi-pdf-fullscreen-nav{min-height:48px;justify-content:center;flex:1;padding:0 8px;font-size:.8rem}.digi-pdf-fullscreen-counter{font-size:.8rem}}
.digi-pdf-canvas{align-items:center}.digi-pdf-page-image{width:auto!important;height:auto;max-width:100%;max-height:100%;object-fit:contain;transform-origin:center center}.digi-pdf-fullscreen-image{width:auto!important;height:auto;max-width:100%;max-height:100%;object-fit:contain;transform-origin:center center}
@media(max-width:700px){.digi-pdf-canvas{width:100%;box-sizing:border-box;align-items:center;justify-content:center;overflow:auto}.digi-pdf-page-image{width:100%!important;height:100%!important;max-width:100%!important;max-height:100%!important;object-fit:contain}.digi-pdf-fullscreen-stage{width:100%;box-sizing:border-box;align-items:center;justify-content:center;overflow:auto}.digi-pdf-fullscreen-image{width:100%!important;height:100%!important;max-width:100%!important;max-height:100%!important;object-fit:contain}}
@media(max-width:700px){body:has(.digi-detail) .app-content>.container-fluid{padding-left:0!important;padding-right:0!important}.digi-detail{width:100%;max-width:none;margin:0;padding:10px 4px 28px}.digi-detail-section{padding:10px}.digi-detail-heading{padding:10px}.digi-viewer-meta{gap:6px;font-size:.7rem}.digi-pdf-toolbar{padding-left:6px;padding-right:6px}.digi-pdf-pages>span{min-width:52px}}
.digi-viewer-media-actions{display:flex;flex-direction:column;align-items:flex-end;gap:7px}.digi-viewer-media-actions>span{font-size:.72rem;color:#71829a;background:#eff4fb;padding:6px 10px;border-radius:20px}.digi-viewer-media-actions .btn{white-space:nowrap}
@media(max-width:700px){.digi-viewer-media-actions{gap:5px}.digi-viewer-media-actions .btn{font-size:.7rem;padding:.3rem .55rem}}
.digi-pdf-mobile-navigation span{display:flex;flex-direction:column;align-items:center}.digi-pdf-mobile-navigation span small{max-width:35vw;margin-top:3px;color:#617795;font-size:.65rem;text-align:center}
.digi-viewer-empty .digi-empty-manage-link{margin-top:8px;text-decoration:none}.digi-viewer-empty .digi-empty-manage-link i{color:inherit;font-size:.9rem}.digi-pdf-mobile-navigation .digi-pdf-page-counter{display:inline-flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;white-space:nowrap}.digi-pdf-mobile-navigation .digi-pdf-page-number{display:inline-flex;flex-direction:row;align-items:center;gap:2px;white-space:nowrap}.digi-pdf-mobile-navigation .digi-pdf-page-number>span{display:inline;color:inherit}.digi-pdf-mobile-navigation .digi-pdf-page-counter small{display:block;max-width:35vw;margin:0;color:#617795;font-size:.65rem;text-align:center;white-space:normal}
</style>
@endpush
