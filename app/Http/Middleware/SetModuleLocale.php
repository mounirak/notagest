<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class SetModuleLocale {
    public function handle(Request $request, Closure $next): Response { $locale=$request->session()->get('notagest_module_locale', $request->user()?->locale); if (in_array($locale,['fr','en','ar'],true)) app()->setLocale($locale); return $next($request); }
}
