<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memilih guard login menurut area: /app memakai guard "portal" (teknisi), selain itu "web" (admin).
 * Dengan begitu admin dan teknisi bisa masuk bersamaan di satu browser; kode lain tetap memakai auth()->user().
 */
class PilihGuardSesi
{
    public const ADMIN = 'web';

    public const TEKNISI = 'portal';

    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse($request->is('app', 'app/*') ? self::TEKNISI : self::ADMIN);

        return $next($request);
    }
}
