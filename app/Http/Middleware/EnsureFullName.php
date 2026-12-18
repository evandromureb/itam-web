<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Rules\FullName;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Normalizes the whitespace of a name field and rejects submissions without a first and last name.
 *
 * Usage: `->middleware('full-name')` or `->middleware('full-name:field_name')`.
 */
class EnsureFullName
{
    public const string DEFAULT_FIELD = 'name';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $field = self::DEFAULT_FIELD): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        $request->merge([$field => FullName::normalize($request->input($field))]);

        Validator::make(
            $request->only($field),
            [$field => ['required', 'string', 'max:255', new FullName]],
        )->validate();

        return $next($request);
    }
}
