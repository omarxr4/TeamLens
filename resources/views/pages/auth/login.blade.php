@extends('layouts.auth.split')

@section('content')
    <div class="flex flex-col gap-7">
        <div class="flex flex-col gap-2">
            <p class="text-sm font-semibold text-blue-600">{{ __('Welcome back') }}</p>
            <x-auth-header :title="__('Log in to your account')" :description="__('Enter your email and password to continue')" />
        </div>

        <x-auth-session-status class="text-center" :status="session('status')" />

        @if ($teamInvitation)
            <x-team-invitation-alert :invitation="$teamInvitation" :action="__('Log in')" />
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="name@example.com"
                dir="ltr"
            />

            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute top-0 text-sm end-0" :href="route('password.request')" wire:navigate>
                        {{ __('Forgot your password?') }}
                    </flux:link>
                @endif
            </div>

            <flux:checkbox name="remember" :label="__('Remember me')" :checked="old('remember')" />

            <flux:button variant="primary" type="submit" class="h-11 w-full rounded-xl" data-test="login-button">
                {{ __('Log in') }}
            </flux:button>
        </form>

        <div class="text-center text-sm text-slate-500">
            <span>{{ __('Don\'t have an account?') }}</span>
            <flux:link
                :href="$teamInvitation ? route('register', ['invitation' => $teamInvitation['code']]) : route('register')"
                data-test="register-link"
                wire:navigate
                class="font-semibold text-slate-950"
            >
                {{ __('Sign up') }}
            </flux:link>
        </div>
    </div>
@endsection
