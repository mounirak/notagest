@php($initial = mb_strtoupper(mb_substr($client->display_name, 0, 1)))
<section class="ng-detail" aria-label="{{ __('clients_ui.details') }}">
    <div class="ng-person-head"><span class="ng-avatar">{{ $initial }}</span><div><h2>{{ $client->display_name }}</h2><p>{{ $client->type === 'morale' ? __('clients_ui.company') : __('clients_ui.physical') }}</p></div></div>
    <dl class="ng-detail-list">
        @foreach (['cin','ice','representant','telephone','email','adresse'] as $field)
            @if($client->$field)
                @php($labels = ['cin'=>'cin','ice'=>'ice','representant'=>'representative','telephone'=>'phone','email'=>'email','adresse'=>'address'])
                <div><dt>{{ __('clients_ui.'.$labels[$field]) }}</dt><dd dir="auto">{{ $client->$field }}</dd></div>
            @endif
        @endforeach
        <div><dt>{{ __('clients_ui.status') }}</dt><dd><span class="ng-status {{ $client->is_active ? 'is-active' : 'is-inactive' }}">{{ $client->is_active ? __('clients_ui.active') : __('clients_ui.inactive') }}</span></dd></div>
    </dl>
    <div class="ng-associated"><h3>{{ __('clients_ui.associated') }}</h3>
        @forelse ($client->dossiers as $dossier)
            <a class="ng-case" href="{{ route('dossiers.show', $dossier) }}"><span><strong dir="ltr">{{ $dossier->reference }}</strong><small>{{ $dossier->objet }} · {{ $dossier->pivot->qualite }}</small></span><span class="ng-case-status">{{ __('clients_ui.'.$dossier->statut) }}</span></a>
        @empty <p class="ng-muted">{{ __('clients_ui.none') }}</p> @endforelse
    </div>
    <div class="ng-detail-actions"><a class="ng-btn ng-btn-outline" href="{{ route('clients.edit', $client) }}">{{ __('clients_ui.edit') }}</a>
        @if ($client->is_active)<form method="post" action="{{ route('clients.deactivate', $client) }}" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('clients_ui.confirm_deactivate') }}">@csrf @method('PATCH')<button class="ng-btn ng-btn-danger-outline" type="submit">{{ __('clients_ui.deactivate') }}</button></form>@endif
    </div>
    @if ($client->dossiers->isEmpty())
        <form method="post" action="{{ route('clients.destroy', $client) }}" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('clients_ui.confirm_delete') }}">@csrf @method('DELETE')<button class="ng-text-danger" type="submit">{{ __('clients_ui.delete') }}</button></form>
    @endif
</section>
