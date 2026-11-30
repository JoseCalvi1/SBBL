<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\Payment\PayPalService;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Support\Facades\Auth;

class PlanController extends Controller
{
    public function index(SubscriptionService $subscriptionService, PayPalService $paypalService)
    {
        $orderMap = ['bronce' => 1, 'plata' => 2, 'oro' => 3];

        $plans = Plan::all()
            ->sortBy(fn($p) => $orderMap[strtolower((string) $p->slug)] ?? 99)
            ->values()
            ->map(function ($plan) use ($subscriptionService) {
                $plan->features = $subscriptionService->getPlanFeatures((string) $plan->slug);
                return $plan;
            });

        $user = Auth::user();
        $currentTier = $user ? $subscriptionService->getActiveTier($user) : null;
        $currentSub = $user ? $subscriptionService->getActiveSubscription($user) : null;
        $supportersHall = $subscriptionService->getSupportersHall();
        $paypalClientId = $paypalService->getClientId();

        $previewProfile = [
            'name'      => $user ? $user->name : 'BLADER SBBL',
            'avatar'    => ($user && $user->profile) ? $user->profile->avatar_url : asset('storage/upload-profiles/Base/DranDagger.webp'),
            'region'    => ($user && $user->profile && $user->profile->region) ? $user->profile->region->name : 'España',
            'subtitulo' => ($user && $user->profile && $user->profile->subtitulo) ? $user->profile->subtitulo : 'Maestro del Estadio X',
            'points'    => ($user && $user->profile) ? (int) $user->profile->points_x3 : 48,
        ];

        return view('planes.index', compact(
            'plans',
            'currentTier',
            'currentSub',
            'supportersHall',
            'paypalClientId',
            'previewProfile'
        ));
    }
}
