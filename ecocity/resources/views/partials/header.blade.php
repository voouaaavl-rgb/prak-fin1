{{-- Шапка сайта с логотипом и меню (пункты зависят от роли пользователя). --}}
<header class="site-header">
    <div class="container">
        <a class="logo" href="{{ route('home') }}">
            <img src="{{ asset('images/ecocity-logo.svg') }}" alt="EcoCity — на главную" width="150" height="40">
        </a>

        {{-- Навигация для широких экранов --}}
        <nav class="nav-desktop" aria-label="Основное меню">
            @include('partials.nav-list')
        </nav>

        {{-- Мобильное меню без JavaScript: details/summary --}}
        <details class="nav-mobile">
            <summary>Меню</summary>
            <nav aria-label="Основное меню (мобильное)">
                @include('partials.nav-list')
            </nav>
        </details>
    </div>
</header>
