@extends('layouts.lean-media')
@section('title', 'Manajemen LEAN MEDIA')
@section('content')
<div class="digi-management container-fluid" x-data="{
    showAddModel: @js($errors->hasAny(['brand', 'model_name', 'cover_image', 'media_ids', 'processes', 'documents'])),
    picked: [],
    selectedProcesses: [],
    mediaCatalog: @js($media->where('is_active', true)->values()),
    coverPreview: null,
    savingModel: false,
    showAddMedia: false,
    showManageMedia: false,
    managedProcessMedia: null,
    deleteDialogOpen: false,
    deleteTitle: 'Konfirmasi tindakan',
    deleteMessage: '',
    deleteConfirmLabel: 'Ya, hapus',
    pendingDeleteForm: null,
    askDelete(event, title, message, label = 'Ya, hapus') { this.pendingDeleteForm = event.currentTarget; this.deleteTitle = title; this.deleteMessage = message; this.deleteConfirmLabel = label; this.deleteDialogOpen = true; },
    cancelDelete() { this.deleteDialogOpen = false; this.pendingDeleteForm = null; this.clearAddModelState(); },
    submitDelete() {
        const form = this.pendingDeleteForm;
        if (form) this.persistAddModelState();
        this.deleteDialogOpen = false; this.pendingDeleteForm = null;
        if (form) HTMLFormElement.prototype.submit.call(form);
    },
    toggleMedia(id, checked) {
        this.picked = checked ? [...new Set([...this.picked, Number(id)])] : this.picked.filter(value => value !== Number(id));
    },
    toggleProcess(id, checked) {
        this.selectedProcesses = checked ? [...new Set([...this.selectedProcesses, Number(id)])] : this.selectedProcesses.filter(value => value !== Number(id));
    },
    previewCover(event) {
        const file = event.target.files?.[0];
        this.coverPreview = file ? URL.createObjectURL(file) : null;
    },
    persistAddModelState() {
        if (!this.showAddModel) return;
        sessionStorage.setItem('digi-add-model-state', JSON.stringify({
            picked: this.picked, selectedProcesses: this.selectedProcesses,
            showAddMedia: this.showAddMedia, showManageMedia: this.showManageMedia,
            managedProcessMedia: this.managedProcessMedia
        }));
    },
    restoreAddModelState() {
        const saved = sessionStorage.getItem('digi-add-model-state');
        if (!saved) return;
        sessionStorage.removeItem('digi-add-model-state');
        try {
            const state = JSON.parse(saved);
            this.showAddModel = true;
            this.picked = (state.picked || []).map(Number);
            this.selectedProcesses = (state.selectedProcesses || []).map(Number);
            this.showAddMedia = Boolean(state.showAddMedia);
            this.showManageMedia = Boolean(state.showManageMedia);
            this.managedProcessMedia = state.managedProcessMedia === null ? null : Number(state.managedProcessMedia);
        } catch (error) {
            this.clearAddModelState();
        }
    },
    clearAddModelState() { sessionStorage.removeItem('digi-add-model-state'); },
    cancelAddModel() {
        this.clearAddModelState();
        const form = document.getElementById('digi-model-form');
        if (form) HTMLFormElement.prototype.reset.call(form);
        this.picked = []; this.selectedProcesses = []; this.coverPreview = null; this.savingModel = false;
        this.showAddModel = false;
    }
}" x-init="restoreAddModelState()">
    @if (! $schemaReady)
        <div class="alert alert-warning" role="status"><strong>Pratinjau antarmuka.</strong> Tampilan bisa dilihat, tetapi fitur simpan nonaktif sampai migration dijalankan dan tabel DIGITALIZATION_ tersedia.</div>
    @endif
    <div class="digi-heading">
        <div><div class="digi-crumb"><i class="bi bi-house"></i> LEAN MEDIA <span>/</span> <strong>Manajemen LEAN MEDIA</strong></div>
            <p class="digi-kicker">PENGELOLAAN KATALOG DAN MEDIA KERJA</p><h1>Model Sepatu</h1>
            <p>Kelola model, media, proses, langkah, dan dokumen dari satu tempat.</p>
        </div>
        <div class="digi-total"><strong>{{ number_format($catalog->total()) }}</strong><span>model</span></div>
    </div>
    <div class="digi-toolbar">
        <form method="get" action="{{ route('management.index') }}" class="digi-search"><i class="bi bi-search"></i>
            <input name="q" value="{{ $search }}" type="search" placeholder="Cari model, brand, atau proses">
            <button class="btn btn-outline-primary">Cari</button>
        </form>
        <button type="button" class="btn btn-primary" @click="showAddModel=true"><i class="bi bi-plus-lg"></i> Tambah Model</button>
    </div>
    <p class="digi-result">{{ number_format($catalog->total()) }} model ditemukan</p>
    <div class="digi-grid">
        @forelse($catalog as $model)
            <article class="digi-model-card">
                <a class="digi-cover" href="{{ route('media.show', $model->id) }}">
                    @if($model->cover_url)<img src="{{ $model->cover_url }}" alt="Cover {{ $model->model_name }}" loading="lazy">
                    @else <span><i class="bi bi-image"></i> Belum ada cover</span>@endif
                    <b>{{ $model->process_count }} proses</b>
                </a>
                <div class="digi-card-body">
                    <small>{{ $model->brand }}</small><h2>{{ $model->model_name }}</h2>
                    <div class="digi-chip-list">@forelse($model->media as $item)<span>{{ $item->name }}</span>@empty<span>Belum ada media</span>@endforelse</div>
                    <div class="digi-actions">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('management.models.show', $model->id) }}"><i class="bi bi-layers"></i> Kelola Proses</a>
                        <details><summary class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i> Update</summary>
                            <form method="post" action="{{ route('management.models.update', $model->id) }}" enctype="multipart/form-data">@csrf @method('PUT')
                                <label>Brand<input class="form-control form-control-sm" name="brand" value="{{ $model->brand }}" required></label>
                                <label>Model<input class="form-control form-control-sm" name="model_name" value="{{ $model->model_name }}" required></label>
                                <label>Ganti cover<input class="form-control form-control-sm" type="file" name="cover_image" accept="image/*"></label>
                                <button class="btn btn-sm btn-primary">Simpan perubahan</button>
                            </form>
                        </details>
                        <form method="post" action="{{ route('management.models.destroy', $model->id) }}" @submit.prevent="askDelete($event, 'Hapus model?', @js('Hapus '.$model->brand.' · '.$model->model_name.' dari katalog? File fisiknya tetap disimpan.'))">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="digi-empty"><i class="bi bi-box-seam"></i><h2>Belum ada model</h2><p>Tambahkan model pertama untuk mulai mengisi katalog.</p></div>
        @endforelse
    </div>
    <div class="d-flex justify-content-center mt-4">{{ $catalog->links() }}</div>

    <div class="digi-delete-modal" x-show="deleteDialogOpen" x-cloak x-transition.opacity @click.self="cancelDelete()" @keydown.escape.window="cancelDelete()">
        <section class="digi-delete-card" role="alertdialog" aria-modal="true" aria-labelledby="digi-delete-title">
            <div class="digi-delete-icon"><i class="bi bi-trash3"></i></div>
            <span class="digi-kicker">KONFIRMASI</span>
            <h2 id="digi-delete-title" x-text="deleteTitle"></h2>
            <p x-text="deleteMessage"></p>
            <div class="digi-delete-actions"><button type="button" class="btn btn-outline-secondary" @click="cancelDelete()">Batal</button><button type="button" class="btn btn-danger" @click="submitDelete()"><i class="bi bi-trash3 me-1"></i> <span x-text="deleteConfirmLabel"></span></button></div>
        </section>
    </div>

    <div class="digi-modal" x-show="showAddModel" x-cloak @click.self="cancelAddModel()" @keydown.escape.window="cancelAddModel()">
        <section class="digi-modal-card" role="dialog" aria-modal="true" aria-labelledby="digi-model-title">
            <header class="digi-modal-header">
                <div class="digi-modal-icon"><svg viewBox="0 0 24 24" width="34" height="34" aria-hidden="true"><path fill="currentColor" d="M3.2 14.2c.3-.8 1.1-1.3 2-1.2l3.1.4c1.2.1 2.2-.2 3.2-1l1.2-1a2 2 0 0 1 2.7.1l2.2 2.1c.5.5 1.2.8 1.9.9l1.2.2a2.4 2.4 0 0 1 2 2.4v1.1c0 1-.8 1.8-1.8 1.8H5.5c-.8 0-1.5-.5-1.8-1.2l-1-2.3a2.6 2.6 0 0 1 .5-2.3Zm4-4.3 1.4-1.4a1.1 1.1 0 0 1 1.6 0l1 1-1.4 1.2c-.6.5-1.3.8-2 .9l-.6-1.7Z"/></svg></div>
                <div><span class="digi-kicker">MODEL BARU</span><h2 id="digi-model-title">Tambah Model Sepatu</h2><p>Isi identitas, pilih media dan proses, lalu tambahkan PDF bila tersedia.</p></div>
                <button class="digi-close" type="button" aria-label="Tutup" @click="cancelAddModel()"><i class="bi bi-x-lg"></i></button>
            </header>
            <form id="digi-model-form" method="post" action="{{ route('management.models.store') }}" enctype="multipart/form-data" @submit="savingModel = true">@csrf
            </form>
            <div>
                <div class="digi-form-columns">
                    <div class="digi-form-column">
                        <section class="digi-form-section">
                            <h3><b>1</b> Informasi Model</h3>
                            <div class="digi-form-body">
                                <div class="digi-form-two">
                                    <label>Brand <em>*</em><input class="form-control" name="brand" form="digi-model-form" required maxlength="100" value="{{ old('brand') }}" placeholder="Contoh: New Balance"></label>
                                    <label>Nama Model <em>*</em><input class="form-control" name="model_name" form="digi-model-form" required maxlength="255" value="{{ old('model_name') }}" placeholder="Contoh: 410 V9"></label>
                                </div>
                                <label>Gambar Cover Sepatu <em>*</em><input x-ref="cover" class="form-control" type="file" name="cover_image" form="digi-model-form" accept="image/*" required @change="previewCover($event)"></label>
                                <div class="digi-cover-preview" x-show="coverPreview" x-cloak><img :src="coverPreview" alt="Preview cover"><button type="button" class="btn btn-sm btn-outline-danger" @click="coverPreview=null;$refs.cover.value=''">Hapus gambar</button></div>
                            </div>
                        </section>
                        <section class="digi-form-section">
                            <h3><b>2</b> Pilih Media Kerja</h3>
                            <div class="digi-form-body">
                                <p class="digi-help">Pilih media kerja untuk model ini. Tambahkan pilihan baru atau buka pengelolaan media kapan saja.</p>
                                <div class="digi-media-options">
                                    <template x-for="item in mediaCatalog" :key="item.id">
                                        <label class="digi-check-option">
                                            <input type="checkbox" name="media_ids[]" form="digi-model-form" :value="item.id" :checked="picked.includes(Number(item.id))" @change="toggleMedia(item.id, $event.target.checked)">
                                            <span x-text="item.name"></span>
                                        </label>
                                    </template>
                                </div>
                                <div class="digi-media-actions">
                                    <button type="button" class="btn btn-sm btn-outline-primary" @click="showAddMedia = !showAddMedia; showManageMedia = false"><i class="bi bi-plus-lg"></i> Tambah Media Kerja</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="showManageMedia = !showManageMedia; showAddMedia = false"><i class="bi bi-gear"></i> Kelola Media Kerja</button>
                                </div>
                                <div class="digi-inline-management" x-show="showAddMedia" x-cloak>
                                    <form class="digi-inline-form digi-media-add-form" method="post" action="{{ route('management.media.store') }}" @submit="persistAddModelState()">@csrf
                                        <input class="form-control form-control-sm" name="name" required maxlength="100" placeholder="Contoh: SOP">
                                        <button class="btn btn-sm btn-primary" @disabled(! $schemaReady)><i class="bi bi-check-lg"></i> Simpan Media</button>
                                    </form>
                                </div>
                                <div class="digi-inline-management" x-show="showManageMedia" x-cloak>
                                    <strong>Daftar Media Kerja</strong>
                                    @foreach($media as $item)
                                        <div class="digi-inline-managed-row">
                                            <form method="post" action="{{ route('management.media.update', $item->id) }}" @submit="persistAddModelState()">@csrf @method('PUT')
                                                <input class="form-control form-control-sm" name="name" value="{{ $item->name }}" required>
                                                <button class="btn btn-sm btn-outline-primary">Simpan</button>
                                            </form>
                                            <form method="post" action="{{ route('management.media.update', $item->id) }}" @submit="persistAddModelState()">@csrf @method('PUT')
                                                <input type="hidden" name="is_active" value="{{ $item->is_active ? 0 : 1 }}">
                                                <button class="btn btn-sm btn-outline-warning">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            </form>
                                            <form method="post" action="{{ route('management.media.destroy', $item->id) }}" @submit.prevent="askDelete($event, 'Hapus media kerja?', @js('Hapus media '.$item->name.'? Media yang masih dipakai model tidak bisa dihapus.'))">@csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>
                                
                            </div>
                        </section>
                    </div>
                    <section class="digi-form-section digi-process-section">
                        <h3><b>3</b> Pengaturan Proses &amp; Dokumen</h3>
                        <div class="digi-form-body">
                            <template x-if="picked.length === 0"><div class="digi-select-prompt"><i class="bi bi-arrow-left-circle"></i> Pilih media kerja untuk mengatur proses.</div></template>
                            <template x-for="item in mediaCatalog.filter(entry => picked.includes(Number(entry.id)))" :key="item.id">
                                <div class="digi-media-config">
                                    <h4><i class="bi bi-gear"></i> <span x-text="item.name"></span></h4>
                                    <p class="digi-help">Pilih proses untuk media ini. Upload PDF bersifat opsional.</p>
                                    <template x-for="process in item.processes.filter(p => p.is_active)" :key="process.id">
                                        <div class="digi-process-config-row">
                                            <label class="digi-check-option">
                                                <input type="checkbox" :name="'processes['+item.id+'][]'" form="digi-model-form" :value="process.id" :checked="selectedProcesses.includes(Number(process.id))" @change="toggleProcess(process.id, $event.target.checked)">
                                                <span x-text="process.name"></span>
                                            </label>
                                            <label class="digi-pdf-input" x-show="selectedProcesses.includes(Number(process.id))" x-cloak>
                                                <i class="bi" :class="['VIDEO','SWCS'].includes(item.code) ? 'bi-camera-video' : ['CCQP','BPFC'].includes(item.code) ? 'bi-image' : 'bi-file-earmark-pdf'"></i>
                                                <span x-text="['VIDEO','SWCS'].includes(item.code) ? 'Video (opsional)' : ['CCQP','BPFC'].includes(item.code) ? 'Gambar (opsional)' : 'PDF (opsional)'"></span>
                                                <input type="file" :name="'documents['+process.id+']'" form="digi-model-form" :accept="['VIDEO','SWCS'].includes(item.code) ? 'video/*' : ['CCQP','BPFC'].includes(item.code) ? 'image/*' : 'application/pdf,.pdf'">
                                            </label>
                                        </div>
                                    </template>
                                    <template x-if="item.processes.filter(p => p.is_active).length === 0"><p class="digi-no-process">Belum ada proses aktif untuk media ini.</p></template>
                                    <button type="button" class="btn btn-sm btn-outline-secondary digi-process-toggle" @click="managedProcessMedia = managedProcessMedia === Number(item.id) ? null : Number(item.id)">
                                        <i class="bi bi-gear"></i> <span x-text="managedProcessMedia === Number(item.id) ? 'Tutup Kelola Proses' : 'Kelola Proses'"></span>
                                    </button>
                                    <div class="digi-process-admin" x-show="managedProcessMedia === Number(item.id)" x-cloak>
                                        <strong>Kelola proses <span x-text="item.name"></span></strong>
                                        @foreach($media as $managedMedia)
                                            <div x-show="Number(item.id) === {{ $managedMedia->id }}">
                                                @if($managedMedia->is_active)
                                                    <form class="digi-inline-form digi-add-process-form" method="post" action="{{ route('management.processes.store') }}" @submit="persistAddModelState()">@csrf
                                                        <input type="hidden" name="media_id" value="{{ $managedMedia->id }}">
                                                        <input class="form-control form-control-sm" name="name" required maxlength="150" placeholder="Nama proses baru">
                                                        <button class="btn btn-sm btn-primary" @disabled(! $schemaReady)>Tambah Proses</button>
                                                    </form>
                                                @endif
                                                @foreach($managedMedia->processes as $managedProcess)
                                                    <div class="digi-inline-managed-row">
                                                        <form method="post" action="{{ route('management.processes.update', $managedProcess->id) }}" @submit="persistAddModelState()">@csrf @method('PUT')
                                                            <input class="form-control form-control-sm" name="name" value="{{ $managedProcess->name }}" required>
                                                            <button class="btn btn-sm btn-outline-primary">Simpan</button>
                                                        </form>
                                                        <form method="post" action="{{ route('management.processes.update', $managedProcess->id) }}" @submit="persistAddModelState()">@csrf @method('PUT')
                                                            <input type="hidden" name="is_active" value="{{ $managedProcess->is_active ? 0 : 1 }}">
                                                            <button class="btn btn-sm btn-outline-warning">{{ $managedProcess->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                                        </form>
                                                        <form method="post" action="{{ route('management.processes.destroy', $managedProcess->id) }}" @submit.prevent="askDelete($event, 'Hapus proses?', @js('Hapus proses '.$managedProcess->name.'? Proses yang masih dipakai model tidak bisa dihapus.'))">@csrf @method('DELETE')
                                                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                                        </form>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endforeach
                                        <p class="digi-help">Proses yang masih dipakai model harus dilepas dari model sebelum dihapus.</p>
                                    </div>
                                </div>
                            </template>
                            <div class="digi-note"><i class="bi bi-info-circle"></i><span>Model dapat disimpan tanpa PDF. Dokumen bisa ditambah, diganti, atau dihapus dari halaman detail model.</span></div>

                        </div>
                    </section>
                </div>
            </div>
            <footer class="digi-modal-footer"><button type="button" class="btn btn-outline-secondary" @click="cancelAddModel()">Batal</button><button type="submit" form="digi-model-form" class="btn btn-primary" :disabled="savingModel || {{ $schemaReady ? 'false' : 'true' }}"><i class="bi" :class="savingModel ? 'bi-arrow-repeat' : 'bi-floppy'"></i> <span x-text="savingModel ? 'Menyimpan…' : 'Simpan Model'">Simpan Model</span></button></footer>
        </section>
        <div class="digi-upload-processing" x-show="savingModel" x-cloak role="status" aria-live="polite">
            <div><span class="spinner-border text-primary"></span><h3>Menyimpan model dan dokumen</h3><p>File yang dipilih sedang disimpan bersama model.</p><small>Mohon tunggu sampai halaman Kelola Proses terbuka.</small></div>
        </div>
    </div>
</div>
@endsection
@push('styles')
<style>
.digi-management{max-width:1540px;padding:24px 24px 48px;color:#132744}.digi-heading{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:20px}.digi-crumb{display:flex;gap:9px;align-items:center;color:#72829a;font-size:.8rem;margin-bottom:20px}.digi-crumb i,.digi-crumb strong,.digi-kicker{color:#155eef}.digi-kicker{font-size:.67rem;font-weight:800;letter-spacing:.14em;margin:0 0 5px}.digi-heading h1{font-size:1.8rem;font-weight:800;margin:0}.digi-heading p:not(.digi-kicker){color:#73839a;margin:6px 0 0;font-size:.85rem}.digi-total{min-width:110px;padding:12px 18px;text-align:center;background:#fff;border:1px solid #e0e8f3;border-radius:15px}.digi-total strong,.digi-total span{display:block}.digi-total strong{font-size:1.4rem}.digi-total span{font-size:.72rem;color:#73839a}.digi-toolbar{display:flex;gap:12px;padding:9px;background:#fff;border:1px solid #e0e8f3;border-radius:14px}.digi-toolbar>.btn{white-space:nowrap}.digi-search{display:flex;align-items:center;gap:10px;flex:1}.digi-search>i{color:#8192a9}.digi-search input{height:42px;flex:1;border:1px solid #dce5f0;border-radius:9px;padding:0 12px}.digi-result{font-size:.77rem;color:#76869d;margin:18px 0 12px}.digi-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.digi-model-card{overflow:hidden;border:1px solid #dfe7f1;border-radius:15px;background:#fff;box-shadow:0 5px 17px #1c34520a}.digi-cover{height:190px;position:relative;display:grid;place-items:center;background:#f1f5fa;text-decoration:none;padding:12px}.digi-cover img{width:100%;height:100%;object-fit:contain}.digi-cover>span{color:#8596aa}.digi-cover b{position:absolute;right:12px;top:12px;padding:6px 10px;border-radius:10px;background:#deebff;color:#17437c;font-size:.7rem}.digi-card-body{padding:13px 15px}.digi-card-body>small{color:#77879d}.digi-card-body h2{font-size:1rem;font-weight:800;margin:4px 0 9px}.digi-chip-list{display:flex;gap:5px;flex-wrap:wrap;min-height:25px}.digi-chip-list span{border-radius:20px;background:#edf4ff;color:#245491;padding:3px 8px;font-size:.65rem}.digi-actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:10px}.digi-actions details>summary{list-style:none;cursor:pointer}.digi-actions details>summary::-webkit-details-marker{display:none}.digi-actions details[open]{flex-basis:100%}.digi-actions details form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px;padding:10px;margin-top:6px;border:1px solid #e1e8f2;border-radius:10px;background:#f8faff}.digi-actions details form label{font-size:.67rem;color:#6c7e96}.digi-actions details form label:nth-child(3){grid-column:1/-1}.digi-empty{grid-column:1/-1;text-align:center;background:white;padding:40px;border:1px dashed #cfdae8;border-radius:14px;color:#7b8ba0}.digi-empty i{font-size:1.7rem}.digi-empty h2{color:#263a58;font-size:1.05rem;margin:9px 0 4px}.digi-master{margin-top:34px;padding:20px;border:1px solid #e0e8f3;border-radius:16px;background:#fff}.digi-master header h2{font-size:1.2rem;font-weight:800;margin:0 0 18px}.digi-master-grid{display:grid;grid-template-columns:1fr 1.25fr;gap:18px}.digi-master-panel{min-width:0;padding:15px;border:1px solid #e5ebf4;border-radius:12px}.digi-master-panel h3{font-size:1rem;font-weight:800}.digi-inline-form{display:flex;gap:6px;margin:10px 0 14px}.digi-inline-form>*{min-width:0;flex:1}.digi-master-row,.digi-master-row>form{display:flex;align-items:center;gap:7px}.digi-master-row{padding:7px 0;border-top:1px solid #edf1f6}.digi-master-row form:first-child{flex:1}.digi-master-row input{min-width:0}.digi-code{min-width:65px;font-size:.65rem;color:#70829a;font-weight:700}.digi-process-group{font-size:.75rem;font-weight:800;color:#155eef;margin:16px 0 5px}.digi-modal{position:fixed;inset:0;z-index:40000;display:grid;place-items:center;padding:18px;background:#07183199;backdrop-filter:blur(5px)}.digi-modal-card{width:min(1240px,100%);max-height:94vh;overflow:auto;border:1px solid #e1e8f2;border-radius:20px;background:#fff;box-shadow:0 30px 100px #00132d66}.digi-modal-header{display:flex;align-items:center;gap:16px;padding:22px 24px 16px}.digi-modal-icon{width:58px;height:58px;flex:0 0 58px;display:grid;place-items:center;border-radius:15px;background:#e7f0ff;color:#155eef;font-size:1.7rem}.digi-modal-header h2{font-size:1.45rem;font-weight:800;margin:2px 0;color:#122544}.digi-modal-header p{margin:0;color:#73839a;font-size:.82rem}.digi-close{margin-left:auto;align-self:flex-start;display:grid;place-items:center;width:38px;height:38px;border:1px solid #dce5f0;border-radius:10px;background:white;color:#52657e}.digi-form-columns{display:grid;grid-template-columns:1fr 1.12fr;gap:16px;padding:0 18px 18px}.digi-form-column{display:grid;align-content:start;gap:15px}.digi-form-section{min-width:0;border:1px solid #dfe7f1;border-radius:13px;overflow:hidden;background:#fff}.digi-form-section>h3{display:flex;align-items:center;gap:10px;padding:11px 15px;margin:0;background:#eff5ff;font-size:.95rem;font-weight:800;color:#142c53}.digi-form-section>h3 b{display:grid;place-items:center;width:26px;height:26px;border-radius:50%;background:#1765ef;color:white}.digi-form-body{padding:14px}.digi-form-body>label{display:block;margin:11px 0 5px;font-size:.75rem;font-weight:700;color:#293d5b}.digi-form-body em{color:#e5484d;font-style:normal}.digi-form-two{display:grid;grid-template-columns:1fr 1fr;gap:12px}.digi-form-two label{font-size:.75rem;font-weight:700;color:#293d5b}.digi-form-two .form-control{margin-top:5px}.digi-cover-preview{display:flex;align-items:center;gap:12px;padding:10px;border:1px dashed #bdd1f1;border-radius:10px}.digi-cover-preview img{width:min(240px,60%);height:130px;object-fit:contain;background:#f3f6fa;border-radius:8px}.digi-help{font-size:.7rem;color:#7889a0;margin:0 0 8px}.digi-media-options{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.digi-check-option{display:flex;align-items:center;gap:8px;min-width:0;padding:9px 10px;border:1px solid #d9e2ef;border-radius:9px;background:#fff;color:#1a2d4a;font-size:.75rem;font-weight:700;cursor:pointer}.digi-check-option input{width:17px;height:17px;accent-color:#1765ef}.digi-process-section{height:100%;display:flex;flex-direction:column}.digi-process-section>.digi-form-body{flex:1}.digi-media-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}.digi-inline-management{margin-top:10px;padding:11px;border:1px solid #dce7f6;border-radius:10px;background:#f8faff}.digi-media-add-form{align-items:center}.digi-media-add-form input{flex:1;min-width:0}.digi-media-add-form button{flex:0 0 auto;white-space:nowrap}.digi-inline-management>strong{display:block;margin-bottom:7px;color:#29466e;font-size:.75rem}.digi-inline-managed-row{display:flex;align-items:center;gap:6px;padding:6px 0;border-top:1px solid #e3ebf5}.digi-inline-managed-row form{display:flex;align-items:center;gap:6px;min-width:0}.digi-inline-managed-row form:first-child{flex:1}.digi-inline-managed-row input{min-width:0}.digi-process-management{max-height:300px;overflow:auto}.digi-process-manage-group{padding:7px 0;border-top:1px solid #e3ebf5}.digi-process-manage-group h5{font-size:.75rem;font-weight:800;color:#155eef;margin:0 0 5px}.digi-process-admin{margin-top:12px;padding:10px;border:1px solid #dce7f6;border-radius:10px;background:#f8faff}.digi-process-admin>strong{display:block;margin-bottom:8px;color:#29466e;font-size:.75rem}.digi-process-admin .digi-add-process-form{display:flex;gap:7px;align-items:center}.digi-process-admin .digi-add-process-form input{flex:1;min-width:0}.digi-process-admin .digi-add-process-form button{white-space:nowrap}.digi-select-prompt{display:grid;min-height:190px;place-content:center;justify-items:center;gap:8px;color:#7b8ba0;text-align:center}.digi-select-prompt i{font-size:1.8rem;color:#1765ef}.digi-media-config{padding:12px 0;border-bottom:1px solid #e8edf4}.digi-media-config h4{font-size:.9rem;font-weight:800;margin:0 0 5px}.digi-media-config h4 i{color:#1765ef}.digi-process-config-row{display:grid;grid-template-columns:minmax(140px,.7fr) minmax(0,1.3fr);gap:8px;align-items:center;margin:7px 0}.digi-pdf-input{display:flex;align-items:center;gap:7px;min-width:0;color:#657791;font-size:.68rem}.digi-pdf-input>i{font-size:1rem;color:#e34448}.digi-pdf-input input{min-width:0;flex:1;font-size:.65rem}.digi-no-process{font-size:.72rem;color:#9a6c12;background:#fff8e7;border-radius:7px;padding:8px}.digi-note{display:flex;align-items:flex-start;gap:9px;margin-top:13px;padding:11px;border-radius:10px;background:#edf4ff;color:#28446f;font-size:.7rem}.digi-note i{color:#1765ef}.digi-modal-footer{display:flex;justify-content:flex-end;gap:8px;padding:14px 20px;border-top:1px solid #e6ebf2;background:#fbfcfe}.digi-modal-footer .btn{min-height:40px;padding:8px 16px}
@media(max-width:950px){.digi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.digi-master-grid{grid-template-columns:1fr}.digi-modal-card{max-height:96vh}.digi-form-columns{grid-template-columns:1fr}.digi-process-section{height:auto}}
@media(max-width:600px){.digi-management{padding:15px 10px 32px}.digi-heading{align-items:flex-start}.digi-heading h1{font-size:1.4rem}.digi-total{min-width:75px;padding:8px}.digi-toolbar{align-items:stretch;flex-direction:column}.digi-search{gap:6px}.digi-grid{grid-template-columns:1fr 1fr;gap:8px}.digi-cover{height:120px}.digi-card-body{padding:9px}.digi-card-body h2{font-size:.82rem}.digi-actions .btn{font-size:.62rem;padding:.3rem .4rem}.digi-actions .btn i{display:none}.digi-modal{padding:6px}.digi-modal-card{border-radius:14px}.digi-modal-header{padding:14px 12px 12px;gap:10px}.digi-modal-icon{width:42px;height:42px;flex-basis:42px;font-size:1.2rem}.digi-modal-header h2{font-size:1.1rem}.digi-modal-header p{font-size:.68rem}.digi-form-columns{padding:0 8px 10px;gap:10px}.digi-form-two{grid-template-columns:1fr}.digi-media-options{grid-template-columns:repeat(2,minmax(0,1fr))}.digi-process-config-row{grid-template-columns:1fr}.digi-inline-form{flex-wrap:wrap}.digi-media-add-form input{flex-basis:100%}.digi-media-add-form button{width:100%}.digi-inline-managed-row{flex-wrap:wrap}.digi-inline-managed-row form:first-child{flex-basis:100%}.digi-pdf-input{flex-wrap:wrap}.digi-master{padding:12px}.digi-inline-form{flex-wrap:wrap}.digi-master-row{flex-wrap:wrap}.digi-master-row form:first-child{flex-basis:100%}}
body[data-bs-theme="light"] .app-main:has(.digi-management),body[data-bs-theme="light"] .app-content:has(.digi-management){background:#fff!important}.digi-management{background:#fff}.digi-grid{align-items:start}.digi-model-card{min-width:0}.digi-cover{height:170px;background:#fff;padding:14px}.digi-cover img{width:86%;height:84%;max-width:100%;max-height:100%;object-fit:contain}.digi-delete-modal{position:fixed;inset:0;z-index:50000;display:grid;place-items:center;padding:18px;background:rgba(9,22,42,.58);backdrop-filter:blur(5px)}.digi-delete-card{width:min(420px,100%);padding:28px 28px 22px;text-align:center;border:1px solid #e1e9f4;border-radius:20px;background:#fff;box-shadow:0 24px 80px #07183155;animation:digiDeletePop .18s ease-out}.digi-delete-icon{width:62px;height:62px;display:grid;place-items:center;margin:0 auto 14px;border-radius:50%;background:#fff0ef;color:#dc3545;font-size:1.65rem}.digi-delete-card h2{margin:5px 0 8px;color:#142847;font-size:1.25rem;font-weight:800}.digi-delete-card p{margin:0;color:#71829a;font-size:.88rem;line-height:1.55}.digi-delete-actions{display:flex;justify-content:center;gap:10px;margin-top:22px}.digi-delete-actions .btn{min-width:120px;min-height:42px;border-radius:10px}.digi-delete-actions .btn-danger{box-shadow:0 6px 14px #dc354533}@keyframes digiDeletePop{from{opacity:0;transform:translateY(8px) scale(.97)}to{opacity:1;transform:translateY(0) scale(1)}}
@media(max-width:600px){.digi-cover{height:118px;padding:10px}.digi-cover img{width:82%;height:82%}.digi-delete-card{padding:22px 18px 18px;border-radius:16px}.digi-delete-actions .btn{flex:1;min-width:0}}
body[data-bs-theme="light"]:has(.digi-management) .app-main,body[data-bs-theme="light"]:has(.digi-model-management) .app-main,body[data-bs-theme="light"]:has(.digi-management) .app-content,body[data-bs-theme="light"]:has(.digi-model-management) .app-content{background:#fff!important}body[data-bs-theme="dark"] .digi-management,body[data-bs-theme="dark"] .digi-model-management{background:transparent}
.digi-cover{overflow:hidden;box-sizing:border-box}.digi-cover img{display:block;width:100%;height:100%;min-width:0;min-height:0;max-width:100%;max-height:100%;object-fit:contain;object-position:center}.digi-card-body{position:relative;z-index:1;background:#fff}
</style>
<style>
.digi-upload-processing{position:fixed;inset:0;z-index:70000;display:grid;place-items:center;padding:20px;background:rgba(8,24,45,.55);backdrop-filter:blur(4px)}.digi-upload-processing>div{width:min(460px,100%);padding:28px;text-align:center;border:1px solid #d9e5f5;border-radius:18px;background:#fff;box-shadow:0 22px 70px #07183155}.digi-upload-processing .spinner-border{width:2.2rem;height:2.2rem;margin-bottom:14px}.digi-upload-processing h3{font-size:1.05rem;font-weight:800;color:#17345c}.digi-upload-processing p{margin:8px 0;color:#657791;font-size:.82rem;line-height:1.5}.digi-upload-processing small{color:#8292a7;font-size:.72rem}
</style>
@endpush
