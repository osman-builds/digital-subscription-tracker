@extends('settings.layout')

@section('settings_content')
<div x-data="{{ $errors->userDeletion->isNotEmpty() ? 'openDisclosure' : 'disclosure' }}" class="space-y-5">

    {{-- 1. Profile & Identity --}}
    <div class="ss-card overflow-hidden">
        <div class="ss-card-header">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-500/12 text-sky-600 dark:text-sky-400">
                    <i class="bi bi-person-circle text-lg"></i>
                </span>
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Profile &amp; Identity</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Manage your personal credentials and contact email</p>
                </div>
            </div>
            @if($user->hasVerifiedEmail())
                <span class="ss-badge border border-emerald-500/30 bg-emerald-500/12 px-3 py-1 text-emerald-700 dark:text-emerald-300">
                    <i class="bi bi-patch-check-fill"></i>Email Verified
                </span>
            @else
                <span class="ss-badge border border-amber-500/30 bg-amber-500/12 px-3 py-1 text-amber-700 dark:text-amber-300">
                    <i class="bi bi-exclamation-triangle-fill"></i>Verification Pending
                </span>
            @endif
        </div>
        <div class="p-5">
            <form action="{{ route('settings.account') }}" method="POST" class="space-y-5">
                @csrf @method('PATCH')
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="account_name" class="ss-label">Full Name</label>
                        <input type="text" id="account_name" name="name" value="{{ old('name', $user->name) }}" required
                               class="ss-input @error('name') ss-input-invalid @enderror">
                        @error('name')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="account_email" class="ss-label">Email Address</label>
                        <input type="email" id="account_email" name="email" value="{{ old('email', $user->email) }}" required
                               class="ss-input @error('email') ss-input-invalid @enderror">
                        @error('email')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Changing your email requires your current password and a fresh email verification check.</p>
                    </div>
                    @if(! $user->isSandbox())
                        <div class="md:col-span-2">
                            <label for="account_current_password" class="ss-label">
                                Current Password <span class="font-normal text-slate-400">(Required only when changing email)</span>
                            </label>
                            <input type="password" id="account_current_password" name="current_password"
                                   autocomplete="current-password" placeholder="Enter your current password to confirm an email change"
                                   class="ss-input @error('current_password') ss-input-invalid @enderror">
                            @error('current_password')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
                        </div>
                    @endif
                </div>
                <button type="submit" class="ss-btn ss-btn-primary px-5">
                    <i class="bi bi-save"></i><span>Update Profile</span>
                </button>
            </form>
        </div>
    </div>

    {{-- 2. Account Overview --}}
    <div class="ss-card overflow-hidden">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                <i class="bi bi-card-checklist text-brand-600 dark:text-brand-400"></i><span>Account Overview</span>
            </h2>
        </div>
        <div class="grid gap-3 p-5 sm:grid-cols-3">
            @php
                $subCount = $user->isSandbox()
                    ? app(\App\Services\SandboxSubscriptionStore::class)->active($user->id)->count()
                    : $user->subscriptions()->where('status', 'active')->count();
                $catCount = $user->isSandbox()
                    ? app(\App\Services\SandboxCategoryStore::class)->all($user->id)->whereNotNull('user_id')->count()
                    : $user->categories()->count();
            @endphp
            <div class="rounded-xl bg-slate-50 p-3.5 dark:bg-slate-900/60">
                <div class="text-xs text-slate-500 dark:text-slate-400">Member Since</div>
                <div class="mt-0.5 text-sm font-bold text-slate-900 dark:text-white">{{ $user->created_at?->format('F Y') ?? 'Recently' }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 p-3.5 dark:bg-slate-900/60">
                <div class="text-xs text-slate-500 dark:text-slate-400">Active Subscriptions</div>
                <div class="mt-0.5 text-sm font-bold text-slate-900 dark:text-white">{{ $subCount }} tracked</div>
            </div>
            <div class="rounded-xl bg-slate-50 p-3.5 dark:bg-slate-900/60">
                <div class="text-xs text-slate-500 dark:text-slate-400">Custom Categories</div>
                <div class="mt-0.5 text-sm font-bold text-slate-900 dark:text-white">{{ $catCount }} configured</div>
            </div>
        </div>
    </div>

    {{-- 3. Danger Zone --}}
    <div class="overflow-hidden rounded-2xl border border-rose-500/30 bg-white shadow-xs dark:bg-surface-850">
        <div class="border-b border-rose-500/20 bg-rose-500/10 px-5 py-3.5">
            <h2 class="flex items-center gap-2 text-sm font-bold text-rose-600 dark:text-rose-400">
                <i class="bi bi-exclamation-octagon-fill"></i><span>Danger Zone</span>
            </h2>
            <p class="text-xs text-rose-700/80 dark:text-rose-300/80">Irreversible data purge and account termination</p>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4 p-5">
            <div class="max-w-xl">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Permanently Delete Account</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                    Once your account is deleted, all associated data — including your active subscriptions, spend history, custom categories, and personal preferences — will be permanently wiped from our database. This action cannot be reversed.
                </p>
            </div>
            <div>
                @if($user->isSandbox())
                    <button type="button" disabled title="The demo account cannot be deleted" class="ss-btn ss-btn-outline-danger">
                        <i class="bi bi-lock"></i><span>Protected Demo Account</span>
                    </button>
                @else
                    <button type="button" @click="show" class="ss-btn ss-btn-outline-danger">
                        <i class="bi bi-trash3"></i><span>Delete Account</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Delete Account Confirmation Modal --}}
    <dialog id="deleteAccountModal" x-show="open" x-cloak @keydown.escape.window="hide" open aria-modal="true" aria-labelledby="deleteAccountModalLabel"
            class="fixed inset-0 z-50 m-0 flex h-dvh max-h-none w-screen max-w-none items-center justify-center border-0 bg-transparent p-4">
        <button type="button" @click="hide" data-modal-backdrop aria-label="Close modal"
                class="fixed inset-0 h-full w-full cursor-default border-0 bg-black/75 backdrop-blur-xs"></button>
        <div class="relative z-10 w-full max-w-md rounded-2xl border border-[#e2dfd5] bg-white p-6 shadow-2xl dark:border-surface-700 dark:bg-surface-850">
            <div class="mb-4 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-rose-500/15 text-rose-600 dark:text-rose-400">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </span>
                    <h3 id="deleteAccountModalLabel" class="text-base font-bold text-rose-600 dark:text-rose-400">Delete Account</h3>
                </div>
                <button type="button" @click="hide" aria-label="Close" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <form action="{{ route('settings.delete_account') }}" method="POST" class="space-y-4">
                @csrf @method('DELETE')
                <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                    Are you sure you want to delete your account? This will <strong class="text-slate-900 dark:text-white">immediately and permanently erase all your data</strong>, including your subscriptions, expenditure history, custom categories, and settings from our database.
                </p>
                <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-3.5 py-2.5 text-xs text-amber-800 dark:text-amber-200">
                    <i class="bi bi-info-circle mr-1"></i><strong>This action cannot be undone.</strong> Please enter your password to confirm.
                </div>
                <div>
                    <label for="delete_account_password" class="ss-label">Confirm Password <span class="text-rose-500">*</span></label>
                    <input type="password" id="delete_account_password" name="password" placeholder="Enter your current password" required
                           class="ss-input @error('password', 'userDeletion') ss-input-invalid @enderror">
                    @error('password', 'userDeletion')
                        <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="hide" class="ss-btn ss-btn-secondary py-2 text-xs">Cancel</button>
                    <button type="submit" class="ss-btn ss-btn-danger py-2 text-xs">
                        <i class="bi bi-trash3"></i><span>Permanently Delete Account</span>
                    </button>
                </div>
            </form>
        </div>
    </dialog>
</div>
@endsection
