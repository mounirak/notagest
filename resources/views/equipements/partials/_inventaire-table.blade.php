@php
    $badges = [
        'disponible'    => ['bg-success-subtle text-success', 'Disponible'],
        'en_panne'      => ['bg-danger-subtle text-danger',  'En panne'],
        'en_reparation' => ['bg-warning-subtle text-warning','En réparation'],
        'reforme'       => ['bg-secondary-subtle text-secondary','Réformé'],
    ];
@endphp

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ __('messages.code') }}</th>
                    <th>{{ __('messages.designation') }}</th>
                    <th>{{ __('messages.categorie') }}</th>
                    <th>{{ __('messages.emplacement') }}</th>
                    <th>{{ __('messages.affectation') }}</th>
                    <th>{{ __('messages.etat') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($assets as $a)
                @php [$cls, $label] = $badges[$a->state]; @endphp
                <tr>
                    <td><strong>{{ $a->inventory_code }}</strong></td>
                    <td>{{ $a->designation }}</td>
                    <td>{{ $a->category }}</td>
                    <td>{{ $a->location ?? '—' }}</td>
                    <td>{{ $a->assignment ?? '—' }}</td>
                    <td><span class="badge {{ $cls }}">{{ $label }}</span></td>
                    <td class="text-end">
                        <a href="{{ route('equipements.show', $a) }}" class="btn btn-sm btn-outline-secondary">👁</a>
                        <a href="{{ route('equipements.edit', $a) }}" class="btn btn-sm btn-outline-secondary">✎</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">{{ __('messages.aucun_bien') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>