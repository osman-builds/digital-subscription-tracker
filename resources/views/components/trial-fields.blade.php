@props(['subscription' => null])

@php
    $isTrial = (bool) old('is_trial', $subscription->is_trial ?? false);
    $trialEndsAt = old('trial_ends_at', isset($subscription) && $subscription->trial_ends_at ? $subscription->trial_ends_at->format('Y-m-d') : '');
    $cancellationUrl = old('cancellation_url', $subscription->cancellation_url ?? '');
@endphp

<div class="space-y-3 rounded-2xl border border-slate-200/80 bg-slate-50/80 p-4 dark:border-slate-800 dark:bg-slate-900/50">
    <label for="sub_is_trial" class="inline-flex items-center gap-2.5 text-sm font-semibold text-slate-800 dark:text-slate-200 cursor-pointer">
        <input type="checkbox" id="sub_is_trial" name="is_trial" value="1"
               class="h-4 w-4 rounded border-zinc-300 text-brand-600 focus:ring-brand-500 dark:border-surface-700 dark:bg-surface-800"
               {{ $isTrial ? 'checked' : '' }}>
        <span><i class="bi bi-gift mr-1 text-amber-500"></i>Currently on a Free Trial?</span>
    </label>

    <div id="trialEndDateWrapper" class="{{ $isTrial ? '' : 'hidden' }}">
        <label for="sub_trial_ends_at" class="ss-label">Trial Expiration Date</label>
        <input type="date" id="sub_trial_ends_at" name="trial_ends_at"
               class="ss-input py-2 @error('trial_ends_at') ss-input-invalid @enderror"
               value="{{ $trialEndsAt }}">
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">We will highlight this service so you can cancel before the trial converts to a paid subscription.</p>
        @error('trial_ends_at')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="sub_cancellation_url" class="ss-label">
            <i class="bi bi-box-arrow-up-right mr-1 text-slate-400"></i>Direct Cancellation Page URL <span class="font-normal text-slate-400">(Optional)</span>
        </label>
        <input type="url" id="sub_cancellation_url" name="cancellation_url"
               class="ss-input py-2 @error('cancellation_url') ss-input-invalid @enderror"
               value="{{ $cancellationUrl }}"
               placeholder="e.g. https://www.netflix.com/cancelplan">
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Save a direct link to the service's cancellation page for 1-click access when you decide to stop.</p>
        @error('cancellation_url')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>
</div>
