@extends('clients.layout')

@section('title', 'Paiements')

@section('content')
<div class="container-fluid py-3">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="fw-bold mb-1">Paiements</h2>
            <p class="text-muted mb-0">
                Encaissements de {{ now()->translatedFormat('F Y') }}
            </p>
        </div>
        <a href="{{ route('payments.create') }}" class="btn btn-danger">
            + Enregistrer un règlement
        </a>
    </div>

    {{-- Success message --}}
    @if (session('success'))
        <div class="alert alert-success d-flex align-items-center">
            ✓ {{ session('success') }}
        </div>
    @endif

    {{-- 3 Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Encaissé ce mois</small>
                    <h3 class="fw-bold mb-0 mt-2">
                        {{ number_format($encaisseMois, 0, ',', ' ') }} DH
                    </h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Reste dû</small>
                    <h3 class="fw-bold mb-0 mt-2">
                        {{ number_format($resteDu, 0, ',', ' ') }} DH
                    </h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Reçus annulés</small>
                    <h3 class="fw-bold mb-0 mt-2">{{ $recusAnnules }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">

        {{-- LEFT: Historique --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Reçu</th>
                                <th>Payeur · dossier</th>
                                <th class="text-end">Montant</th>
                                <th>Mode</th>
                                <th>État</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td class="fw-semibold">{{ $payment->reference }}</td>
                                <td>
                                    <div class="fw-semibold">
                                        {{ $payment->participation?->client?->display_name ?? '—' }}
                                    </div>
                                    <small class="text-muted">
                                        {{ $payment->participation?->dossier?->reference ?? '—' }}
                                    </small>
                                </td>
                                <td class="text-end fw-semibold">
                                    {{ number_format($payment->montant, 0, ',', ' ') }} DH
                                </td>
                                <td>
                                    @switch($payment->mode_paiement)
                                        @case('especes') Espèces @break
                                        @case('cheque') Chèque @break
                                        @case('virement') Virement @break
                                        @default —
                                    @endswitch
                                </td>
                                <td>
                                    @if ($payment->statut === 'valide')
                                        <span class="badge bg-success-subtle text-success">
                                            ✓ Validé
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">
                                            ⓘ Annulé
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('payments.receipt', $payment) }}?inline=1"
                                    target="_blank"
                                    class="btn btn-sm btn-outline-secondary">
                                        Reçu PDF
                                    </a>

                                    @if ($payment->statut === 'valide' && auth()->user()->hasRole('notaire'))
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#cancelModal{{ $payment->id }}">
                                            Annuler
                                        </button>
                                    @endif
                                </td>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Aucun paiement enregistré.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($payments->hasPages())
                    <div class="card-footer bg-white">
                        {{ $payments->links() }}
                    </div>
                @endif
            </div>
        </div>

        {{-- RIGHT: Formulaire Nouveau règlement --}}
        <div class="col-lg-5">
            @include('payments._form', ['participations' => $participationsForm])
        </div>

    </div>
</div>

{{-- Cancel Modals --}}
@foreach ($payments as $payment)
    @if ($payment->statut === 'valide')
        <div class="modal fade" id="cancelModal{{ $payment->id }}" tabindex="-1">
            <div class="modal-dialog">
                <form method="POST"
                      action="{{ route('payments.cancel', $payment) }}"
                      class="modal-content">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h5 class="modal-title">
                            Annuler le reçu {{ $payment->reference }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small">
                            La référence, le motif et l'auteur sont conservés.
                        </p>
                        <label class="form-label fw-semibold">
                            Motif d'annulation <span class="text-danger">*</span>
                        </label>
                        <textarea name="motif_annulation"
                                  class="form-control"
                                  rows="3"
                                  minlength="5"
                                  maxlength="1000"
                                  required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button"
                                class="btn btn-light border"
                                data-bs-dismiss="modal">
                            Fermer
                        </button>
                        <button type="submit" class="btn btn-danger">
                            Confirmer l'annulation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach
@endsection