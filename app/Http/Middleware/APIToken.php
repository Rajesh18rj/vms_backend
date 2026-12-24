<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class APIToken
{
    /**
     * Handle an incoming request.
     */
    public function handle($request, Closure $next)
    {
        $apiToken = $request->bearerToken();

        if (empty($apiToken)) {
            return response()->json([
                "Type" => "E",
                "Message" => "API token is required."
            ], 401);
        }

        $user = DB::table('user')
            ->where('api_token', $apiToken)
            ->first();

        if (!$user) {
            return response()->json([
                "Type" => "E",
                "Message" => "Not a valid API request."
            ], 401);
        }

        Auth::loginUsingId($user->id);

        return $next($request);
    }
}
