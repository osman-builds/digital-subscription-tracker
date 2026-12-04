@extends('settings.layout')

@section('settings_content')
<div class="space-y-5">

    {{-- 1. Change Password --}}
    <div class="ss-card overflow-hidden">
        <div class="ss-card-header">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/12 text-amber-600 dark:text-amber-400">
                    <i class="bi bi-shield-lock-fill text-lg"></i>
                </span>
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Change Password</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Updating your password automatically signs out other active devices.</p>
                </div>
            </div>
        </div>
        <div class="p-5">
            @if($user->isSandbox())
                <div class="mb-4 rounded-xl border border-sky-500/30 bg-sky-500/10 px-4 py-3 text-xs font-medium text-sky-800 dark:text-sky-300">
                    <i class="bi bi-info-circle-fill mr-1.5"></i>Password changes are disabled in demo mode. Create a free account to manage your own credentials.
                </div>
            @endif

            <form action="{{ route('settings.password') }}" method="POST" class="space-y-4">
                @csrf @method('PATCH')
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="current_password" class="ss-label">Current Password</label>
                        <input type="password" id="current_password" name="current_password" placeholder="Enter your current password"
                               {{ $user->isSandbox() ? 'disabled' : '' }}
                               class="ss-input @error('current_password') ss-input-invalid @enderror">
                        @error('current_password')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="new_password" class="ss-label">New Password</label>
                        <input type="password" id="new_password" name="password" placeholder="Min 8 characters (mixed case + number)"
                               {{ $user->isSandbox() ? 'disabled' : '' }}
                               class="ss-input @error('password') ss-input-invalid @enderror">
                        @error('password')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="ss-label">Confirm New Password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Repeat new password"
                               {{ $user->isSandbox() ? 'disabled' : '' }}
                               class="ss-input">
                    </div>
                </div>
                <button type="submit" {{ $user->isSandbox() ? 'disabled' : '' }} class="ss-btn ss-btn-primary px-5">
                    <i class="bi bi-key"></i><span>Update Password</span>
                </button>
            </form>
        </div>
    </div>

    {{-- 2. Two-Factor Auth --}}
    <div class="ss-card flex items-start gap-3 bg-slate-50/80 p-5 dark:bg-slate-900/40">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-200/80 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
            <i class="bi bi-phone text-lg"></i>
        </span>
        <div>
            <div class="mb-1 flex flex-wrap items-center gap-2">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Two-Factor Authentication (2FA)</h3>
                <span class="ss-badge border border-slate-300 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Coming Soon</span>
            </div>
            <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                Authenticator app verification (Google Authenticator, Microsoft Authenticator, 1Password) is planned for an upcoming release.
            </p>
        </div>
    </div>
</div>
@endsection
