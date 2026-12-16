@extends('layouts.lean-media')
@section('title', $media->name.' · LEAN MEDIA')
@section('content')
<div class="digi-media-page container-fluid">
    <a class="digi-back" href="{{ route('areas.index') }}"><i class="bi bi-arrow-left"></i> Kembali ke model</a>
    <header><span class="digi-kicker">LEAN MEDIA / MEDIA KERJA</span><h1>{{ $media->name }}</h1><p>Dokumen yang terhubung ke model dan proses.</p></header>
    <form class="digi-media-search" method="get"><i class="bi bi-search"></i><input name="q" value="{{ $search }}" type="search" placeholder="Cari model atau nama dokumen"><button class="btn btn-primary">Cari</button></form>
    <div class="digi-documents">
        @forelse($documents as $document)
            <article>
                <i class="bi {{ str_starts_with((string) $document->mime_type, 'video/') ? 'bi-camera-video-fill' : (str_starts_with((string) $document->mime_type, 'image/') ? 'bi-file-earmark-image-fill' : 'bi-file-earmark-pdf-fill') }}"></i>
                <div><strong>{{ $document->modelProcess->model->brand }} · {{ $document->modelProcess->model->model_name }}</strong><span>{{ $document->modelProcess->process->name }} · {{ $document->original_name }}</span></div>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('media.documents.open', $document->id) }}" target="_blank" rel="noopener">Buka</a>
            </article>
        @empty <div class="digi-empty">Belum ada dokumen untuk {{ $media->name }}.</div>
        @endforelse
    </div>
    <div class="d-flex justify-content-center mt-4">{{ $documents->links() }}</div>
</div>
@endsection
@push('styles')
<style>
.digi-media-page{max-width:1100px;padding:24px;color:#142847}.digi-media-page header h1{font-weight:800;margin:4px 0}.digi-media-page header p{color:#71829a}.digi-media-search{display:flex;align-items:center;gap:10px;padding:10px;background:#fff;border:1px solid #dfe7f1;border-radius:12px}.digi-media-search i{color:#7a8ba1}.digi-media-search input{flex:1;min-width:0;border:0;outline:0}.digi-documents{display:grid;gap:9px;margin-top:18px}.digi-documents article{display:flex;align-items:center;gap:12px;padding:13px;background:white;border:1px solid #e0e8f2;border-radius:11px}.digi-documents article>i{font-size:1.4rem;color:#dc3545}.digi-documents article>div{display:grid;gap:3px;flex:1}.digi-documents strong{font-size:.8rem}.digi-documents span{font-size:.7rem;color:#73839a}.digi-empty{padding:34px;text-align:center;border:1px dashed #ccd7e5;border-radius:12px;color:#71829a}
@media(max-width:600px){.digi-media-page{padding:14px 10px}.digi-documents article{gap:8px;padding:9px}.digi-documents .btn{font-size:.68rem}}
</style>
@endpush
