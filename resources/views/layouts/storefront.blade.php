<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f04400">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Vefiri | Shop quality products with nationwide delivery')</title>
    <meta name="description" content="@yield('description', 'Shop millions of products at affordable prices with nationwide delivery in Nigeria, buyer protection and easy returns.')">
    <meta name="application-name" content="Vefiri">

    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:site_name" content="Vefiri">
    <meta property="og:title" content="@yield('title', 'Vefiri | Shop quality products with nationwide delivery')">
    <meta property="og:description" content="@yield('description', 'Shop millions of products at affordable prices with nationwide delivery in Nigeria.')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'Vefiri | Shop quality products with nationwide delivery')">
    <meta name="twitter:description" content="@yield('description', 'Shop millions of products at affordable prices with nationwide delivery in Nigeria.')">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="min-h-screen bg-surface text-ink"
    data-authenticated="{{ auth()->check() ? 'true' : 'false' }}"
    data-cart-url="{{ route('cart.index') }}"
    data-cart-items-url="{{ route('cart.items.store') }}"
    data-favourites-url="{{ route('favourites.index') }}"
>
    <a
        href="#main-content"
        class="sr-only z-[120] rounded-full bg-ink px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
    >
        Skip to main content
    </a>

    <x-navigation.top-bar />
    <x-navigation.header
        :search-category-links="$searchCategoryLinks"
        :search-suggestions="$searchSuggestions"
        :search-value="request('q', '')"
        :selected-category="$selectedCategory ?? request('category', 'All categories')"
    />
    <x-navigation.category-nav
        :nav-links="$navLinks"
        :menu-categories="$menuCategories"
    />

    <main id="main-content">
        @yield('content')
    </main>

    <x-navigation.footer
        :columns="$footerColumns"
        :payment-methods="$paymentMethods"
    />

    <x-navigation.mobile-menu :menu-categories="$menuCategories" />
    <x-auth.modal />
    <x-product-photo-inquiry-modal />
    <x-cart.drawer />

    @if (session('toast'))
        <span data-server-toast="{{ session('toast') }}" class="hidden"></span>
    @endif

    <div
        data-toast-container
        role="status"
        aria-live="polite"
        aria-atomic="false"
        class="pointer-events-none fixed inset-x-4 top-20 z-[100] flex flex-col items-end gap-2 sm:left-auto sm:w-96"
    ></div>

    <button
        type="button"
        data-back-to-top
        aria-label="Back to top"
        class="fixed bottom-4 left-4 z-30 hidden size-10 items-center justify-center rounded-full bg-gradient-to-r from-brand-600 to-[#ff8a00] text-white shadow-[0_6px_18px_-8px_rgba(240,68,0,0.8)] transition hover:-translate-y-0.5 hover:brightness-105 sm:size-11"
    >
        <x-ui.icon name="chevron-up" class="size-5" />
    </button>

<script src="//code.jivosite.com/widget/c8ze2HijnI" async></script>
</body>
</html>
