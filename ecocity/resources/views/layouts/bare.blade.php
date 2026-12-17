{{-- Упрощённый макет без меню (страницы ошибок). --}}
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EcoCity') — EcoCity</title>
    <meta name="description" content="@yield('description', 'EcoCity')">
    <meta name="robots" content="noindex">
    <link rel="icon" href="/images/ecocity-emblem.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<a class="skip-link" href="#main">Перейти к содержимому</a>
<header class="site-header">
    <div class="container">
        <a class="logo" href="/"><img src="/images/ecocity-logo.svg" alt="EcoCity — на главную" width="150" height="40"></a>
    </div>
</header>
<main id="main" tabindex="-1">
    @yield('content')
</main>
<footer class="site-footer">
    <div class="container footer-bottom">
        <span>© {{ date('Y') }} EcoCity. Все права защищены.</span>
    </div>
</footer>
</body>
</html>
