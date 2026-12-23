<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubscriptionRequest;
use App\Http\Requests\UpdateSubscriptionRequest;
use App\Models\Category;
use App\Models\Subscription;
use App\Services\BotDefenseService;
use App\Services\BrandIconService;
use App\Services\FxRateService;
use App\Services\ReportExportService;
use App\Services\SandboxCategoryStore;
use App\Services\SandboxService;
use App\Services\SandboxSubscriptionStore;
use App\Services\SubscriptionLedgerService;
use App\Support\CurrencyCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionController extends Controller
{
    private const ROUTE_SUBSCRIPTIONS_INDEX = 'subscriptions.index';

    public const MAX_ACCOUNT_SUBSCRIPTIONS = 200;

    public const MAX_SEARCH_LENGTH = 100;

    public const MAX_INDEX_PAGE = 500;

    private const ALLOWED_STATUS_FILTERS = ['active', 'inactive', 'cancelled'];

    public function __construct(
        private FxRateService $fx,
        private BrandIconService $brandIcons,
        private SandboxCategoryStore $sandboxCategories,
        private SandboxSubscriptionStore $sandboxSubscriptions,
        private SandboxService $sandbox,
        private SubscriptionLedgerService $ledger,
    ) {}

    /** Resolve the best available brand icon and metadata for a domain. */
    public function resolveIcon(Request $request, BotDefenseService $botDefense): JsonResponse
    {
        $response = $botDefense->guardJsonRequest($request);
        $user = auth()->user();

        if ($response === null && ($user->isSandbox() || ! $user->hasRealVerifiedEmail())) {
            $response = response()->json([
                'message' => 'Live brand icon API lookup is reserved for verified accounts.',
            ], 403);
        }

        if ($response === null) {
            $domain = (string) $request->query('domain', '');
            $resolved = $this->brandIcons->resolveForDomain($domain);
            $response = $resolved === null
                ? response()->json(['message' => 'Invalid domain.'], 422)
                : response()->json($resolved);
        }

        return $response;
    }

    /** Stream subscriptions as an arranged CSV spreadsheet export */
    public function export(ReportExportService $exporter): StreamedResponse
    {
        $user = auth()->user();
        $baseCurrency = $user->getSettings()->base_currency ?? 'MYR';
        $subscriptions = $user->isSandbox()
            ? $this->sandboxSubscriptions->all($user->id)->sortBy('name')->values()
            : Subscription::with('category')
                ->where('user_id', $user->id)
                ->orderBy('name')
                ->get();

        return $exporter->streamSubscriptionsCsv($user, $subscriptions, $baseCurrency);
    }

    /** Generate printable PDF report view for subscriptions portfolio */
    public function exportPdf(): View
    {
        $user = auth()->user();
        $settings = $user->getSettings();
        $baseCurrency = $settings->base_currency ?? 'MYR';
        $currencySymbol = $this->fx->symbol($baseCurrency);

        $subscriptions = $user->isSandbox()
            ? $this->sandboxSubscriptions->all($user->id)->sortBy('name')->values()
            : Subscription::with('category')
                ->where('user_id', $user->id)
                ->orderBy('name')
                ->get();

        $activeSubs = $subscriptions->where('status', 'active')->values();
        $totalMonthly = (float) $activeSubs->sum(fn ($s) => $s->monthlyAmountIn($baseCurrency));
        $totalYearly = (float) $activeSubs->sum(fn ($s) => $s->yearlyAmountIn($baseCurrency));
        $activeCount = $activeSubs->count();
        $avgMonthly = $activeCount > 0 ? round($totalMonthly / $activeCount, 2) : 0.0;

        $categoryBreakdown = $activeSubs
            ->groupBy(fn (Subscription $s): string => $s->category !== null ? $s->category->name : 'Uncategorised')
            ->map(function ($group) use ($baseCurrency, $totalMonthly): array {
                $monthly = (float) $group->sum(fn (Subscription $s): float => $s->monthlyAmountIn($baseCurrency));
                $yearly = (float) $group->sum(fn (Subscription $s): float => $s->yearlyAmountIn($baseCurrency));
                $share = $totalMonthly > 0 ? round(($monthly / $totalMonthly) * 100, 1) : 0.0;
                $category = $group->first()?->category;

                return [
                    'name' => $category !== null ? $category->name : 'Uncategorised',
                    'count' => $group->count(),
                    'monthly' => $monthly,
                    'yearly' => $yearly,
                    'share' => $share,
                    'color' => $category !== null ? $category->color : '#64748b',
                ];
            })
            ->sortByDesc('monthly');

        return view('subscriptions.export_pdf', compact(
            'user', 'subscriptions', 'activeSubs', 'baseCurrency', 'currencySymbol',
            'totalMonthly', 'totalYearly', 'activeCount', 'avgMonthly', 'categoryBreakdown'
        ));
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $settings = $user->getSettings();
        $baseCurrency = $settings->base_currency ?? 'MYR';
        $currencySymbol = $this->fx->symbol($baseCurrency);
        $filters = $this->extractIndexFilters($request);

        if ($user->isSandbox()) {
            $subscriptions = $this->sandboxIndexSubscriptions($request, $user->id, $filters);
            $categories = $this->sandboxCategories->all($user->id);

            return view(self::ROUTE_SUBSCRIPTIONS_INDEX, compact('subscriptions', 'categories', 'baseCurrency', 'currencySymbol'));
        }

        $query = Subscription::with('category')->forUser($user->id);

        if ($filters['status'] !== null) {
            $query->where('status', $filters['status']);
        }
        if ($filters['category_id'] !== null) {
            $query->where('category_id', $filters['category_id']);
        }
        if ($filters['search'] !== null) {
            $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['search']);
            $query->where('name', 'like', "%{$escapedSearch}%");
        }

        $subscriptions = $query
            ->orderBy('next_billing_date')
            ->paginate(12, ['*'], 'page', $filters['page'])
            ->appends($this->paginationQueryParams($filters));
        $categories = Category::forUser($user->id)->orderBy('name')->get();

        return view(self::ROUTE_SUBSCRIPTIONS_INDEX, compact('subscriptions', 'categories', 'baseCurrency', 'currencySymbol'));
    }

    public function create()
    {
        $categories = $this->accessibleCategories();
        $currencies = $this->currencyList();
        $brandCatalog = $this->brandIcons->catalog();
        ['baseCurrency' => $baseCurrency, 'currencySymbol' => $currencySymbol, 'fxRatesToBase' => $fxRatesToBase] = $this->formCurrencyContext();

        return view('subscriptions.create', compact(
            'categories', 'currencies', 'brandCatalog', 'baseCurrency', 'currencySymbol', 'fxRatesToBase'
        ));
    }

    public function store(StoreSubscriptionRequest $request)
    {
        $validated = $request->validated();
        $auditId = isset($validated['ai_audit_id']) ? (int) $validated['ai_audit_id'] : null;
        unset($validated['ai_audit_id']);

        $validated['user_id'] = auth()->id();
        $validated['is_trial'] = $request->boolean('is_trial');
        $validated['input_source'] = $validated['input_source'] ?? 'manual';
        $validated['amount_myr'] = $this->fx->toMyr((float) $validated['amount'], $validated['currency']);

        if (auth()->user()->isSandbox()) {
            $this->sandboxSubscriptions->create(auth()->id(), $validated);

            return redirect()->route(self::ROUTE_SUBSCRIPTIONS_INDEX)
                ->with('success', "Subscription \"{$validated['name']}\" added (sandbox session only)!");
        }

        if (Subscription::forUser(auth()->id())->count() >= self::MAX_ACCOUNT_SUBSCRIPTIONS) {
            return back()
                ->withInput()
                ->withErrors(['name' => 'Account limit reached ('.self::MAX_ACCOUNT_SUBSCRIPTIONS.' subscriptions). Remove unused entries before adding more.']);
        }

        $subscription = Subscription::create($validated);
        $this->ledger->recordEvent($subscription, auth()->user(), $validated['input_source'], $validated['start_date']);
        $this->ledger->linkAudit(auth()->id(), $auditId, $subscription->id, 'applied_new');

        return redirect()->route(self::ROUTE_SUBSCRIPTIONS_INDEX)
            ->with('success', "Subscription \"{$validated['name']}\" added!");
    }

    public function show(Subscription $subscription)
    {
        Gate::authorize('view', $subscription);
        $user = auth()->user();
        $baseCurrency = strtoupper((string) ($user->getSettings()->base_currency ?? 'MYR'));
        $currencySymbol = $this->fx->symbol($baseCurrency);

        if ($user->isSandbox()) {
            $this->sandbox->hydrateRelations($subscription);
        } else {
            $subscription->load([
                'category',
                'priceHistories' => fn ($query) => $query->latest('recorded_at')->limit(10),
                'billingEvents' => fn ($query) => $query->latest('billed_at')->limit(10),
            ]);
        }

        return view('subscriptions.show', compact('subscription', 'baseCurrency', 'currencySymbol'));
    }

    public function edit(Subscription $subscription)
    {
        Gate::authorize('update', $subscription);
        $categories = $this->accessibleCategories();
        $currencies = $this->currencyList();
        $brandCatalog = $this->brandIcons->catalog();
        ['baseCurrency' => $baseCurrency, 'currencySymbol' => $currencySymbol, 'fxRatesToBase' => $fxRatesToBase] = $this->formCurrencyContext();

        return view('subscriptions.edit', compact(
            'subscription', 'categories', 'currencies', 'brandCatalog', 'baseCurrency', 'currencySymbol', 'fxRatesToBase'
        ));
    }

    public function update(UpdateSubscriptionRequest $request, Subscription $subscription)
    {
        $validated = $request->validated();
        unset($validated['ai_audit_id']);

        $oldAmount = (float) $subscription->amount;
        $oldCurrency = (string) $subscription->currency;

        $validated['is_trial'] = $request->boolean('is_trial');
        $validated['amount_myr'] = $this->fx->toMyr((float) $validated['amount'], $validated['currency']);

        if (auth()->user()->isSandbox()) {
            $this->sandboxSubscriptions->update(auth()->id(), $subscription, $validated);

            return redirect()->route(self::ROUTE_SUBSCRIPTIONS_INDEX)
                ->with('success', "Subscription \"{$validated['name']}\" updated (sandbox session only)!");
        }

        $subscription->update($validated);
        $this->ledger->recordPriceChangeIfChanged(
            $subscription,
            $oldAmount,
            $oldCurrency,
            (float) $validated['amount'],
            (string) $validated['currency'],
            'manual_edit'
        );

        return redirect()->route(self::ROUTE_SUBSCRIPTIONS_INDEX)
            ->with('success', "Subscription \"{$subscription->name}\" updated!");
    }

    public function renew(Subscription $subscription)
    {
        Gate::authorize('update', $subscription);

        if (auth()->user()->isSandbox()) {
            $this->sandboxSubscriptions->advanceCycle(auth()->id(), $subscription);

            return back()->with('success', "Renewal cycle advanced for \"{$subscription->name}\" (sandbox session only)!");
        }

        $billedDate = $subscription->next_billing_date?->toDateString() ?? now()->toDateString();
        $subscription->advanceBillingCycle();
        $this->ledger->recordEvent($subscription, auth()->user(), 'auto_rollover', $billedDate);

        return back()->with('success', "Billing cycle advanced for \"{$subscription->name}\"! Next billing date is {$subscription->next_billing_date?->format('M d, Y')}.");
    }

    public function destroy(Subscription $subscription)
    {
        Gate::authorize('delete', $subscription);
        $name = $subscription->name;

        if (auth()->user()->isSandbox()) {
            $this->sandboxSubscriptions->delete(auth()->id(), $subscription);

            return redirect()->route(self::ROUTE_SUBSCRIPTIONS_INDEX)
                ->with('success', "Subscription \"{$name}\" deleted (sandbox session only).");
        }

        $subscription->delete();

        return redirect()->route(self::ROUTE_SUBSCRIPTIONS_INDEX)
            ->with('success', "Subscription \"{$name}\" deleted.");
    }

    // -------------------------------------------------------------------------

    /** Get categories accessible to current user (session or DB) */
    private function accessibleCategories()
    {
        return auth()->user()->isSandbox()
            ? $this->sandboxCategories->all(auth()->id())
            : Category::forUser(auth()->id())->orderBy('name')->get();
    }

    /**
     * Extract and bound index query parameters to prevent LIKE-scan and high-offset pagination DoS.
     *
     * @return array{status: ?string, category_id: ?int, search: ?string, page: int}
     */
    private function extractIndexFilters(Request $request): array
    {
        $rawStatus = strtolower(trim($request->string('status')->toString()));
        $status = in_array($rawStatus, self::ALLOWED_STATUS_FILTERS, true) ? $rawStatus : null;

        $rawCategoryId = $request->integer('category_id');
        $categoryId = $rawCategoryId > 0 ? $rawCategoryId : null;

        $rawSearch = trim($request->string('search')->toString());
        $search = $rawSearch !== '' ? mb_substr($rawSearch, 0, self::MAX_SEARCH_LENGTH) : null;

        $page = max(1, min(self::MAX_INDEX_PAGE, (int) $request->query('page', 1)));

        return [
            'status' => $status,
            'category_id' => $categoryId,
            'search' => $search,
            'page' => $page,
        ];
    }

    /**
     * @param  array{status: ?string, category_id: ?int, search: ?string, page: int}  $filters
     * @return array<string, int|string>
     */
    private function paginationQueryParams(array $filters): array
    {
        return array_filter([
            'status' => $filters['status'],
            'category_id' => $filters['category_id'],
            'search' => $filters['search'],
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Filter and paginate in-session sandbox subscriptions.
     *
     * @param  array{status: ?string, category_id: ?int, search: ?string, page: int}  $filters
     */
    private function sandboxIndexSubscriptions(Request $request, int $userId, array $filters): LengthAwarePaginator
    {
        $filtered = $this->sandboxSubscriptions->all($userId);

        if ($filters['status'] !== null) {
            $statusFilter = $filters['status'];
            $filtered = $filtered->filter(fn (Subscription $sub): bool => $sub->status === $statusFilter);
        }
        if ($filters['category_id'] !== null) {
            $categoryFilter = $filters['category_id'];
            $filtered = $filtered->filter(fn (Subscription $sub): bool => (int) $sub->category_id === $categoryFilter);
        }
        if ($filters['search'] !== null) {
            $needle = strtolower($filters['search']);
            $filtered = $filtered->filter(fn (Subscription $sub): bool => str_contains(strtolower($sub->name), $needle));
        }

        $sorted = $filtered->sortBy('next_billing_date')->values();
        $page = $filters['page'];
        $perPage = 12;

        return (new LengthAwarePaginator(
            $sorted->forPage($page, $perPage)->values(),
            $sorted->count(),
            $perPage,
            $page,
            ['path' => $request->url()]
        ))->appends($this->paginationQueryParams($filters));
    }

    /** Supported currencies for the dropdown */
    private function currencyList(): array
    {
        return CurrencyCatalog::all();
    }

    /**
     * Build user preferred currency metadata and live conversion multipliers for the subscription form.
     *
     * @return array{baseCurrency: string, currencySymbol: string, fxRatesToBase: array<string, float>}
     */
    private function formCurrencyContext(): array
    {
        $baseCurrency = strtoupper((string) (auth()->user()?->getSettings()->base_currency ?? 'MYR'));
        $currencySymbol = $this->fx->symbol($baseCurrency);
        $fxRatesToBase = [];

        foreach (array_keys(CurrencyCatalog::all()) as $code) {
            $fxRatesToBase[$code] = $this->fx->rate($code, $baseCurrency);
        }

        return compact('baseCurrency', 'currencySymbol', 'fxRatesToBase');
    }
}
