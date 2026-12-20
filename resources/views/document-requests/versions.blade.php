@extends('layouts.main')
@section('title', $documentRequest->title)
@section('content')
    <a href="{{ auth()->user()->hasAnyRole(['notaire', 'secretaire']) ? route('document-requests.index') : route('document-versions.client-index') }}">
        {{ __('document_requests.back') }}
    </a>
    <h1 class="h3 mt-3"><bdi>{{ $documentRequest->title }}</bdi></h1>
    <p>{{ __('document_requests.statuses.'.$documentRequest->status) }}</p>
    @if($documentRequest->instructions)
        <p class="text-break" dir="auto">{{ $documentRequest->instructions }}</p>
    @endif

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <ul class="alert alert-danger list-unstyled" role="alert">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if($canUpload)
        <form class="card p-3 mb-4" method="POST" enctype="multipart/form-data" action="{{ route('document-versions.store', $documentRequest) }}">
            @csrf
            <label class="form-label" for="document">{{ __('document_versions.file') }}</label>
            <input class="form-control" id="document" name="document" required type="file"
                   accept=".pdf,.jpg,.jpeg,.png" aria-describedby="file_help">
            <p id="file_help" class="form-text">{{ __('document_versions.file_help') }}</p>
            <div><button class="btn btn-rouge">{{ __('document_versions.upload') }}</button></div>
        </form>
    @endif

    @if($canPreview)
        <button type="button" class="btn btn-outline-secondary mb-3" id="open-image-preview"
                aria-haspopup="dialog" aria-controls="image-preview"
                data-preview-url="{{ route('document-versions.preview', [$documentRequest, $current->id]) }}">
            {{ __('document_versions.open_preview') }}
        </button>
        <dialog id="image-preview" class="rounded border p-3"
                aria-labelledby="image-preview-title" style="max-width: calc(100vw - 2rem);">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="h5 mb-0" id="image-preview-title">{{ __('document_versions.image_preview') }}</h2>
                <form method="dialog">
                    <button class="btn btn-sm btn-outline-secondary" autofocus>{{ __('document_versions.close_preview') }}</button>
                </form>
            </div>
            <img id="image-preview-file" alt="{{ $current->original_name }}" class="d-block img-fluid rounded border mx-auto"
                 style="max-height: 70vh; object-fit: contain;">
        </dialog>
        <script>
            const previewButton = document.getElementById('open-image-preview');
            const previewDialog = document.getElementById('image-preview');
            const previewImage = document.getElementById('image-preview-file');

            previewButton.addEventListener('click', () => {
                previewDialog.showModal();
                if (!previewImage.hasAttribute('src')) {
                    previewImage.src = previewButton.dataset.previewUrl;
                }
            });
        </script>
    @endif

    @if($canReview && $current)
        <form class="card p-3 mb-4" method="POST" action="{{ route('document-versions.review', [$documentRequest, $current->id]) }}">
            @csrf
            @method('PATCH')
            <div class="mb-2">
                <a href="{{ route('document-versions.download', [$documentRequest, $current->id]) }}">
                    {{ __('document_versions.download_version', ['number' => $current->number]) }}
                </a>
            </div>
            <label class="form-label" for="reason">{{ __('document_versions.reason_for_review') }}</label>
            <textarea class="form-control" id="reason" name="reason" maxlength="2000" rows="3" dir="auto">{{ old('reason') }}</textarea>
            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-success" name="decision" value="accepted">{{ __('document_versions.accept') }}</button>
                <button class="btn btn-outline-danger" name="decision" value="rejected">{{ __('document_versions.reject') }}</button>
            </div>
        </form>
    @endif

    <h2 class="h5">{{ __('document_versions.history') }}</h2>
    @forelse($versions as $version)
        <article class="card p-3 mb-2">
            <div class="d-flex flex-wrap gap-2 justify-content-between">
                <a href="{{ route('document-versions.download', [$documentRequest, $version->id]) }}">
                    {{ __('document_versions.version', ['number' => $version->number]) }} · <bdi>{{ $version->original_name }}</bdi>
                </a>
                <span>{{ __('document_requests.statuses.'.$version->status) }}</span>
            </div>
            <small class="text-muted"><time datetime="{{ $version->created_at->toAtomString() }}">{{ $version->created_at->format('Y-m-d H:i') }}</time></small>
            @if($version->rejection_reason !== null)
                <div class="small mt-2">{{ __('document_versions.reason') }}</div>
                <p class="mb-0 text-break" dir="auto">{{ $version->rejection_reason }}</p>
            @endif
        </article>
    @empty
        <p class="text-muted">{{ __('document_versions.empty') }}</p>
    @endforelse
    {{ $versions->links('pagination::bootstrap-5') }}
@endsection
