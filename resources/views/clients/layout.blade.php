<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('clients_ui.clients')) · NotaGest</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap{{ app()->getLocale() === 'ar' ? '.rtl' : '' }}.min.css" rel="stylesheet">
    <link href="{{ asset('css/clients.css') }}" rel="stylesheet">
</head>
<body>
<div class="ng-shell">
    <aside class="ng-sidebar" aria-label="NotaGest">
        <a class="ng-brand" href="{{ route('clients.index') }}"><span class="ng-brand-mark">N</span><span><strong>NotaGest</strong><small>{{ __('clients_ui.directory') }}</small></span></a>
        <span class="ng-nav-label">{{ __('clients_ui.activity') }}</span>
        <nav class="ng-nav">
            <a href="{{ route('dashboard') }}"><span aria-hidden="true">▦</span>{{ __('clients_ui.dashboard') }}</a>
            <a href="{{ route('dossiers.index') }}" class="{{ request()->routeIs('dossiers.*', 'participations.*') ? 'is-current' : '' }}" @if(request()->routeIs('dossiers.*', 'participations.*')) aria-current="page" @endif><span aria-hidden="true">▱</span>{{ __('clients_ui.dossiers') }}</a>
            <a href="{{ route('clients.index') }}" class="{{ request()->routeIs('clients.*') ? 'is-current' : '' }}" @if(request()->routeIs('clients.*')) aria-current="page" @endif><span aria-hidden="true">♙</span>{{ __('clients_ui.clients') }}</a>
        </nav>
        <div class="ng-account"><span class="ng-avatar ng-avatar-small">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><div><strong>{{ auth()->user()->name }}</strong><a href="{{ route('profile.edit') }}">{{ __('clients_ui.profile') }}</a></div></div>
        <form class="ng-logout" method="post" action="{{ route('logout') }}">@csrf<button type="submit">↪ &nbsp;{{ __('clients_ui.logout') }}</button></form>
    </aside>
    <div class="ng-main">
        <header class="ng-topbar">
            <a class="ng-mobile-brand" href="{{ route('clients.index') }}"><span class="ng-brand-mark">N</span> NotaGest</a>
            <form class="ng-top-search" action="{{ route('clients.index') }}" method="get" role="search"><label class="visually-hidden" for="top-search">{{ __('clients_ui.aria_search') }}</label><span aria-hidden="true">⌕</span><input id="top-search" name="q" value="{{ request('q') }}" placeholder="{{ __('clients_ui.search_hint') }}"></form>
            <div class="ng-top-account"><form class="ng-language-switch" method="post" action="{{ route('module-locale.update') }}">@csrf @foreach(['fr'=>'FR','en'=>'EN','ar'=>'AR'] as $code=>$label)<button type="submit" name="locale" value="{{ $code }}" @if(app()->getLocale() === $code) aria-current="true" class="is-active" @endif>{{ $label }}</button>@endforeach</form><a class="ng-profile" href="{{ route('profile.edit') }}" aria-label="{{ __('clients_ui.profile') }}"><span class="ng-avatar ng-avatar-small">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span></a><form class="ng-mobile-logout" method="post" action="{{ route('logout') }}">@csrf<button type="submit" aria-label="{{ __('clients_ui.logout') }}" title="{{ __('clients_ui.logout') }}">&#8618;</button></form></div>
        </header>
        <main class="ng-content">
            @if (session('success')) <div class="ng-alert ng-alert-success" role="status">{{ session('success') }}</div> @endif
            @if ($errors->any()) <div class="ng-alert ng-alert-error" role="alert"><strong>{{ __('clients_ui.errors') }}</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
