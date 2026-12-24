@extends('layouts.auth')

@section('title', 'Admin sign in | Vefiri')
@section('description', 'Sign in to the Vefiri admin dashboard to manage orders, users and vendors.')

@section('content')
    <div class="rounded-3xl border border-black/[0.04] bg-white p-6 shadow-card sm:p-8">
        <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
            <x-ui.icon name="lock" class="size-5" />
        </span>

        <h1 class="mt-5 text-2xl font-black tracking-tight text-ink">Admin sign in</h1>
        <p class="mt-1.5 text-xs leading-5 text-muted">Sign in with your administrator account to access the Vefiri admin dashboard.</p>

        <div class="mt-6">
            <x-auth.login-form
                prefix="admin-login"
                context="page"
                :action="route('admin.login.store')"
                submit-label="Sign in to admin"
                :register-url="route('admin.register')"
                :show-register-link="$canClaimAdmin"
            />
        </div>

        @if ($canClaimAdmin)
            <div class="mt-4 flex items-start gap-2 rounded-xl bg-[#e7f8f2] px-3 py-2.5 text-2xs leading-5 text-choice-dark">
                <x-ui.icon name="badge-check" class="mt-0.5 size-3.5 shrink-0" />
                No administrator account exists yet.
                <a href="{{ route('admin.register') }}" class="font-bold underline">Create the first admin account</a>
                to set up the dashboard.
            </div>
        @endif
    </div>
@endsection
