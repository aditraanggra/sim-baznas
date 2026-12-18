<?php

namespace App\Http\Middleware;

use App\Services\FiturService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanFiturAktif
{
    public function handle(Request $request, Closure $next, string $kodeFitur): Response
    {
        abort_unless(FiturService::aktif($kodeFitur), 404);

        return $next($request);
    }
}
