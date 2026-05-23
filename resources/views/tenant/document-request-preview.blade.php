@extends('layouts.app')

@section('title', 'Requirement File Preview')

@section('content')
<div class="app-shell tenant-ui-mock">
    @include('components.nav.sidebar', ['active' => $active ?? 'document-requests'])

    <div class="main-content">
        @include('components.nav.topbar')

        <main class="page-body">
            <div class="card mb-20">
                <div style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; align-items:center;">
                    <div>
                        <p class="text-muted text-sm" style="margin:0 0 2px;">Registrar review</p>
                        <h2 style="font-size:1.1rem; margin:0;">Requirement file</h2>
                        <p class="text-muted" style="margin:4px 0 0;">
                            {{ $requestRow->displayDocumentLabel() }} - {{ $fileName }}
                        </p>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <a href="{{ $downloadUrl }}" class="btn sm" style="background:transparent; border:1px solid var(--border);">Download file</a>
                        <a href="{{ url('/tenant/document-requests?view=registrar&queue=enrollment') }}" class="btn primary sm">Back to queue</a>
                    </div>
                </div>
            </div>

            <div class="card" style="padding:12px;">
                <h3 style="font-size:1rem; margin:0 0 10px;">Preview</h3>
                @if($canInlinePreview)
                    <iframe
                        src="{{ $previewUrl }}"
                        title="Requirement file preview"
                        style="width:100%; min-height:76vh; border:1px solid var(--border); border-radius:10px; background:#fff;"
                    ></iframe>
                @else
                    <div class="empty-state">
                        <p>This file type cannot be previewed in-browser ({{ $mimeType }}).</p>
                        <p style="margin-top:6px;">Use <strong>Download file</strong> to open it locally.</p>
                    </div>
                @endif
            </div>
        </main>
    </div>
</div>
@endsection
