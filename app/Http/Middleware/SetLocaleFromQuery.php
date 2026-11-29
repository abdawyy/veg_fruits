<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocaleFromQuery
{
    public function handle(Request $request, Closure $next): Response
    {
        $query = $request->query('locale');
        if (is_string($query) && in_array($query, ['en', 'ar'], true)) {
            $request->session()->put('locale', $query);
            $locale = $query;
        } else {
            $stored = $request->session()->get('locale');
            $locale = is_string($stored) && in_array($stored, ['en', 'ar'], true)
                ? $stored
                : $this->defaultLocale($request);
        }

        app()->setLocale($locale);

        return $next($request);
    }

    /** The shop opens in Arabic. The admin panel stays on the app locale until a visitor switches. */
    private function defaultLocale(Request $request): string
    {
        if ($this->isAdminRequest($request)) {
            return (string) config('app.locale', 'en');
        }

        $request->session()->put('locale', 'ar');

        return 'ar';
    }

    private function isAdminRequest(Request $request): bool
    {
        $path = $request->path();
        if ($path === 'admin' || str_starts_with($path, 'admin/')) {
            return true;
        }

        return str_starts_with((string) $request->route()?->getName(), 'filament.admin.');
    }
}
