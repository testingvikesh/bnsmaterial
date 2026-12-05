@extends('layouts.app')
@section('title', $sessionItem ? 'Edit Session' : 'Add Session')
@section('page_title', $sessionItem ? 'Edit Session' : 'Add Session')

@section('content')
<div class="page-header">
    <div>
        <h2>{{ $sessionItem ? 'Edit Session' : 'Add Session' }}</h2>
        <p>Enter the session name, details, and optional PDF for all members.</p>
    </div>
    <a href="{{ route('admin.sessions.index') }}" class="btn btn-soft">Back</a>
</div>

<form method="POST"
      action="{{ $sessionItem ? route('admin.sessions.update', $sessionItem) : route('admin.sessions.store') }}"
      enctype="multipart/form-data">
    @csrf
    @if($sessionItem)
        @method('PUT')
    @endif

    <div class="card-panel mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Name *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $sessionItem?->name) }}" required maxlength="255">
                    @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Details</label>
                    <textarea name="details" rows="10" class="form-control">{{ old('details', $sessionItem?->details) }}</textarea>
                    @error('details')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Session PDF</label>
                    <input type="file" name="pdf" class="form-control" accept="application/pdf,.pdf">
                    <div class="form-text">Upload a PDF to show this session material to all members automatically. Max 50 MB.</div>
                    @error('pdf')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    @if($sessionItem?->hasPdf())
                        <div class="mt-2 d-flex flex-wrap align-items-center gap-2">
                            <a href="{{ route('session.pdf', $sessionItem) }}" class="btn btn-soft btn-sm" target="_blank" rel="noopener">
                                <i class="bi bi-file-earmark-pdf"></i>
                                {{ $sessionItem->pdf_original_name ?: 'View current PDF' }}
                            </a>
                            <label class="form-check-label small mb-0">
                                <input type="checkbox" name="remove_pdf" value="1" class="form-check-input">
                                Remove current PDF
                            </label>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <button class="btn btn-brand" type="submit">
        <i class="bi bi-check2"></i> {{ $sessionItem ? 'Save session' : 'Create session' }}
    </button>
</form>
@endsection
