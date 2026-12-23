<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NotaGest — @yield('title')</title>

    {{-- Bootstrap : version RTL pour l'arabe --}}
    @if (app()->getLocale() == 'ar')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    @else
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    @endif
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;600&family=IBM+Plex+Sans+Arabic:wght@400;600&display=swap">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    @stack('styles')
</head>
<body>
<div class="d-flex ng-shared-shell">

    {{-- ========== MENU LATÉRAL ========== --}}
    <nav class="sidebar p-3">
        <div class="d-flex align-items-center gap-2 mb-3 text-white">
            <span class="logo">N</span>
            <strong>NotaGest</strong>
        </div>

        @role('notaire|secretaire')
            <a href="{{ route('dashboard') }}" class="{{ request()->is('dashboard') ? 'active' : '' }}">{{ __('messages.tableau_de_bord') }}</a>
            <a href="{{ route('dossiers.index') }}" class="{{ request()->routeIs('dossiers.*', 'participations.*') ? 'active' : '' }}">{{ __('messages.dossiers') }}</a>
            <a href="{{ route('actes.index') }}" class="{{ request()->routeIs('actes.*', 'templates.*') ? 'active' : '' }}">{{ __('messages.actes') }}</a>
            <a href="{{ route('document-requests.index') }}" class="{{ request()->routeIs('document-requests.*') ? 'active' : '' }}">{{ __('document_requests.heading') }}</a>
            <a href="{{ route('clients.index') }}" class="{{ request()->routeIs('clients.*') ? 'active' : '' }}">{{ __('messages.clients') }}</a>
            <a href="{{ route('payments.index') }}"class="{{ request()->routeIs('payments.*') ? 'active' : '' }}">{{ __('messages.paiements') }}</a>
            <a href="{{ route('equipements.index') }}" class="{{ request()->is('equipements*') ? 'active' : '' }}">{{ __('messages.equipements') }}</a>
        @endrole

        @role('notaire')
            <div class="titre-groupe">{{ __('messages.personnel') }}</div>
            <a href="{{ route('employes.index') }}" class="{{ request()->is('employes*') ? 'active' : '' }}">{{ __('messages.personnel') }}</a>
            <a href="{{ route('absences.index') }}" class="{{ request()->is('absences*') ? 'active' : '' }}">{{ __('messages.absences') }}</a>
            <a href="{{ route('fiches-paie.index') }}" class="{{ request()->is('paie*') ? 'active' : '' }}">{{ __('messages.paie') }}</a>
            <a href="{{ route('comptes.index') }}" class="{{ request()->is('comptes*') ? 'active' : '' }}">{{ __('messages.comptes') }}</a>
        @endrole

        @role('client')
            <a href="{{ route('espace-client.index') }}" class="{{ request()->routeIs('espace-client.*') ? 'active' : '' }}">{{ __('messages.mes_dossiers') }}</a>
            <a href="{{ route('document-versions.client-index') }}" class="{{ request()->routeIs('document-versions.*') ? 'active' : '' }}">{{ __('messages.documents') }}</a>
            <a href="{{ route('client.payments.index') }}"class="{{ request()->routeIs('client.payments.*') ? 'active' : '' }}">{{ __('messages.paiements') }}</a>
            <a href="#">{{ __('messages.notifications') }}</a>
        @endrole
    </nav>

    {{-- ========== CONTENU ========== --}}
    <div class="flex-grow-1 ng-shared-main">

        {{-- barre du haut --}}
        <div class="bg-white border-bottom px-4 py-2 d-flex justify-content-between align-items-center">

            {{-- choix de la langue --}}
            <div class="btn-group btn-group-sm">
                <a href="{{ route('langue', 'fr') }}" class="btn {{ app()->getLocale() == 'fr' ? 'btn-rouge' : 'btn-outline-secondary' }}">FR</a>
                <a href="{{ route('langue', 'en') }}" class="btn {{ app()->getLocale() == 'en' ? 'btn-rouge' : 'btn-outline-secondary' }}">EN</a>
                <a href="{{ route('langue', 'ar') }}" class="btn {{ app()->getLocale() == 'ar' ? 'btn-rouge' : 'btn-outline-secondary' }}">العربية</a>
            </div>

            {{-- utilisateur connecté --}}
            <div class="d-flex align-items-center gap-3">
                <span>
                    <strong>{{ auth()->user()->name }}</strong>
                    <small class="text-muted">({{ __('messages.' . auth()->user()->getRoleNames()->first()) }})</small>
                </span>
                <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.profil') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-danger">{{ __('messages.deconnexion') }}</button>
                </form>
            </div>
        </div>

        {{-- contenu de chaque page --}}
        <main class="p-4">
            @if (session('success')) <div class="ng-alert ng-alert-success" role="status">{{ session('success') }}</div> @endif
            @if ($errors->any()) <div class="ng-alert ng-alert-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
