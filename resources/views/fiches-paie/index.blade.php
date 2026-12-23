@extends('layouts.main')

@section('title', __('messages.paie'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">{{ __('messages.fiches_paie') }}</h1>
        <a href="{{ route('fiches-paie.create', ['mois' => $mois]) }}" class="btn btn-rouge">{{ __('messages.creer_fiche') }}</a>
    </div>

    {{-- choix du mois --}}
    <form method="GET" action="{{ route('fiches-paie.index') }}" class="d-flex gap-2 mb-3" style="max-width: 320px">
        <input type="month" name="mois" value="{{ $mois }}" class="form-control">
        <button class="btn btn-outline-secondary">{{ __('messages.afficher') }}</button>
    </form>

    <div class="card">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>{{ __('messages.employe') }}</th>
                    <th class="text-end">{{ __('messages.salaire_base') }}</th>
                    <th class="text-end">{{ __('messages.primes') }}</th>
                    <th class="text-end">{{ __('messages.retenues') }}</th>
                    <th class="text-end">{{ __('messages.net_a_payer') }}</th>
                    <th>{{ __('messages.statut') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($fiches as $fiche)
                    <tr>
                        <td>{{ $fiche->employe->nomComplet() }}</td>
                        <td class="text-end">{{ number_format($fiche->salaire_base, 2, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format($fiche->totalPrimes(), 2, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format($fiche->totalRetenues(), 2, ',', ' ') }}</td>
                        <td class="text-end fw-bold">{{ number_format($fiche->net(), 2, ',', ' ') }} DH</td>
                        <td>@include('fiches-paie._statut')</td>
                        <td class="text-end">
                            <a href="{{ route('fiches-paie.show', $fiche) }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.voir') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">{{ __('messages.aucune_fiche') }}</td></tr>
                @endforelse
            </tbody>
            @if ($fiches->count())
                <tfoot>
                    <tr>
                        <th colspan="4">{{ __('messages.total_mois') }}</th>
                        <th class="text-end">{{ number_format($fiches->sum(fn ($f) => $f->net()), 2, ',', ' ') }} DH</th>
                        <th colspan="2"></th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endsection
