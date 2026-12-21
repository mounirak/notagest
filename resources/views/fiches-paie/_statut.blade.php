{{-- badge du statut d'une fiche de paie --}}
@if ($fiche->statut == 'payee')
    <span class="badge bg-success">{{ __('messages.statut_payee') }}</span>
@elseif ($fiche->statut == 'validee')
    <span class="badge bg-primary">{{ __('messages.statut_validee') }}</span>
@else
    <span class="badge bg-warning text-dark">{{ __('messages.statut_brouillon') }}</span>
@endif
