<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Api;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ApiMiddleware
{
    /**
     * Handle an incoming request.
     */
   public function handle(Request $request, Closure $next): Response
    {
        // Check if user is logged in using default guard
        if (Auth::guard('api')->check()) {
            $api = Auth::guard('api')->user();
            // pass the user to the request if you like
            $request->merge(['api' => $api]);
            return $next($request);
        }
         return redirect()->route('api')->with('error', 'Unauthorized access.');

    }
    }

