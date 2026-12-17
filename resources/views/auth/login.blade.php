<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NotaGest — {{ __('messages.connexion') }}</title>

    @if (app()->getLocale() == 'ar')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    @else
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    @endif
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;600&family=IBM+Plex+Sans+Arabic:wght@400;600&display=swap">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
<div class="container-fluid">
    <div class="row min-vh-100">

        {{-- partie gauche : présentation --}}
        <div class="col-md-5 d-none d-md-flex flex-column justify-content-center p-5 text-white" style="background: #710004;">
            <div class="mb-4"><span class="logo">N</span> <strong class="ms-2 fs-4">NotaGest</strong></div>
            <h1 class="fw-bold">{{ __('messages.slogan') }}</h1>
        </div>

        {{-- partie droite : formulaire --}}
        <div class="col-md-7 d-flex align-items-center justify-content-center">
            <div style="width: 380px;">

                {{-- langue --}}
                <div class="btn-group btn-group-sm mb-4">
                    <a href="{{ route('langue', 'fr') }}" class="btn {{ app()->getLocale() == 'fr' ? 'btn-rouge' : 'btn-outline-secondary' }}">FR</a>
                    <a href="{{ route('langue', 'en') }}" class="btn {{ app()->getLocale() == 'en' ? 'btn-rouge' : 'btn-outline-secondary' }}">EN</a>
                    <a href="{{ route('langue', 'ar') }}" class="btn {{ app()->getLocale() == 'ar' ? 'btn-rouge' : 'btn-outline-secondary' }}">العربية</a>
                </div>

                <h2 class="mb-4">{{ __('messages.connexion') }}</h2>

                {{-- message si le compte est désactivé --}}
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">{{ __('messages.email') }}</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('messages.mot_de_passe') }}</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" name="remember" class="form-check-input" id="remember">
                        <label class="form-check-label" for="remember">{{ __('messages.se_souvenir') }}</label>
                    </div>

                    <button class="btn btn-rouge w-100">{{ __('messages.se_connecter') }}</button>

                    <div class="mt-3">
                        <a href="{{ route('password.request') }}">{{ __('messages.mot_de_passe_oublie') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>
