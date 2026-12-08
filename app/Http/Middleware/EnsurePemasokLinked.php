<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePemasokLinked
{
    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = $request->user();

        if ($pengguna === null || $pengguna->peran !== 'pemasok') {
            abort(403, 'Anda tidak memiliki izin untuk mengakses portal pemasok.');
        }

        $pemasok = $pengguna->pemasok;

        if ($pemasok === null) {
            abort(403, 'Akun pemasok ini belum terhubung ke data pemasok.');
        }

        $request->attributes->set('pemasok', $pemasok);

        return $next($request);
    }
}
