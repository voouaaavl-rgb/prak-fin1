{{-- Основной макет сайта: <head> с SEO-тегами, шапка с меню, флеш-сообщения, контент, подвал. --}}
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EcoCity') — EcoCity</title>
    <meta name="description" content="@yield('description', 'EcoCity — экологические мероприятия и волонтёрские команды: уборка парков, берегов и улиц, озеленение города.')">
    @yield('seo')
    <link rel="icon" href="{{ asset('images/ecocity-emblem.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Перейти к содержимому</a>

@include('partials.header')

<main id="main" tabindex="-1">
    @include('partials.flash')
    @yield('content')
</main>

@include('partials.footer')
</body>
</html>
