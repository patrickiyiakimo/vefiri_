@extends('layouts.auth')

@section('title', 'Create administrator account | Vefiri')
@section('description', 'Create the first Vefiri administrator account to access the admin dashboard.')

@section('content')
    <div class="rounded-3xl border border-black/[0.04] bg-white p-6 shadow-card sm:p-8">
        <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
            <x-ui.icon name="shield" class="size-5" />
        </span>

        <h1 class="mt-5 text-2xl font-black tracking-tight text-ink">Create the first administrator</h1>
        <p class="mt-1.5 text-xs leading-5 text-muted">
            The first account created here becomes the Vefiri administrator. This one-time setup is only available while no administrator exists.
        </p>

        <div class="mt-4 flex items-start gap-2 rounded-xl bg-[#fff7e6] px-3 py-2.5 text-2xs leading-5 text-[#8a5a00]">
            <x-ui.icon name="lock" class="mt-0.5 size-3.5 shrink-0" />
            Creating an account from the shop sign-up page only creates a customer account, never an administrator.
        </div>

        <div class="mt-6">
            <x-auth.register-form
                prefix="admin-register"
                context="page"
                :action="route('admin.register.store')"
                submit-label="Create administrator account"
                :login-url="route('admin.login')"
            />
        </div>
    </div>
@endsection
