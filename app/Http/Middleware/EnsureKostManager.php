<?php

namespace App\Http\Middleware;

use App\Models\Kost;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKostManager
{
    public function handle(Request $request, Closure $next): Response
    {
        $kost = $request->route('kost');

        if (! $kost instanceof Kost) {
            $kost = Kost::findOrFail($kost);
        }

        $owns = $request->user()
            ?->kosts()
            ->whereKey($kost->id)
            ->exists();

        abort_unless($owns, 404);

        return $next($request);
    }
}
