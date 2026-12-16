<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Rejects short codes that would be shadowed by an application route
 * (e.g. "dashboard", "login") or a public directory, since those take
 * precedence over the /{short_code} redirect and the link would never resolve.
 */
class NotReservedPath implements ValidationRule
{
    /** Public directories and paths the web server may serve before Laravel. */
    private const STATIC_RESERVED = ['build', 'css', 'js', 'storage', 'vendor', 'hot'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (in_array(Str::lower((string) $value), self::reservedPaths(), true)) {
            $fail('This short code is reserved. Please choose another.');
        }
    }

    public static function reservedPaths(): array
    {
        $routePrefixes = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => Str::lower(Str::before($route->uri(), '/')))
            ->reject(fn ($segment) => $segment === '' || str_contains($segment, '{'));

        return $routePrefixes
            ->merge(self::STATIC_RESERVED)
            ->unique()
            ->values()
            ->all();
    }
}
