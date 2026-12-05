<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        if (!$user->is_active) {
            $user->currentAccessToken()?->delete();
            return response()->json(['message' => 'Your account has been deactivated.'], 403);
        }

        if ($user->company_id) {
            $company = $user->company;
            if ($company && !$company->is_active) {
                $user->currentAccessToken()?->delete();
                return response()->json(['message' => 'Your organization has been suspended.'], 403);
            }
        }

        return $next($request);
    }
}
