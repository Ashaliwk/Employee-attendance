<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Staff
{
    public function handle(Request $request, Closure $next, string $role='staff')
    {
        abort_unless($request->user()?->active, 403);
        abort_if($role==='admin' && !$request->user()->admin, 403);
        $response=$next($request);
        $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
}
