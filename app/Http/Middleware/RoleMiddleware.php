<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        // If not logged in
        if (!$user) {
            return redirect()->route('login');
        }

        // If user role not allowed
        // if (!$user->is_manager  || $user->status == 0) {
        //     abort(403, 'You have no permission to access this resource.');
        // }
        return $next($request);
        
    }
}
