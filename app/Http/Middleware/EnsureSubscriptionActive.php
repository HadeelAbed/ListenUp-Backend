<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionActive
{
    public function handle(Request $request, Closure $next, string $requiredPlan = 'gold'): Response
    {
        $teacher = $request->user();
        $subscription = $teacher->activeSubscription;

        if (! $subscription) {
            return response()->json([
                'success' => false,
                'message' => 'يجب أن يكون لديك اشتراك فعال للوصول لهذا المورد.',
            ], 403);
        }

        $planHierarchy = ['free' => 0, 'gold' => 1, 'diamond' => 2];
        $currentLevel = $planHierarchy[$subscription->plan] ?? 0;
        $requiredLevel = $planHierarchy[$requiredPlan] ?? 1;

        if ($currentLevel < $requiredLevel) {
            return response()->json([
                'success' => false,
                'message' => 'هذا المورد يتطلب اشتراك '.ucfirst($requiredPlan).' أو أعلى.',
            ], 403);
        }

        return $next($request);
    }
}
