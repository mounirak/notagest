@extends('layouts.main')
@section('title', __('document_requests.heading'))
@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h3 mb-0">{{ __('document_requests.heading') }}</h1>
        <a class="btn btn-rouge" href="{{ route('document-requests.create') }}">{{ __('document_requests.new') }}</a>
    </div>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="card table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th scope="col">{{ __('document_requests.fields.title') }}</th>
                    <th scope="col">{{ __('document_requests.fields.dossier_id') }}</th>
                    <th scope="col">{{ __('document_requests.fields.participation_id') }}</th>
                    <th scope="col">{{ __('document_requests.fields.due_on') }}</th>
                    <th scope="col">{{ __('document_requests.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $item)
                    <tr>
                        <td>
                            <a href="{{ route('document-versions.show', $item) }}"><bdi>{{ $item->title }}</bdi></a>
                            @if($item->instructions)
                                <div class="small text-muted text-break" dir="auto">{{ $item->instructions }}</div>
                            @endif
                        </td>
                        <td><bdi>{{ $item->reference }}</bdi></td>
                        <td><bdi>{{ $item->participation->client->display_name }}</bdi> · <bdi>{{ $item->participation->qualite }}</bdi></td>
                        <td>{{ $item->due_on?->format('Y-m-d') ?? '—' }}</td>
                        <td>{{ __('document_requests.statuses.'.$item->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">{{ __('document_requests.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $requests->links('pagination::bootstrap-5') }}</div>
@endsection
