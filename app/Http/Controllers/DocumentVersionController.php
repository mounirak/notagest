<?php

namespace App\Http\Controllers;

use App\Models\Acte;
use App\Models\DocumentRequest;
use App\Models\DocumentVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class DocumentVersionController extends Controller
{
    public function index(Request $request)
    {
        $requests = DocumentRequest::query()->forClientAccount($request->user()->id)
            ->join('participations', 'participations.id', '=', 'document_requests.participation_id')
            ->join('dossiers', 'dossiers.id', '=', 'participations.dossier_id')
            ->select('document_requests.*', 'dossiers.reference')
            ->latest('document_requests.id')
            ->paginate(15);

        $publishedDeeds = Acte::query()->publishedFor($request->user()->id)
            ->latest('id')->paginate(10, ['id', 'title', 'signed_on', 'sale_snapshot'], 'actes_page');

        return view('document-requests.client-index', compact('requests', 'publishedDeeds'));
    }

    public function show(Request $request, DocumentRequest $documentRequest)
    {
        $this->authorizeView($request, $documentRequest);

        $versions = $documentRequest->versions()->orderByDesc('number')->paginate(15);
        $current = $documentRequest->versions()->orderByDesc('number')->first();
        $canUpload = $request->user()->hasRole('client') && $documentRequest->allowsUpload();
        $isStaff = $request->user()->hasAnyRole(['notaire', 'secretaire']);
        $canReview = $isStaff && $documentRequest->status === DocumentRequest::SUBMITTED;
        $canPreview = $isStaff && $current?->previewMimeType() !== null;

        return view('document-requests.versions', compact('documentRequest', 'versions', 'current', 'canUpload', 'canReview', 'canPreview'));
    }

    public function store(Request $request, DocumentRequest $documentRequest)
    {
        $this->authorizeClient($request, $documentRequest);
        $data = $request->validate(
            ['document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048']],
            ['document' => __('document_versions.invalid_file')],
        );
        $file = $data['document'];
        $disk = Storage::disk('local');
        $extension = match ($file->getMimeType()) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => throw ValidationException::withMessages(['document' => __('document_versions.invalid_file')]),
        };
        $storedName = Str::uuid().'.'.$extension;
        $folder = 'document-versions/'.$documentRequest->id;
        $path = $folder.'/'.$storedName;

        try {
            DB::transaction(function () use ($request, $documentRequest, $file, $disk, $folder, $storedName) {
                $locked = DocumentRequest::query()->lockForUpdate()->findOrFail($documentRequest->id);
                $this->authorizeClient($request, $locked);

                if (! $locked->allowsUpload()) {
                    throw ValidationException::withMessages(['document' => __('document_versions.cannot_upload')]);
                }
                $number = ((int) $locked->versions()->max('number')) + 1;
                $storedPath = $disk->putFileAs($folder, $file, $storedName);
                if ($storedPath === false) {
                    throw ValidationException::withMessages(['document' => __('document_versions.storage_error')]);
                }

                $locked->versions()->create([
                    'number' => $number,
                    'uploaded_by' => $request->user()->id,
                    'original_name' => Str::limit(basename(str_replace('\\', '/', $file->getClientOriginalName())), 240, ''),
                    'path' => $storedPath,
                    'status' => DocumentRequest::SUBMITTED,
                ]);
                $locked->status = DocumentRequest::SUBMITTED;
                $locked->save();
            });
        } catch (Throwable $error) {
            try {
                $disk->delete($path);
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }
            throw $error;
        }

        return back()->with('status', __('document_versions.uploaded'));
    }

    public function review(Request $request, DocumentRequest $documentRequest, int $version)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in([DocumentRequest::ACCEPTED, DocumentRequest::REJECTED])],
            'reason' => ['nullable', 'required_if:decision,rejected', 'string', 'max:2000'],
        ], ['reason.required_if' => __('document_versions.reason_required')]);

        DB::transaction(function () use ($request, $documentRequest, $version, $data) {
            $locked = DocumentRequest::query()->lockForUpdate()->findOrFail($documentRequest->id);
            $current = $locked->versions()->orderByDesc('number')->first();

            if ($locked->status !== DocumentRequest::SUBMITTED || $current?->id !== $version
                || $current->status !== DocumentRequest::SUBMITTED) {
                throw ValidationException::withMessages(['decision' => __('document_versions.stale_review')]);
            }

            $current->update([
                'status' => $data['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'rejection_reason' => $data['decision'] === DocumentRequest::REJECTED ? $data['reason'] : null,
            ]);
            $locked->status = $data['decision'];
            $locked->save();
        });

        return back()->with('status', __('document_versions.reviewed'));
    }

    public function download(Request $request, DocumentRequest $documentRequest, int $version)
    {
        $this->authorizeView($request, $documentRequest);
        /** @var DocumentVersion $file */
        $file = $documentRequest->versions()->findOrFail($version);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($file->path), 404);
        $name = 'document-v'.$file->number.'.'.pathinfo($file->path, PATHINFO_EXTENSION);

        return $disk->download($file->path, $name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function preview(DocumentRequest $documentRequest, int $version)
    {
        $file = $documentRequest->versions()->findOrFail($version);
        $mimeType = $file->previewMimeType();
        $disk = Storage::disk('local');
        abort_unless($mimeType !== null && $disk->exists($file->path), 404);

        return $disk->response($file->path, null, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    private function authorizeView(Request $request, DocumentRequest $documentRequest): void
    {
        if (! $request->user()->hasAnyRole(['notaire', 'secretaire'])) {
            $this->authorizeClient($request, $documentRequest);
        }
    }

    private function authorizeClient(Request $request, DocumentRequest $documentRequest): void
    {
        abort_unless($request->user()->hasRole('client') && DocumentRequest::query()
            ->whereKey($documentRequest->id)->forClientAccount($request->user()->id)->exists(), 404);
    }
}
