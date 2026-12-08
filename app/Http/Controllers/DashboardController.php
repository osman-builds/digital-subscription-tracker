<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Services\FinancialIntelligenceService;
use App\Services\FxRateService;
use App\Services\SandboxSubscriptionStore;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    public function index(
        FxRateService $fx,
        SandboxSubscriptionStore $sandboxSubscriptions,
        FinancialIntelligenceService $intelligenceService
    ) {
        $user = auth()->user();
        if ($user->isAdmin() && $user->hasRealVerifiedEmail() && Route::has('admin.index')) {
            return redirect()->route('admin.index');
        }

        $userId = $user->id;
        $settings = $user->getSettings();
        $baseCurrency = $settings->base_currency ?? 'MYR';
        $currencySymbol = $fx->symbol($baseCurrency);

        if ($user->isSandbox()) {
            $subscriptions = $sandboxSubscriptions->active($userId);
            $dueSoon = $sandboxSubscriptions->dueSoon($userId, 7);
        } else {
            $subscriptions = Subscription::with('category')
                ->forUser($userId)
                ->active()
                ->get();

            $dueSoon = $subscriptions
                ->filter(fn ($s) => $s->daysUntilRenewal() <= 7 && $s->daysUntilRenewal() >= 0)
                ->sortBy('next_billing_date')
                ->values();
        }

        $totalMonthly = $subscriptions->sum(fn ($s) => $s->monthlyAmountIn($baseCurrency));
        $totalYearly = $subscriptions->sum(fn ($s) => $s->yearlyAmountIn($baseCurrency));
        $totalActive = $subscriptions->count();

        // Category breakdown for chart in user's base currency
        $categoryBreakdown = $subscriptions
            ->groupBy(fn ($s) => $s->category->name ?? 'Uncategorised')
            ->map(fn ($group) => round($group->sum(fn ($s) => $s->monthlyAmountIn($baseCurrency)), 2))
            ->sortDesc();

        $fxUpdatedAt = $fx->lastUpdated();

        $totalMonthlyMyr = $subscriptions->sum(fn ($s) => $s->monthlyAmountMyr());
        $totalYearlyMyr = $subscriptions->sum(fn ($s) => $s->yearlyAmountMyr());
        $intelligence = $intelligenceService->analyze($user, $subscriptions, $settings);

        return view('dashboard', compact(
            'totalMonthly', 'totalYearly', 'totalActive', 'baseCurrency', 'currencySymbol',
            'dueSoon', 'subscriptions', 'categoryBreakdown', 'fxUpdatedAt',
            'totalMonthlyMyr', 'totalYearlyMyr', 'intelligence'
        ));
    }
}
