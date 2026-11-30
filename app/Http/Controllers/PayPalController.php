<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Subscription;
use App\Models\Plan;
use App\Services\Payment\PayPalService;
use App\Services\Payment\TreasuryService;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class PayPalController extends Controller
{
    protected PayPalService $paypalService;
    protected TreasuryService $treasuryService;
    protected SubscriptionService $subscriptionService;

    public function __construct(
        PayPalService $paypalService,
        TreasuryService $treasuryService,
        SubscriptionService $subscriptionService
    ) {
        $this->paypalService = $paypalService;
        $this->treasuryService = $treasuryService;
        $this->subscriptionService = $subscriptionService;
    }

    public function confirm(Request $request)
    {
        $request->validate([
            'subscription_id' => 'required|string|max:128',
            'plan_slug' => 'required|string|in:bronce,plata,oro',
            'period' => 'required|in:monthly,annual',
        ]);

        try {
            // 1. Verificar usuario
            $user = $request->user();
            if (!$user) {
                return response()->json(['success' => false, 'message' => 'Usuario no autenticado'], 401);
            }

            // 2. Verificar plan
            $plan = Plan::where('slug', $request->plan_slug)->first();
            if (!$plan) {
                return response()->json(['success' => false, 'message' => 'Plan no encontrado'], 404);
            }

            // 3. Validar suscripción en PayPal usando PayPalService unificado
            $accessToken = $this->paypalService->getAccessToken();
            $verifySsl = app()->environment('production')
                ? true
                : ((bool) config('paypal.validate_ssl', true) && !app()->environment('local'));

            $resp = Http::withOptions(['verify' => $verifySsl])
                ->withToken($accessToken)
                ->timeout(25)
                ->get($this->paypalService->getBaseUrl() . '/v1/billing/subscriptions/' . urlencode($request->subscription_id));

            if (!$resp->ok()) {
                Log::error('Error al verificar suscripción en PayPal', [
                    'user_id'         => $user->id,
                    'plan_slug'       => $plan->slug,
                    'subscription_id' => $request->subscription_id,
                    'status_code'     => $resp->status(),
                ]);
                return response()->json(['success' => false, 'message' => 'Error al verificar suscripción en PayPal'], 400);
            }

            $paypalSub = $resp->json();
            $paypalStatus = strtolower((string) ($paypalSub['status'] ?? 'active'));
            $normalizedStatus = in_array($paypalStatus, ['active', 'approved'], true) ? 'active' : 'pending';

            // 4. Guardar/actualizar en BD de forma atómica e idempotente
            $isNewSubscription = false;
            DB::transaction(function () use ($user, $plan, $request, $normalizedStatus, &$isNewSubscription) {
                $started = Carbon::now();
                $ended = $request->period === 'monthly'
                    ? $started->copy()->addMonth()
                    : $started->copy()->addYear();

                // Desactivar cualquier suscripción activa previa del usuario (soporte de upgrade/downgrade limpio)
                Subscription::where('user_id', $user->id)
                    ->where('status', 'active')
                    ->where('paypal_subscription_id', '!=', $request->subscription_id)
                    ->update(['status' => 'canceled']);

                $existing = Subscription::where('paypal_subscription_id', $request->subscription_id)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $existing->update([
                        'user_id'    => $user->id,
                        'plan_id'    => $plan->id,
                        'period'     => $request->period,
                        'status'     => $normalizedStatus,
                        'started_at' => $existing->started_at ?: $started,
                        'ended_at'   => $existing->ended_at ?: $ended,
                    ]);
                } else {
                    $isNewSubscription = true;
                    Subscription::create([
                        'user_id'                => $user->id,
                        'plan_id'                => $plan->id,
                        'period'                 => $request->period,
                        'paypal_subscription_id' => $request->subscription_id,
                        'status'                 => $normalizedStatus,
                        'started_at'             => $started,
                        'ended_at'               => $ended,
                    ]);
                }

                // Registro automático en Tesorería solo en alta inicial (evita duplicados)
                if ($isNewSubscription) {
                    $grossAmount = (float) ($request->period === 'monthly' ? $plan->monthly_price : $plan->annual_price);

                    if ($grossAmount > 0) {
                        $estimatedFee = round(($grossAmount * 0.034) + 0.35, 2);

                        $this->treasuryService->recordPayPalIncome([
                            'category'        => 'Aportación Colaborador Web',
                            'gross_amount'    => $grossAmount,
                            'fee'             => $estimatedFee,
                            'net_amount'      => max(0, round($grossAmount - $estimatedFee, 2)),
                            'description'     => 'Aportación Mecenas ' . ucfirst($plan->name) . ' (' . ($request->period === 'annual' ? 'Anual' : 'Mensual') . ') - ' . $user->name,
                            'reference_id'    => $request->subscription_id,
                            'paypal_order_id' => $request->subscription_id,
                            'user_id'         => $user->id,
                        ]);
                    }
                }
            });

            $this->subscriptionService->forgetSupportersCache();

            return response()->json([
                'success'  => true,
                'redirect' => route('profiles.show', $user->profile ? $user->profile->id : $user->id),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al crear suscripción: ' . $e->getMessage(), [
                'user_id'         => isset($user) ? $user->id : null,
                'plan_slug'       => $request->plan_slug,
                'subscription_id' => $request->subscription_id,
                'trace'           => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo activar tu suscripción en este momento. Inténtalo de nuevo o contacta con el Staff.',
            ], 500);
        }
    }
}
