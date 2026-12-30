<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Model\user;
use Illuminate\Support\Facades\DB;

class APIToken
{
    public function handle(Request $request, Closure $next)
    {
        $apiToken = $request->bearerToken();

        if (empty($apiToken)) {
            return response()->json([
                "Type" => "E",
                "Message" => "API token is required."
            ], 401);
        }

        $userData = DB::table('user')
            ->where('api_token', $apiToken)
            ->first();

        if (!$userData) {
            return response()->json([
                "Type" => "E",
                "Message" => "Not a valid API request."
            ], 401);
        }

        $authenticatedUser = user::find($userData->id);

        if (!$authenticatedUser) {
            return response()->json([
                "Type" => "E",
                "Message" => "User not found."
            ], 401);
        }

        Auth::guard('api')->setUser($authenticatedUser);

        $request->setUserResolver(function () use ($authenticatedUser) {
            return $authenticatedUser;
        });

        return $next($request);
    }
}
