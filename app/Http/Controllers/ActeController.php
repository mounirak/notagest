<?php

namespace App\Http\Controllers;

use App\Models\Acte;
use App\Models\ActTemplate;
use App\Models\Dossier;
use App\Models\NotarySignature;
use App\Services\SaleDeedSnapshot;
use App\Services\DeedAutomaticTranslation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ActeController extends Controller
{
    public function index()
    {
        $actes = Acte::with('dossier')->latest('id')->paginate(15);

        return view('actes.index', compact('actes'));
    }

    public function create(Request $request)
    {
        $selection = $request->validate([
            'template_id' => ['nullable', 'integer', 'exists:act_templates,id'],
        ]);
        $template = isset($selection['template_id']) ? ActTemplate::findOrFail($selection['template_id']) : null;
        $acte = new Acte($template?->only(['title', 'locale', 'body']) ?? []);
        $templates = ActTemplate::orderBy('title')->get(['id', 'title', 'locale']);
        $saleMode = $request->boolean('vente');
        $structured = $saleMode || $request->boolean('structure');
        $dossiers = Dossier::whereIn('statut', ['ouvert', 'en_cours'])
            ->when($saleMode, fn ($query) => $query->where('type', 'vente'))
            ->orderBy('reference')->get();

        return view('actes.form', compact('acte', 'template', 'templates', 'dossiers', 'saleMode', 'structured'));
    }

    public function store(Request $request, SaleDeedSnapshot $sales)
    {
        $data = $this->content($request, [
            'dossier_id' => ['required', 'integer', 'exists:dossiers,id'],
            'template_id' => ['nullable', 'integer', 'exists:act_templates,id'],
            'sale_mode' => ['sometimes', 'boolean'],
            'deed_type' => ['sometimes', 'required', Rule::in(Dossier::TYPES)],
        ]);

        $acte = DB::transaction(function () use ($data, $request, $sales) {
            $dossier = Dossier::query()->lockForUpdate()->findOrFail($data['dossier_id']);
            Gate::authorize('update', $dossier);
            $type = $data['deed_type'] ?? ($request->boolean('sale_mode') ? 'vente' : null);
            if ($type !== null && $dossier->type !== $type) {
                throw ValidationException::withMessages(['dossier_id' => __('sale_deeds.type_mismatch')]);
            }

            $acte = new Acte($data);
            $acte->dossier()->associate($dossier);
            $acte->act_template_id = $data['template_id'] ?? null;
            $acte->created_by = $request->user()->id;
            if ($type !== null) {
                $acte->sale_snapshot = $sales->capture($dossier);
            }
            $acte->save();

            return $acte;
        });

        return $this->backToActe($acte);
    }

    public function salePreview(Dossier $dossier, SaleDeedSnapshot $sales)
    {
        Gate::authorize('update', $dossier);
        $snapshot = $sales->capture($dossier);

        return response()->json([
            'reference' => $snapshot['reference'],
            'subject' => $snapshot['subject'],
            'notary' => $snapshot['notary'],
            'sellers' => array_column($snapshot['sellers'], 'name'),
            'buyers' => array_column($snapshot['buyers'], 'name'),
            'other_parties' => array_map(fn ($party) => $party['name'].' · '.$party['role'], $snapshot['other_parties']),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, Acte $acte)
    {
        $acte->load('dossier');
        Gate::authorize('view', $acte->dossier);
        $canEdit = $request->user()->can('update', $acte->dossier);
        $canDecide = $canEdit && $this->isResponsibleNotary($request, $acte->dossier);

        $signatureVersion = $canDecide && $acte->status === Acte::VALIDATED && $acte->sale_snapshot !== null
            ? NotarySignature::whereKey($request->user()->id)->value('version')
            : null;

        return view('actes.show', compact('acte', 'canEdit', 'canDecide', 'signatureVersion'));
    }

    public function edit(Acte $acte)
    {
        Gate::authorize('update', $acte->dossier);
        abort_unless($acte->status === Acte::DRAFT, 409, __('actes.state_error'));

        return view('actes.form', compact('acte'));
    }

    public function update(Request $request, Acte $acte, SaleDeedSnapshot $sales)
    {
        $data = $this->content($request, [
            'revision' => ['required', 'integer'],
            'refresh_sale' => ['sometimes', 'boolean'],
        ]);
        $this->change($acte, $data['revision'], Acte::DRAFT, function (Acte $locked, Dossier $dossier) use ($data, $request, $sales) {
            $locked->fill($data);
            if ($request->boolean('refresh_sale')) {
                $snapshot = $sales->capture($dossier);
                $previous = $locked->sale_snapshot ?? [];
                if ($previous !== []) {
                    $previous['type'] ??= 'vente';
                }
                if ($snapshot == collect($previous)->except('translations')->all()) {
                    $snapshot['translations'] = $previous['translations'] ?? [];
                }
                $locked->sale_snapshot = $snapshot;
            }
            if ($locked->sale_snapshot !== null) {
                $snapshot = $locked->sale_snapshot;
                foreach (array_keys($snapshot['translations'] ?? []) as $locale) {
                    foreach (['title', 'body'] as $field) {
                        if ($locked->isDirty($field)) {
                            unset($snapshot['translations'][$locale][$field]);
                        }
                    }
                }
                $locked->sale_snapshot = $snapshot;
            }
        });

        return $this->backToActe($acte);
    }

    public function translateAutomatically(Request $request, Acte $acte, DeedAutomaticTranslation $translator)
    {
        Gate::authorize('update', $acte->dossier);
        abort_if($acte->sale_snapshot === null, 404);
        abort_unless($acte->status === Acte::DRAFT, 409, __('actes.state_error'));
        $data = $request->validate(['revision' => ['required', 'integer']]);
        if ($acte->revision !== (int) $data['revision']) {
            throw ValidationException::withMessages(['revision' => __('actes.state_error')]);
        }

        $translations = $translator->generate($acte);
        if ($translations !== ($acte->sale_snapshot['translations'] ?? [])) {
            $this->change($acte, (int) $data['revision'], Acte::DRAFT, function (Acte $locked) use ($translations) {
                $snapshot = $locked->sale_snapshot;
                $snapshot['translations'] = $translations;
                $locked->sale_snapshot = $snapshot;
            });
        }

        return redirect()->route('actes.show', $acte)->with('success', __('sale_deeds.auto_translation_saved'));
    }

    public function editTranslation(Acte $acte, string $locale)
    {
        Gate::authorize('update', $acte->dossier);
        abort_if($acte->sale_snapshot === null, 404);
        abort_unless($acte->status === Acte::DRAFT, 409, __('actes.state_error'));
        $translation = $acte->sale_snapshot['translations'][$locale] ?? [];

        return view('actes.sale-translation', compact('acte', 'locale', 'translation'));
    }

    public function updateTranslation(Request $request, Acte $acte, string $locale)
    {
        $data = $request->validate([
            'revision' => ['required', 'integer'],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['nullable', 'string', 'max:15000'],
            'subject' => ['nullable', 'string', 'max:255'],
            'notary' => ['nullable', 'string', 'max:255'],
            'parties' => ['sometimes', 'array:sellers,buyers,other_parties'],
            'parties.*' => ['array'],
            'parties.*.*' => ['array:name,address,representative,role'],
            'parties.*.*.name' => ['nullable', 'string', 'max:255'],
            'parties.*.*.address' => ['nullable', 'string', 'max:1200'],
            'parties.*.*.representative' => ['nullable', 'string', 'max:255'],
            'parties.*.*.role' => ['nullable', 'string', 'max:255'],
        ]);
        $this->change($acte, $data['revision'], Acte::DRAFT, function (Acte $locked) use ($data, $locale) {
            $snapshot = $locked->sale_snapshot;
            abort_if($snapshot === null, 404);
            unset($data['revision']);
            foreach ($data['parties'] ?? [] as $group => $parties) {
                $data['parties'][$group] = array_intersect_key($parties, $snapshot[$group]);
            }
            $snapshot['translations'][$locale] = $data;
            $locked->sale_snapshot = $snapshot;
        });

        return $this->backToActe($acte);
    }

    public function validateDraft(Request $request, Acte $acte)
    {
        $data = $request->validate(['revision' => ['required', 'integer']]);
        $this->change($acte, $data['revision'], Acte::DRAFT, function (Acte $locked, Dossier $dossier) use ($request) {
            abort_unless($this->isResponsibleNotary($request, $dossier), 403);
            $locked->status = Acte::VALIDATED;
            $locked->validated_by = $request->user()->id;
            $locked->validated_at = now();
        });

        return $this->backToActe($acte);
    }

    public function reopen(Request $request, Acte $acte)
    {
        $data = $request->validate(['revision' => ['required', 'integer']]);
        $this->change($acte, $data['revision'], Acte::VALIDATED, function (Acte $locked, Dossier $dossier) use ($request) {
            abort_unless($this->isResponsibleNotary($request, $dossier), 403);
            $locked->status = Acte::DRAFT;
            $locked->validated_by = null;
            $locked->validated_at = null;
        });

        return $this->backToActe($acte);
    }

    public function sign(Request $request, Acte $acte)
    {
        $data = $request->validate([
            'revision' => ['required', 'integer'],
            'signed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'use_profile_signature' => ['sometimes', 'boolean'],
            'signature_version' => ['nullable', 'uuid'],
        ]);
        $this->change($acte, $data['revision'], Acte::VALIDATED, function (Acte $locked, Dossier $dossier) use ($data, $request) {
            abort_unless($this->isResponsibleNotary($request, $dossier), 403);
            if ($request->boolean('use_profile_signature')) {
                if ($locked->sale_snapshot === null) {
                    throw ValidationException::withMessages(['use_profile_signature' => __('actes.signature_image_pdf_required')]);
                }

                $signature = NotarySignature::whereKey($request->user()->id)->lockForUpdate()->first();
                if ($signature === null || $signature->version !== ($data['signature_version'] ?? null)) {
                    throw ValidationException::withMessages(['signature_version' => __('actes.profile_signature_changed')]);
                }
                $locked->signatureImage()->create([
                    'jpeg_base64' => $signature->jpeg_base64,
                ]);
            }
            $locked->status = Acte::SIGNED;
            $locked->signed_by = $request->user()->id;
            $locked->signed_on = $data['signed_on'];
        });

        return $this->backToActe($acte);
    }

    private function change(Acte $acte, int $revision, string $expectedStatus, callable $apply): void
    {
        DB::transaction(function () use ($acte, $revision, $expectedStatus, $apply) {
            $dossier = Dossier::query()->lockForUpdate()->findOrFail($acte->dossier_id);
            Gate::authorize('update', $dossier);
            $locked = $dossier->actes()->lockForUpdate()->findOrFail($acte->id);

            if ($locked->status !== $expectedStatus || $locked->revision !== $revision) {
                throw ValidationException::withMessages(['revision' => __('actes.state_error')]);
            }

            $apply($locked, $dossier);
            $locked->revision++;
            $locked->save();
        });
    }

    private function isResponsibleNotary(Request $request, Dossier $dossier): bool
    {
        return $request->user()->hasRole('notaire') && $request->user()->id === $dossier->notaire_id;
    }

    private function content(Request $request, array $rules): array
    {
        return $request->validate($rules + [
            'title' => ['required', 'string', 'max:120'],
            'locale' => ['required', Rule::in(['fr', 'en', 'ar'])],
            'body' => ['required', 'string', 'max:15000'],
        ], [], __('actes.fields'));
    }

    private function backToActe(Acte $acte)
    {
        return redirect()->route('actes.show', $acte)->with('success', __('actes.saved'));
    }
}
