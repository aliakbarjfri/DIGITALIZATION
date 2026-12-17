@extends('layouts.lean-media')
@section('title', 'Kelola '.$shoe->model_name.' · Manajemen LEAN MEDIA')
@section('content')
<div class="digi-model-management container-fluid" x-data="{
    deleteDialogOpen: false, deleteTitle: 'Konfirmasi tindakan', deleteMessage: '', deleteConfirmLabel: 'Ya, hapus', pendingDeleteForm: null, showNewMediaForm: false, showNewProcessForm: false,
    selectedMediaId: '', selectedProcessId: '', mediaProcessOptions: @js($availableMedia->map(fn ($mediaItem) => ['id' => $mediaItem->id, 'name' => $mediaItem->name, 'processes' => $mediaItem->processes->map(fn ($processItem) => ['id' => $processItem->id, 'name' => $processItem->name])->values()])->values()),
    selectedMediaProcesses() { return this.mediaProcessOptions.find(item => String(item.id) === String(this.selectedMediaId))?.processes || []; },
    selectedMediaName() { return this.mediaProcessOptions.find(item => String(item.id) === String(this.selectedMediaId))?.name || ''; },
    askDelete(event, title, message, label = 'Ya, hapus') { this.pendingDeleteForm = event.currentTarget; this.deleteTitle = title; this.deleteMessage = message; this.deleteConfirmLabel = label; this.deleteDialogOpen = true; },
    cancelDelete() { this.deleteDialogOpen = false; this.pendingDeleteForm = null; },
    submitDelete() { const form = this.pendingDeleteForm; this.cancelDelete(); if (form) HTMLFormElement.prototype.submit.call(form); }
}" @keydown.escape.window="cancelDelete()">
    <nav class="digi-crumb"><a href="{{ route('management.index') }}">Manajemen LEAN MEDIA</a><span>/</span><strong>{{ $shoe->model_name }}</strong></nav>
    <a class="digi-back" href="{{ route('management.index') }}"><i class="bi bi-arrow-left"></i> Kembali ke Manajemen LEAN MEDIA</a>
    <header class="digi-manager-heading">
        <div class="digi-manager-cover">@if($shoe->cover_path)<img src="{{ asset('storage/'.$shoe->cover_path) }}" alt="Cover {{ $shoe->model_name }}">@else<i class="bi bi-image"></i>@endif</div>
        <div><span class="digi-kicker">PENGELOLAAN MODEL</span><h1>{{ $shoe->brand }} · {{ $shoe->model_name }}</h1><p>Atur proses, dokumen, dan langkah untuk model ini.</p></div>
        <a class="btn btn-outline-primary ms-auto" href="{{ route('media.show', $shoe->id) }}"><i class="bi bi-eye"></i> Lihat LEAN MEDIA</a>
    </header>

    <section class="digi-manager-section">
        <div class="digi-section-heading"><div><span class="digi-kicker">PROSES MODEL</span><h2>Kelola Proses &amp; Media</h2></div><span>{{ $shoe->modelProcesses->count() }} proses</span></div>
        <div class="digi-process-picker-row">
            <div class="digi-picker-field"><label class="form-label">Media kerja<select class="form-select form-select-sm" x-model="selectedMediaId" @change="selectedProcessId = ''; showNewProcessForm = false" required><option value="">Pilih media kerja</option><template x-for="mediaItem in mediaProcessOptions" :key="mediaItem.id"><option :value="mediaItem.id" x-text="mediaItem.name"></option></template></select></label>
                <button type="button" class="btn btn-sm btn-outline-primary digi-picker-add" @click="showNewMediaForm = !showNewMediaForm"><i class="bi bi-plus-lg"></i> Tambah Media</button>
                <form method="post" :action="selectedMediaId ? '{{ url('/management/media-types') }}/' + selectedMediaId : '#'" @submit.prevent="askDelete($event, 'Hapus media dari pilihan?', 'Media ini disembunyikan dari pilihan. Data dan relasi yang sudah ada tetap tersimpan.', 'Hapus dari pilihan')" x-show="selectedMediaId" x-cloak>@csrf @method('PUT')<input type="hidden" name="is_active" value="0"><button class="btn btn-sm btn-outline-danger digi-picker-delete" title="Hapus media dari pilihan"><i class="bi bi-trash3"></i></button></form>
            </div>
            <div class="digi-picker-field"><form class="digi-attach-process" id="digi-attach-process-form" method="post" action="{{ route('management.models.processes.store', $shoe->id) }}">@csrf<label class="form-label">Proses untuk media ini<select class="form-select form-select-sm" name="process_id" x-model="selectedProcessId" :disabled="!selectedMediaId || selectedMediaProcesses().length === 0" required><option value="">Pilih proses</option><template x-for="processItem in selectedMediaProcesses()" :key="processItem.id"><option :value="processItem.id" x-text="processItem.name"></option></template></select></label></form>
                <button type="button" class="btn btn-sm btn-outline-primary digi-picker-add" :disabled="!selectedMediaId" @click="showNewProcessForm = !showNewProcessForm"><i class="bi bi-plus-lg"></i> Tambah Proses</button>
                <form method="post" :action="selectedProcessId ? '{{ url('/management/processes') }}/' + selectedProcessId : '#'" @submit.prevent="askDelete($event, 'Hapus proses dari pilihan?', 'Proses ini disembunyikan dari pilihan. Data dan relasi yang sudah ada tetap tersimpan.', 'Hapus dari pilihan')" x-show="selectedProcessId" x-cloak>@csrf @method('PUT')<input type="hidden" name="is_active" value="0"><button class="btn btn-sm btn-outline-danger digi-picker-delete" title="Hapus proses dari pilihan"><i class="bi bi-trash3"></i></button></form>
            </div>
        </div>
        <div class="digi-picker-submit-row"><button type="submit" form="digi-attach-process-form" class="btn btn-sm btn-primary" :disabled="!selectedMediaId || !selectedProcessId"><i class="bi bi-plus-lg"></i> Tambahkan Proses ke Model</button></div>
        <p class="digi-attach-help">Pilih media dan proses yang sudah ada, atau buat pilihan baru. Hapus dari pilihan hanya menyembunyikan item; data yang sudah dipakai tetap aman.</p>
        <form class="digi-new-media-form" method="post" action="{{ route('management.models.media-processes.store', $shoe->id) }}" x-show="showNewMediaForm" x-cloak>@csrf
            <label class="form-label">Nama media kerja baru<input class="form-control form-control-sm" name="media_name" maxlength="100" placeholder="Contoh: Audit Line" required></label>
            <label class="form-label">Nama proses pertama<input class="form-control form-control-sm" name="process_name" maxlength="150" placeholder="Contoh: Pemeriksaan Awal" required></label>
            <button class="btn btn-sm btn-primary"><i class="bi bi-check-lg"></i> Buat Media &amp; Proses</button>
            <small>Media dan proses akan ditambahkan ke model ini. Setelah tersimpan, unggah PDF di bagian Dokumen &amp; Media.</small>
        </form>
        <form class="digi-new-process-form" method="post" action="{{ route('management.processes.store') }}" x-show="showNewProcessForm && selectedMediaId" x-cloak>@csrf
            <input type="hidden" name="media_id" :value="selectedMediaId">
            <label class="form-label">Nama proses untuk <strong x-text="selectedMediaName()"></strong><input class="form-control form-control-sm" name="name" maxlength="150" placeholder="Contoh: Pemeriksaan Awal" required></label>
            <button class="btn btn-sm btn-primary"><i class="bi bi-check-lg"></i> Simpan Proses</button>
        </form>

        @forelse($shoe->modelProcesses->sortBy(fn ($assignment) => $assignment->process->media->sort_order ?? 999)->groupBy(fn ($assignment) => $assignment->process->media->name ?? 'Media') as $mediaName => $assignments)
            <section class="digi-manager-media-group">
                <h3>{{ $mediaName }}</h3>
                @foreach($assignments as $assignment)
                    @php($mediaCode = strtoupper((string) ($assignment->process->media->code ?? '')))
                    @php($uploadAccept = in_array($mediaCode, ['VIDEO', 'SWCS'], true) ? 'video/*' : (in_array($mediaCode, ['CCQP', 'BPFC'], true) ? 'image/*' : '.pdf,application/pdf'))
                    <article class="digi-manager-process" id="model-process-{{ $assignment->id }}">
                        <header class="digi-manager-process-heading">
                            <div><h4>{{ $assignment->process->name }}</h4><span>{{ $assignment->documents->count() }} media</span></div>
                            <form method="post" action="{{ route('management.model-processes.destroy', $assignment->id) }}" @submit.prevent="askDelete($event, 'Lepas proses dari model?', @js('Proses '.$assignment->process->name.' akan dilepas dari model. File fisiknya tetap tersimpan.'), 'Ya, lepaskan')">@csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-link-45deg"></i> Lepas dari Model</button>
                            </form>
                        </header>

                        <div class="digi-manager-subsection">
                            <h5>Dokumen &amp; Media</h5>
                            @forelse($assignment->documents as $document)
                                <div class="digi-document-row">
                                    <i class="bi {{ str_starts_with((string) $document->mime_type, 'video/') ? 'bi-camera-video-fill' : (str_starts_with((string) $document->mime_type, 'image/') ? 'bi-file-earmark-image-fill' : 'bi-file-earmark-pdf-fill') }}"></i>
                                    <a href="{{ asset('storage/'.$document->file_path) }}" target="_blank" rel="noopener">{{ $document->original_name }}</a>
                                    <small>{{ $document->file_size ? number_format($document->file_size / 1048576, 1).' MB' : '' }}</small>
                                    <form method="post" action="{{ route('management.documents.update', $document->id) }}" enctype="multipart/form-data">@csrf @method('PUT')
                                        <label class="btn btn-sm btn-outline-primary mb-0">Ganti<input hidden type="file" name="document" accept="{{ $uploadAccept }}" required onchange="startDocumentReplacement(this)"></label>
                                    </form>
                                    <div class="digi-document-replace-progress" role="status" aria-live="polite" hidden>
                                        <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                                        <span><strong class="digi-document-replace-status">Mengunggah dokumen…</strong><small> Pratinjau dan jumlah halaman akan diperbarui setelah selesai.</small></span>
                                    </div>
                                    <form method="post" action="{{ route('management.documents.destroy', $document->id) }}" @submit.prevent="askDelete($event, 'Hapus dokumen?', @js('Hapus '.$document->original_name.' dari daftar? Berkas fisiknya tetap tersimpan.'))">@csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </div>
                            @empty <p class="digi-empty-line">Belum ada media untuk proses ini.</p>
                            @endforelse
                            <form class="digi-upload-row" method="post" action="{{ route('management.documents.store', $assignment->id) }}" enctype="multipart/form-data">@csrf
                                <label class="form-label">Tambah {{ in_array($mediaCode, ['VIDEO', 'SWCS'], true) ? 'Video' : (in_array($mediaCode, ['CCQP', 'BPFC'], true) ? 'Gambar' : 'PDF') }}<input class="form-control form-control-sm" type="file" name="document" accept="{{ $uploadAccept }}" required></label>
                                <button class="btn btn-sm btn-primary">Unggah</button>
                            </form>
                            @foreach($assignment->documents as $document)
                            @if(strtolower((string) $document->mime_type) === 'application/pdf' || strtolower(pathinfo($document->file_path, PATHINFO_EXTENSION)) === 'pdf')
                                @php($existingPageVideos = $pageVideoSchemaReady ? $document->pageVideos->map(fn ($video) => ['id' => $video->id, 'page' => $video->page_number, 'name' => $video->original_name, 'process_name' => $video->process_name, 'url' => asset('storage/'.$video->video_path), 'size' => $video->file_size])->values() : collect())
                                @php($existingPageProcessNames = $pageProcessNameSchemaReady ? $document->pageProcessNames->map(fn ($entry) => ['page' => $entry->page_number, 'name' => $entry->process_name, 'status' => $entry->detection_status])->values() : collect())
                                <section class="digi-page-video-editor" id="page-video-{{ $document->id }}" x-data="{
                                    infoUrl: @js(route('media.documents.info', $document->id).'?include_process_names=1&v='.md5($document->file_path)),
                                    pageUrlBase: @js(route('media.documents.page', ['document' => $document->id, 'page' => 1])),
                                    documentVersion: @js(md5($document->file_path)),
                                    saveUrl: @js(route('management.documents.page-videos.store', $document->id)),
                                    deleteUrlBase: @js(route('management.page-videos.destroy', 999999)),
                                    pageNameSaveUrl: @js(route('management.documents.page-process-names.update', ['document' => $document->id, 'page' => 999999])),
                                    documentId: {{ $document->id }}, mediaCode: @js($mediaCode), pageVideos: @js($existingPageVideos), pageProcessNameSchemaReady: @js($pageProcessNameSchemaReady),
                                    page: 1, pageCount: 0, processPages: @js($existingPageProcessNames), pdfTextProcessNames: [], pageProcessTextDeferred: false, processName: '', loading: true, error: '', nameReadRequest: 0, savingProcessName: false, processNameSaveError: '', detectingCurrentPage: false, scanRunning: false, scanProgress: 0, scanMessage: '', uploadingVideo: false, videoUploadPercent: 0, videoUploadStatus: '', videoUploadError: '',
                                    pageUrl() { return this.pageUrlBase.replace(/\/1$/, '/' + this.page) + '?v=' + this.documentVersion; },
                                    pageUrlFor(value) { return this.pageUrlBase.replace(/\/1$/, '/' + value) + '?v=' + this.documentVersion; },
                                    videoForPage() { return this.pageVideos.find(video => Number(video.page) === Number(this.page)) || null; },
                                    processPage() { return this.processPages.find(entry => Number(entry.page) === Number(this.page)) || { page: this.page, name: '', status: null }; },
                                    processLabel(entry) { return entry.name || (entry.status === 'not_detected' ? 'PROSES tidak terdeteksi' : 'Belum dibaca'); },
                                    processStatus(entry) { return entry.status === 'manual' ? 'Diisi manual' : entry.status === 'detected' ? 'Terdeteksi' : entry.status === 'not_detected' ? 'Perlu dilengkapi' : 'Menunggu'; },
                                    async init() {
                                        const params = new URLSearchParams(window.location.search);
                                        if (Number(params.get('page_video_document')) === this.documentId) this.page = Math.max(1, Number(params.get('page_video_page')) || 1);
                                        await this.loadPdfInfo();
                                    },
                                    async loadPdfInfo() {
                                        this.loading = true; this.error = '';
                                        try {
                                            const response = await fetch(this.infoUrl, { headers: { 'Accept': 'application/json' } });
                                            if (!response.ok) {
                                                let detail = '';
                                                try {
                                                    const error = await response.json();
                                                    detail = error.message || error.error || '';
                                                } catch {}
                                                throw new Error(detail || `Info PDF gagal dimuat (HTTP ${response.status}).`);
                                            }
                                            const data = await response.json();
                                            this.pageCount = Number(data.page_count) || 1;
                                            this.pageProcessTextDeferred = data.page_process_text_deferred === true;
                                            this.page = Math.max(1, Math.min(this.page, this.pageCount));
                                            this.pdfTextProcessNames = Array.from({ length: this.pageCount }, (_, index) => String(data.page_processes?.[index] || '').trim());
                                            const saved = new Map((this.processPages || []).map(entry => [Number(entry.page), entry]));
                                            this.processPages = Array.from({ length: this.pageCount }, (_, index) => {
                                                const stored = saved.get(index + 1);
                                                const extracted = this.pdfTextProcessNames[index] || '';
                                                if (stored?.status === 'manual') return stored;
                                                if (this.pageProcessTextDeferred) return { page: index + 1, name: '', status: null };
                                                if (extracted) return { page: index + 1, name: extracted, status: 'detected' };
                                                return stored || { page: index + 1, name: '', status: data.page_process_statuses?.[index] || null };
                                            });
                                            this.loading = false;
                                            this.updatePageName();
                                        } catch (error) { this.error = error.message || 'PDF gagal dimuat.'; this.loading = false; }
                                    },
                                    updatePageName() {
                                        this.processNameSaveError = '';
                                        this.processName = this.processPage().name || '';
                                        if (this.processName) return;
                                        this.recognizeCurrentPage();
                                    },
                                    async recognizeCurrentPage() {
                                        const request = ++this.nameReadRequest, page = this.page;
                                        this.processName = 'Membaca baris PROSES…';
                                        try {
                                            const name = await this.detectPageProcessName(page);
                                            if (request === this.nameReadRequest && page === this.page) this.processName = name || 'PROSES tidak ada';
                                        } catch (error) {
                                            if (request === this.nameReadRequest && page === this.page) {
                                                this.processName = '';
                                                this.processNameSaveError = error.message || 'Baris PROSES tidak dapat dibaca.';
                                            }
                                        }
                                    },
                                    async detectPageProcessName(page) {
                                        const extractedTextName = this.pdfTextProcessNames[page - 1] || '';
                                        if (extractedTextName) return extractedTextName;
                                        try {
                                            const image = new Image(); image.src = this.pageUrlFor(page); await image.decode();
                                            const parseProcessLine = (text, valueOnly = false) => {
                                                const lines = text.split(/\r?\n/).map(value => value.replace(/\s+/g, ' ').trim()).filter(Boolean);
                                                if (valueOnly) {
                                                    return cleanProcessValue(lines[0] || '');
                                                }
                                                const processLabel = /\bPROSES\s*[:：]\s*(.*)$/i;
                                                const processIndex = lines.findIndex(value => processLabel.test(value));
                                                if (processIndex < 0) return '';
                                                const processLine = lines[processIndex];
                                                const processMatch = processLine.match(processLabel);
                                                let name = processMatch?.[1]?.trim() || '';
                                                if (!name) name = lines[processIndex + 1] || '';
                                                return cleanProcessValue(name);
                                            };
                                            const cleanProcessValue = value => {
                                                const cleaned = String(value || '').replace(/\s+(?:ASSEMBLING|PREPARATION|CUTTING|SEWING)\s*\(?\d.*$/i, '').replace(/[^A-Z0-9&'./() -]/gi, ' ').replace(/\s+/g, ' ').trim();
                                                if (!cleaned || /^(?:STANDARD OPERATION|PROSEDUR|MAIN QUALITY|PASTIKAN|PERHATIKAN|KOMPONEN|LANGKAH JAHITAN|JARAK TEPI|QUALITY CHECKING)/i.test(cleaned)) return '';
                                                return cleaned;
                                            };
                                        const crops = [
                                                    { x: .08, y: .045, width: .82, height: .24, scale: 3, mode: 'sparse' },
                                                    { x: .12, y: .08, width: .68, height: .18, scale: 4, mode: 'sparse' },
                                                    { x: .12, y: .1, width: .65, height: .09, scale: 5, mode: 'sparse' },
                                                ];
                                            for (const crop of crops) {
                                                const canvas = document.createElement('canvas');
                                                canvas.width = Math.round(image.naturalWidth * crop.width * crop.scale);
                                                canvas.height = Math.round(image.naturalHeight * crop.height * crop.scale);
                                                const context = canvas.getContext('2d', { willReadFrequently: true });
                                                context.drawImage(image, Math.round(image.naturalWidth * crop.x), Math.round(image.naturalHeight * crop.y), Math.round(image.naturalWidth * crop.width), Math.round(image.naturalHeight * crop.height), 0, 0, canvas.width, canvas.height);
                                                if (this.mediaCode === 'SOP') {
                                                    const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
                                                    for (let offset = 0; offset < pixels.data.length; offset += 4) {
                                                        const gray = Math.round(pixels.data[offset] * .299 + pixels.data[offset + 1] * .587 + pixels.data[offset + 2] * .114);
                                                        const highContrast = gray < 185 ? 0 : 255;
                                                        pixels.data[offset] = pixels.data[offset + 1] = pixels.data[offset + 2] = highContrast;
                                                    }
                                                    context.putImageData(pixels, 0, 0);
                                                }
                                                const name = parseProcessLine(await window.recognizePdfProcessCrop(canvas, crop.mode || 'line'), crop.valueOnly === true);
                                                if (name) return name;
                                            }
                                            return '';
                                        } catch (error) { throw new Error('OCR gagal membaca halaman ' + page + ': ' + (error.message || 'periksa koneksi atau aset OCR.')); }
                                    },
                                    async persistProcessName(page, name, source) {
                                        const response = await fetch(this.pageNameSaveUrl.replace(/\/999999$/, '/' + page), {
                                            method: 'PUT',
                                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
                                            body: JSON.stringify({ process_name: name || null, source }),
                                        });
                                        if (!response.ok) throw new Error('Nama proses halaman ' + page + ' gagal disimpan ke database.');
                                        return await response.json();
                                    },
                                    async detectCurrentPage() {
                                        if (!this.pageProcessNameSchemaReady || this.detectingCurrentPage || this.scanRunning || !this.pageCount) return;
                                        const page = this.page;
                                        const entry = this.processPages[page - 1];
                                        this.detectingCurrentPage = true;
                                        this.processNameSaveError = '';
                                        this.scanMessage = 'Membaca baris PROSES halaman ' + page + '…';
                                        try {
                                            const name = await this.detectPageProcessName(page);
                                            const saved = await this.persistProcessName(page, name, 'detected');
                                            entry.name = saved.process_name || '';
                                            entry.status = saved.detection_status;
                                            this.processName = entry.name;
                                            this.scanMessage = entry.name
                                                ? 'Halaman ' + page + ': ' + entry.name
                                                : 'Halaman ' + page + ': PROSES tidak terdeteksi. Periksa PDF dan isi manual bila perlu.';
                                        } catch (error) {
                                            this.processNameSaveError = error.message || 'Deteksi halaman tidak dapat disimpan.';
                                        } finally {
                                            this.detectingCurrentPage = false;
                                        }
                                    },
                                    async scanAllPages() {
                                        if (!this.pageProcessNameSchemaReady || this.scanRunning || !this.pageCount) return;
                                        this.scanRunning = true; this.scanProgress = 0; this.error = ''; this.processNameSaveError = '';
                                        const startingPage = this.page;
                                        for (let current = 1; current <= this.pageCount; current++) {
                                            this.page = current;
                                            this.scanMessage = 'Membaca halaman ' + current + ' dari ' + this.pageCount;
                                            const entry = this.processPages[current - 1];
                                            const previousName = String(entry.name || '').trim();
                                            const previousStatus = entry.status;
                                            let name = previousStatus === 'manual' && previousName ? previousName : await this.detectPageProcessName(current);
                                            if (!name && previousName && previousStatus === 'manual') name = previousName;
                                            entry.name = name; entry.status = name ? 'detected' : 'not_detected';
                                            this.processName = name;
                                            try {
                                                const source = previousStatus === 'manual' && previousName === name ? 'manual' : 'detected';
                                                const saved = await this.persistProcessName(current, name, source);
                                                entry.name = saved.process_name || ''; entry.status = saved.detection_status;
                                            } catch (error) {
                                                entry.status = null;
                                                this.processNameSaveError = error.message || 'Hasil deteksi tidak dapat disimpan.';
                                                break;
                                            }
                                            this.scanProgress = current;
                                        }
                                        this.page = this.processNameSaveError ? Math.max(1, this.scanProgress + 1) : startingPage;
                                        this.updatePageName();
                                        this.scanRunning = false;
                                        if (!this.processNameSaveError) this.scanMessage = 'Deteksi selesai. Periksa halaman yang perlu dilengkapi.';
                                    },
                                    async saveCurrentProcessName() {
                                        this.savingProcessName = true; this.processNameSaveError = '';
                                        try {
                                            const saved = await this.persistProcessName(this.page, this.processName.trim(), 'manual');
                                            const entry = this.processPages[this.page - 1];
                                            entry.name = saved.process_name || ''; entry.status = saved.detection_status;
                                        } catch (error) { this.processNameSaveError = error.message || 'Nama proses tidak dapat disimpan.'; }
                                        finally { this.savingProcessName = false; }
                                    },
                                    uploadPageVideo(event) {
                                        if (this.uploadingVideo) return;
                                        const form = event.currentTarget;
                                        const file = form.elements.video?.files?.[0];
                                        if (!file) { this.videoUploadError = 'Pilih file video terlebih dahulu.'; return; }

                                        const uploadPage = Number(this.page);
                                        const pageEntry = this.processPage();
                                        const enteredName = String(this.processName || '').trim();
                                        const pageName = enteredName && !['PROSES tidak ada', 'Belum dibaca'].includes(enteredName) && !enteredName.startsWith('Membaca')
                                            ? enteredName : String(pageEntry.name || '').trim();
                                        const source = pageName && (pageName !== String(pageEntry.name || '').trim() || pageEntry.status === 'manual') ? 'manual' : 'detected';
                                        const formData = new FormData(form);
                                        formData.set('page_number', String(uploadPage));
                                        formData.set('process_name', pageName);
                                        formData.set('process_name_source', source);

                                        this.uploadingVideo = true;
                                        this.videoUploadPercent = 0;
                                        this.videoUploadStatus = 'Menyiapkan video halaman ' + uploadPage + '…';
                                        this.videoUploadError = '';

                                        const xhr = new XMLHttpRequest();
                                        xhr.open('POST', this.saveUrl);
                                        xhr.setRequestHeader('Accept', 'application/json');
                                        xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name=csrf-token]')?.content || '');
                                        xhr.upload.addEventListener('progress', progress => {
                                            if (!progress.lengthComputable) return;
                                            this.videoUploadPercent = Math.min(100, Math.round((progress.loaded / progress.total) * 100));
                                            this.videoUploadStatus = this.videoUploadPercent >= 100
                                                ? 'Video terkirim, sedang disimpan…'
                                                : 'Mengunggah video halaman ' + uploadPage + '…';
                                        });
                                        xhr.addEventListener('load', () => {
                                            let payload = {};
                                            try { payload = JSON.parse(xhr.responseText || '{}'); } catch (_) {}
                                            if (xhr.status >= 200 && xhr.status < 300 && payload.video) {
                                                const video = payload.video;
                                                const existingIndex = this.pageVideos.findIndex(item => Number(item.page) === Number(video.page));
                                                if (existingIndex >= 0) this.pageVideos.splice(existingIndex, 1, video);
                                                else this.pageVideos.push(video);
                                                if (pageName) {
                                                    const savedName = this.processPages[uploadPage - 1];
                                                    if (savedName) { savedName.name = pageName; savedName.status = source; }
                                                }
                                                this.videoUploadPercent = 0;
                                                this.videoUploadStatus = '';
                                                form.reset();
                                            } else {
                                                const validationMessage = Object.values(payload.errors || {}).flat().join(' ');
                                                this.videoUploadError = validationMessage || payload.message || ('Upload gagal (HTTP ' + xhr.status + ').');
                                                this.videoUploadStatus = '';
                                            }
                                            this.uploadingVideo = false;
                                        });
                                        xhr.addEventListener('error', () => {
                                            this.videoUploadError = 'Koneksi terputus saat mengunggah. Periksa jaringan lalu coba lagi.';
                                            this.videoUploadStatus = '';
                                            this.uploadingVideo = false;
                                        });
                                        xhr.addEventListener('abort', () => {
                                            this.videoUploadError = 'Upload dibatalkan.';
                                            this.videoUploadStatus = '';
                                            this.uploadingVideo = false;
                                        });
                                        xhr.send(formData);
                                    },
                                    async goToPage(value) { const next = Math.max(1, Math.min(this.pageCount || 1, Number(value) || 1)); if (next === this.page) return; this.page = next; this.updatePageName(); },
                                    videoDeleteUrl() { return this.deleteUrlBase.replace(/\/999999$/, '/' + (this.videoForPage()?.id || '')); }
                                }">
                                            <div class="digi-page-video-heading"><div><h6><i class="bi bi-camera-video"></i> Video per Halaman PDF</h6><p>Deteksi dan simpan nama proses tiap halaman dari baris PROSES :, atau jalankan deteksi semua halaman.</p></div><span x-text="'Halaman ' + page + ' / ' + (pageCount || '…')"></span></div>
                                    <div class="digi-page-video-layout">
                                        <div class="digi-page-preview-panel">
                                            <div class="digi-page-preview-toolbar">
                                                <button type="button" class="btn btn-sm btn-outline-primary" :disabled="page <= 1 || loading" @click="goToPage(page - 1)"><i class="bi bi-chevron-left"></i> Sebelumnya</button>
                                                <label>Halaman <input class="form-control form-control-sm" type="number" min="1" :max="pageCount || 1" :value="page" @change="goToPage($event.target.value)"> / <span x-text="pageCount || '…'"></span></label>
                                                <button type="button" class="btn btn-sm btn-outline-primary" :disabled="!pageCount || page >= pageCount || loading" @click="goToPage(page + 1)">Berikutnya <i class="bi bi-chevron-right"></i></button>
                                            </div>
                                            <div class="digi-page-preview-canvas">
                                                <img :src="pageUrl()" :alt="'Pratinjau PDF halaman ' + page" x-show="!loading && !error">
                                                <div class="digi-page-preview-state" x-show="loading"><span class="spinner-border spinner-border-sm"></span> Memuat pratinjau PDF…</div>
                                                <div class="digi-page-preview-state text-danger" x-show="error" x-text="error"></div>
                                            </div>
                                        </div>
                                        <div class="digi-page-video-form-panel">
                                            <div class="digi-page-current"><i class="bi bi-file-earmark-pdf"></i><span>PDF yang sedang dikelola</span><strong x-text="'Halaman ' + page + ' / ' + (pageCount || '…')"></strong></div>
                                            <div class="digi-process-scan">
                                                <div class="digi-process-scan-heading"><span><i class="bi" :class="scanRunning ? 'bi-arrow-repeat' : 'bi-check-circle'"></i> <b x-text="scanRunning ? 'Mendeteksi nama proses' : (scanMessage || 'Deteksi nama proses per halaman')"></b></span><small x-show="scanRunning || scanProgress" x-text="scanProgress + ' / ' + pageCount + ' halaman'"></small></div>
                                                <div class="progress" x-show="scanRunning"><div class="progress-bar progress-bar-striped progress-bar-animated" :style="'width:' + Math.max(4, (scanProgress / Math.max(1, pageCount)) * 100) + '%'"></div></div>
                                                <div class="digi-process-scan-current" x-show="scanRunning"><span class="spinner-border spinner-border-sm"></span><span x-text="scanMessage"></span></div>
                                                <div class="digi-process-detection-actions" x-show="pageProcessNameSchemaReady && !scanRunning">
                                                    <button type="button" class="btn btn-sm btn-primary" :disabled="loading || !pageCount || detectingCurrentPage" @click="detectCurrentPage()"><span x-show="detectingCurrentPage" class="spinner-border spinner-border-sm"></span><i x-show="!detectingCurrentPage" class="bi bi-search"></i> <span x-text="detectingCurrentPage ? 'Mendeteksi halaman ' + page + '…' : 'Deteksi halaman ini'"></span></button>
                                                    <button type="button" class="btn btn-sm btn-outline-primary" :disabled="loading || !pageCount || detectingCurrentPage" @click="scanAllPages()"><i class="bi bi-arrow-repeat"></i> Deteksi ulang semua halaman</button>
                                                </div>
                                                <div class="alert alert-warning digi-page-video-schema-note" x-show="!pageProcessNameSchemaReady"><i class="bi bi-exclamation-triangle"></i> Tabel nama proses per halaman belum ada. Jalankan query <code>database/DIGITALIZATION_process_page_names.sql</code> sebelum deteksi disimpan.</div>
                                            </div>
                                            <div class="digi-process-page-list" x-show="processPages.length">
                                                <strong>Nama proses setiap halaman</strong>
                                                <div>
                                                    <template x-for="entry in processPages" :key="entry.page">
                                                        <button type="button" @click="goToPage(entry.page)" :class="{ active: Number(page) === Number(entry.page), missing: entry.status === 'not_detected' }">
                                                            <span x-text="'Halaman ' + entry.page"></span><b x-text="processLabel(entry)"></b><small x-text="processStatus(entry)"></small>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="alert alert-warning digi-process-page-warning" x-show="processPage().status === 'not_detected'"><i class="bi bi-exclamation-triangle"></i> PROSES tidak terdeteksi di halaman ini. Isi jika diketahui atau biarkan kosong; pratinjau PDF ada di samping.</div>
                                                <label class="digi-process-name-label">Nama proses halaman ini (opsional)
                                                    <input class="form-control" type="text" maxlength="255" x-model="processName" placeholder="Isi nama proses dari baris PROSES :">
                                                </label>
                                                <p class="digi-process-name-help"><i class="bi bi-info-circle"></i> Hasil disimpan ke database dan bisa dicari di katalog.</p>
                                                <button type="button" class="btn btn-sm btn-primary mb-2" :disabled="!pageProcessNameSchemaReady || savingProcessName || scanRunning" @click="saveCurrentProcessName()"><i class="bi bi-save"></i> <span x-text="savingProcessName ? 'Menyimpan…' : 'Simpan Nama Proses'"></span></button>
                                                <div class="small text-danger mb-2" x-show="processNameSaveError" x-text="processNameSaveError"></div>
                                            </div>
                                            <template x-if="videoForPage()">
                                                <div class="digi-page-video-existing"><i class="bi bi-camera-video-fill"></i><a :href="videoForPage()?.url" target="_blank" rel="noopener"><span x-text="videoForPage()?.name"></span></a><small x-text="(videoForPage()?.process_name ? videoForPage().process_name + ' · ' : '') + (videoForPage()?.size ? (videoForPage().size / 1048576).toFixed(1) + ' MB' : '')"></small></div>
                                            </template>
                                            @if($pageVideoSchemaReady)
                                                <form class="digi-page-video-upload" method="post" :action="saveUrl" enctype="multipart/form-data" @submit.prevent="uploadPageVideo($event)">@csrf
                                                    <input type="hidden" name="page_number" :value="page"><input type="hidden" name="process_name" :value="processName === 'PROSES tidak ada' || processName.startsWith('Membaca') ? '' : processName">
                                                    <label class="form-label">Video untuk halaman ini (opsional)<input class="form-control form-control-sm" type="file" name="video" accept="video/mp4,video/quicktime,video/webm,video/x-msvideo" :disabled="uploadingVideo" required></label>
                                                    <small>Format MP4, MOV, WEBM, AVI · Maksimal 500 MB</small>
                                                    <button class="btn btn-primary" type="submit" :disabled="loading || !pageCount || uploadingVideo || processName.startsWith('Membaca')"><span x-show="uploadingVideo" class="spinner-border spinner-border-sm"></span><i x-show="!uploadingVideo" class="bi bi-save"></i> <span x-text="uploadingVideo ? 'Mengunggah ' + videoUploadPercent + '%' : (videoForPage() ? 'Ganti Video Halaman Ini' : 'Simpan Video')">Simpan Video</span></button>
                                                    <div class="digi-video-upload-progress" x-show="uploadingVideo || videoUploadStatus" x-cloak>
                                                        <div class="progress" role="progressbar" :aria-valuenow="videoUploadPercent" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar progress-bar-striped" :class="{ 'progress-bar-animated': uploadingVideo }" :style="'width:' + videoUploadPercent + '%'" x-text="videoUploadPercent + '%'">0%</div></div>
                                                        <small x-text="videoUploadStatus"></small>
                                                    </div>
                                                    <div class="small text-danger mt-2" x-show="videoUploadError" x-text="videoUploadError"></div>
                                                </form>
                                                <template x-if="videoForPage()"><form class="digi-page-video-remove" method="post" :action="videoDeleteUrl()">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i> Hapus video halaman ini</button></form></template>
                                            @else
                                                <div class="digi-page-video-upload digi-page-video-upload-disabled"><label class="form-label">Video untuk halaman ini (opsional)<input class="form-control form-control-sm" type="file" accept="video/mp4,video/quicktime,video/webm,video/x-msvideo" disabled></label><small>Format MP4, MOV, WEBM, AVI · Maksimal 500 MB</small><button class="btn btn-primary" type="button" disabled><i class="bi bi-save"></i> Simpan Video</button></div>
                                                <div class="alert alert-warning digi-page-video-schema-note"><i class="bi bi-exclamation-triangle"></i> Kolom penyimpanan video per halaman belum tersedia. Jalankan query <code>database/DIGITALIZATION_process_page_videos.sql</code> di database DIGITALIZATION_DB sebelum menyimpan video.</div>
                                            @endif
                                        </div>
                                    </div>
                                </section>
                            @endif
                            @endforeach
                        </div>

                    </article>
                @endforeach
            </section>
        @empty
            <div class="digi-empty-line">Belum ada proses pada model ini. Pilih proses di atas untuk menambahkannya.</div>
        @endforelse
    </section>
    <div class="digi-delete-modal" x-show="deleteDialogOpen" x-cloak x-transition.opacity @click.self="cancelDelete()">
        <section class="digi-delete-card" role="alertdialog" aria-modal="true" aria-labelledby="digi-delete-title">
            <div class="digi-delete-icon"><i class="bi bi-trash3"></i></div>
            <span class="digi-kicker">KONFIRMASI</span>
            <h2 id="digi-delete-title" x-text="deleteTitle"></h2>
            <p x-text="deleteMessage"></p>
            <div class="digi-delete-actions"><button type="button" class="btn btn-outline-secondary" @click="cancelDelete()">Batal</button><button type="button" class="btn btn-danger" @click="submitDelete()"><i class="bi bi-trash3 me-1"></i> <span x-text="deleteConfirmLabel"></span></button></div>
        </section>
    </div>
</div>
@endsection
@push('styles')
<style>
.digi-model-management{max-width:1450px;padding:22px 24px 50px;color:#142847}.digi-crumb{display:flex;gap:9px;align-items:center;color:#72829a;font-size:.8rem;margin-bottom:12px}.digi-crumb a{color:#45698f;text-decoration:none}.digi-crumb strong,.digi-kicker{color:#155eef}.digi-back{display:inline-flex;align-items:center;gap:7px;margin:3px 0 16px;color:#1b5fc9;text-decoration:none}.digi-manager-heading{display:flex;align-items:center;gap:16px;padding:18px;border:1px solid #dfe7f1;border-radius:16px;background:#fff}.digi-manager-cover{width:100px;height:84px;display:grid;place-items:center;flex:none;border-radius:12px;background:#f1f5fa;color:#8091a8;font-size:1.5rem}.digi-manager-cover img{width:100%;height:100%;object-fit:contain}.digi-manager-heading h1{font-size:1.35rem;font-weight:800;margin:2px 0}.digi-manager-heading p{margin:0;color:#77869d;font-size:.84rem}.digi-kicker{font-size:.65rem;letter-spacing:.12em;font-weight:800}.digi-manager-section{margin-top:16px;padding:18px;border:1px solid #dfe7f1;border-radius:16px;background:#fff}.digi-section-heading{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}.digi-section-heading h2{font-size:1.1rem;font-weight:800;margin:1px 0}.digi-section-heading>span{font-size:.72rem;color:#71829a;background:#eff4fb;padding:6px 10px;border-radius:20px}.digi-attach-process{display:flex;align-items:end;gap:9px;margin-bottom:16px}.digi-attach-process label{width:min(440px,100%);margin:0;font-size:.72rem}.digi-manager-media-group{margin-top:14px;padding:13px;border:1px solid #e3eaf3;border-radius:12px;background:#fafcff}.digi-manager-media-group>h3{font-size:.9rem;font-weight:800;color:#194574;margin:0 0 10px}.digi-manager-process{margin-top:9px;padding:13px;border:1px solid #e1e8f2;border-radius:10px;background:#fff}.digi-manager-process-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-bottom:9px;border-bottom:1px solid #e9eef5}.digi-manager-process-heading h4{font-size:.88rem;font-weight:800;margin:0}.digi-manager-process-heading span{font-size:.68rem;color:#7c8ba0}.digi-manager-subsection{padding-top:10px}.digi-manager-subsection h5{font-size:.78rem;font-weight:800;color:#29466e;margin:0 0 7px}.digi-document-row{display:flex;align-items:center;gap:8px;margin:6px 0;padding:8px;border:1px solid #e7edf4;border-radius:8px}.digi-document-row>i{color:#dc3545;font-size:1.1rem}.digi-document-row>a{flex:1;min-width:0;overflow-wrap:anywhere;color:#244e80;font-size:.76rem}.digi-document-row>small{color:#8491a3;font-size:.65rem}.digi-upload-row{display:flex;align-items:end;gap:8px;margin:8px 0 4px;padding:10px;background:#f1f5fa;border-radius:9px}.digi-upload-row label{flex:1;min-width:120px;margin:0;font-size:.68rem}.digi-empty-line{color:#8090a3;font-size:.76rem;margin:8px 0}.digi-step-row{display:flex;align-items:center;gap:7px;margin:6px 0;padding:8px;border:1px solid #e7edf4;border-radius:8px}.digi-step-number{display:grid;place-items:center;width:30px;height:30px;flex:none;border-radius:8px;background:#eaf1fb;color:#365777;font-size:.7rem;font-weight:800}.digi-step-row>form:first-of-type{display:flex;gap:6px;flex:1;min-width:0}.digi-step-row>form:first-of-type .form-control{min-width:0}.digi-order{max-width:75px}.digi-step-file{max-width:190px}.digi-step-preview{font-size:.68rem;white-space:nowrap}
@media(max-width:700px){.digi-model-management{padding:14px 10px 32px}.digi-manager-heading{align-items:flex-start;gap:10px;padding:12px}.digi-manager-cover{width:68px;height:66px}.digi-manager-heading h1{font-size:1.05rem}.digi-manager-heading .btn{font-size:.65rem;padding:.35rem .5rem}.digi-manager-section{padding:12px}.digi-attach-process{align-items:stretch;flex-direction:column}.digi-attach-process label{width:100%}.digi-manager-process-heading{align-items:flex-start;flex-direction:column}.digi-document-row{flex-wrap:wrap}.digi-document-row>a{flex-basis:calc(100% - 45px)}.digi-upload-row{align-items:stretch;flex-direction:column}.digi-step-row{flex-wrap:wrap}.digi-step-row>form:first-of-type{flex-basis:100%;flex-wrap:wrap}.digi-step-row>form:first-of-type .form-control:first-child{flex-basis:100%}.digi-step-file{max-width:none}}
.app-main:has(.digi-model-management),.app-content:has(.digi-model-management){background:#fff!important}.digi-model-management{background:#fff}.digi-delete-modal{position:fixed;inset:0;z-index:50000;display:grid;place-items:center;padding:18px;background:rgba(9,22,42,.58);backdrop-filter:blur(5px)}.digi-delete-card{width:min(420px,100%);padding:28px 28px 22px;text-align:center;border:1px solid #e1e9f4;border-radius:20px;background:#fff;box-shadow:0 24px 80px #07183155;animation:digiDeletePop .18s ease-out}.digi-delete-icon{width:62px;height:62px;display:grid;place-items:center;margin:0 auto 14px;border-radius:50%;background:#fff0ef;color:#dc3545;font-size:1.65rem}.digi-delete-card h2{margin:5px 0 8px;color:#142847;font-size:1.25rem;font-weight:800}.digi-delete-card p{margin:0;color:#71829a;font-size:.88rem;line-height:1.55}.digi-delete-actions{display:flex;justify-content:center;gap:10px;margin-top:22px}.digi-delete-actions .btn{min-width:120px;min-height:42px;border-radius:10px}.digi-delete-actions .btn-danger{box-shadow:0 6px 14px #dc354533}@keyframes digiDeletePop{from{opacity:0;transform:translateY(8px) scale(.97)}to{opacity:1;transform:translateY(0) scale(1)}}@media(max-width:600px){.digi-delete-card{padding:22px 18px 18px;border-radius:16px}.digi-delete-actions .btn{flex:1;min-width:0}}
body:has(.digi-model-management) .app-main,body:has(.digi-model-management) .app-content{background:#fff!important}
.digi-page-video-editor{margin-top:12px;padding:14px;border:1px solid #dce7f7;border-radius:12px;background:#fff}.digi-page-video-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:12px}.digi-page-video-heading h6{margin:0 0 4px;color:#17345c;font-size:.88rem;font-weight:800}.digi-page-video-heading h6 i{color:#1765ef;margin-right:5px}.digi-page-video-heading p{margin:0;color:#71829a;font-size:.72rem}.digi-page-video-heading>span{flex:none;padding:6px 10px;border-radius:20px;background:#eff4fb;color:#1765ef;font-size:.7rem;font-weight:700}.digi-page-video-layout{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(270px,.9fr);gap:12px}.digi-page-preview-panel,.digi-page-video-form-panel{min-width:0;border:1px solid #e2eaf4;border-radius:10px;background:#fff}.digi-page-preview-toolbar{display:flex;align-items:center;justify-content:space-between;gap:7px;padding:8px;background:#26364d;border-radius:9px 9px 0 0}.digi-page-preview-toolbar .btn{flex:none;padding:.3rem .5rem;background:#fff;font-size:.68rem}.digi-page-preview-toolbar label{display:flex;align-items:center;gap:5px;margin:0;color:#fff;font-size:.7rem}.digi-page-preview-toolbar input{width:64px;text-align:center}.digi-page-preview-canvas{min-height:300px;height:min(58vh,680px);display:grid;place-items:center;overflow:auto;padding:12px;background:#e8eef6;border-radius:0 0 9px 9px}.digi-page-preview-canvas img{display:block;width:auto;height:auto;max-width:100%;max-height:100%;object-fit:contain;box-shadow:0 4px 16px #14284726}.digi-page-preview-state{color:#71829a;font-size:.78rem;text-align:center}.digi-page-video-form-panel{padding:13px}.digi-page-current{display:flex;align-items:center;gap:8px;margin-bottom:14px;padding:9px 10px;border:1px solid #dce7f7;border-radius:8px;background:#f5f8fd;color:#55708e;font-size:.72rem}.digi-page-current>i{color:#1765ef;font-size:1rem}.digi-page-current strong{margin-left:auto;color:#155eef}.digi-process-name-label{display:block;margin-bottom:4px;color:#213e67;font-size:.76rem;font-weight:700}.digi-process-name-label input{margin-top:5px;background:#f7f9fc;font-weight:700}.digi-process-name-help{margin:5px 0 12px;color:#71829a;font-size:.68rem;line-height:1.45}.digi-process-name-help i{margin-right:4px;color:#1765ef}.digi-page-video-existing{display:flex;align-items:center;gap:7px;margin:8px 0;padding:8px;border:1px solid #cfe9da;border-radius:8px;background:#f4fbf6;color:#17844c;font-size:.7rem}.digi-page-video-existing a{flex:1;min-width:0;overflow-wrap:anywhere;color:#167747}.digi-page-video-existing small{color:#71829a;white-space:nowrap}.digi-page-video-upload{padding-top:9px;border-top:1px solid #e8edf4}.digi-page-video-upload .form-label{display:block;margin:0 0 5px;color:#213e67;font-size:.76rem;font-weight:700}.digi-page-video-upload>small{display:block;margin:4px 0 9px;color:#71829a;font-size:.66rem}.digi-page-video-upload>.btn{width:100%}.digi-page-video-remove{text-align:right;margin-top:8px}.digi-page-video-schema-note{margin:8px 0 0;font-size:.72rem;line-height:1.5}.digi-page-video-schema-note code{overflow-wrap:anywhere}
@media(max-width:850px){.digi-page-video-layout{grid-template-columns:1fr}.digi-page-preview-canvas{height:min(52vh,560px)}}
@media(max-width:600px){.digi-page-video-editor{padding:9px}.digi-page-video-heading{flex-direction:column}.digi-page-video-heading>span{align-self:flex-start}.digi-page-preview-toolbar{flex-wrap:wrap;justify-content:center}.digi-page-preview-toolbar label{order:-1;width:100%;justify-content:center}.digi-page-preview-canvas{min-height:240px;height:48vh}.digi-page-current{flex-wrap:wrap}.digi-page-current strong{margin-left:auto}}
</style>
<style>
.digi-process-scan{margin:10px 0;padding:10px;border:1px solid #dce7f7;border-radius:9px;background:#f5f8fe}.digi-process-scan-heading{display:flex;align-items:center;justify-content:space-between;gap:8px;color:#23466e;font-size:.72rem}.digi-process-scan-heading i{margin-right:5px;color:#1765ef}.digi-process-scan-heading small{color:#6d8099}.digi-process-scan .progress{height:7px;margin:8px 0;background:#dce7f7}.digi-process-scan .progress-bar{background:#1765ef}.digi-process-scan-current{display:flex;align-items:center;gap:7px;margin:7px 0;color:#536b89;font-size:.7rem}.digi-process-detection-actions{display:flex;flex-wrap:wrap;gap:6px}.digi-process-page-list{margin:9px 0;padding:9px;border:1px solid #e0e8f2;border-radius:8px;background:#fafcff}.digi-process-page-list>strong{display:block;margin-bottom:6px;color:#29466e;font-size:.72rem}.digi-process-page-list>div{display:grid;gap:5px;max-height:190px;overflow:auto}.digi-process-page-list button{display:grid;grid-template-columns:76px minmax(0,1fr) auto;align-items:center;gap:7px;width:100%;padding:6px 7px;text-align:left;border:1px solid #e2eaf4;border-radius:7px;background:#fff;color:#28466b;font-size:.65rem}.digi-process-page-list button.active{border-color:#1765ef;background:#eff5ff}.digi-process-page-list button.missing{border-color:#f1d28b;background:#fffaf0}.digi-process-page-list button b{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:700}.digi-process-page-list button small{color:#73839a;font-size:.59rem}.digi-process-page-warning{margin:7px 0;padding:8px;font-size:.68rem}.digi-page-video-schema-note{font-size:.68rem}
.digi-video-upload-progress{margin-top:9px}.digi-video-upload-progress .progress{height:10px;background:#e5edf8}.digi-video-upload-progress .progress-bar{background:#1765ef;font-size:.62rem;font-weight:700}.digi-video-upload-progress small{display:block;margin-top:4px;color:#627893;font-size:.68rem}
.digi-process-picker-row{display:flex;align-items:end;gap:12px;flex-wrap:wrap}.digi-picker-field{display:flex;align-items:end;gap:7px;min-width:0;flex:1}.digi-picker-field>.form-label{width:auto;min-width:150px;flex:1;margin:0;font-size:.72rem}.digi-picker-field>.form-label select{margin-top:3px}.digi-picker-field>.digi-attach-process{display:contents}.digi-picker-field form:not(.digi-attach-process){display:flex;align-items:center;margin:0}.digi-picker-add,.digi-picker-submit,.digi-picker-delete{white-space:nowrap}.digi-picker-delete{padding-inline:9px}.digi-picker-submit-row{margin-top:8px}.digi-attach-help{margin:8px 0 10px;color:#71829a;font-size:.68rem}.digi-new-media-form,.digi-new-process-form{display:flex;align-items:end;gap:9px;flex-wrap:wrap;margin:4px 0 14px;padding:12px;border:1px solid #dce7f7;border-radius:9px;background:#f5f8fe}.digi-new-media-form label,.digi-new-process-form label{width:min(260px,100%);margin:0;font-size:.7rem}.digi-new-media-form small{flex-basis:100%;color:#71829a;font-size:.66rem}.digi-new-process-form label strong{color:#1765ef}
@media(max-width:600px){.digi-process-page-list button{grid-template-columns:64px minmax(0,1fr)}.digi-process-page-list button small{grid-column:2}}
@media(max-width:700px){.digi-process-picker-row{align-items:stretch;flex-direction:column}.digi-picker-field{align-items:stretch;flex-wrap:wrap}.digi-picker-field>.form-label{width:100%;flex-basis:100%}.digi-picker-field>.digi-attach-process{display:flex;width:100%;align-items:stretch;flex-direction:column;gap:7px}.digi-picker-field>.digi-attach-process label{width:100%}.digi-picker-submit-row>.btn{width:100%}.digi-new-media-form,.digi-new-process-form{align-items:stretch;flex-direction:column}.digi-new-media-form label,.digi-new-process-form label{width:100%}}
</style>
<style>
.digi-document-row.is-uploading{flex-wrap:wrap;border-color:#98baf2;background:#f8fbff}
.digi-document-replace-progress{display:flex;align-items:center;gap:9px;flex:0 0 100%;order:5;padding:9px 10px;border-radius:8px;background:#edf4ff;color:#1b4e8f;font-size:.72rem}
.digi-document-replace-progress[hidden]{display:none}
.digi-document-replace-progress>.spinner-border{flex:none;color:#1765ef}
.digi-document-replace-progress small{color:#71839a}
.digi-document-row.is-uploading>form{pointer-events:none;opacity:.6}
</style>
@push('scripts')
<script>
window.startDocumentReplacement = function (input) {
    if (!input.files || !input.files.length) return;

    const form = input.form;
    const row = input.closest('.digi-document-row');
    const progress = row?.querySelector('.digi-document-replace-progress');
    const status = row?.querySelector('.digi-document-replace-status');
    if (row) row.classList.add('is-uploading');
    if (progress) progress.hidden = false;
    if (status) status.textContent = 'Mengunggah ' + input.files[0].name + ' dan menyimpan perubahan…';

    requestAnimationFrame(() => requestAnimationFrame(() => form.submit()));
};
</script>
@endpush
@endpush
