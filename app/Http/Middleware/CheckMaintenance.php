<?php

namespace App\Http\Middleware;

use App\Models\setting;
use Closure;
use Illuminate\Http\Request;

class CheckMaintenance
{
    public function handle(Request $request, Closure $next)
    {
        if (!setting::maintenance() || $request->is('login', 'logout')) {
            return $next($request);
        }

        $user = $request->user();

        // Allow role 1 (admin) OR the specific user ID 1
        if ($user && ((int) $user->role === 1 || (int) $user->id === 1)) {
            return $next($request);
        }

        return response()->view('errors.503', [], 503);
    }
}