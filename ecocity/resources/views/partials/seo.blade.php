{{-- Open Graph и canonical для публичных страниц --}}
@php
    $canonical = $canonical ?? url()->current();
    $ogTitle = $ogTitle ?? trim(View::yieldContent('title', 'EcoCity'));
    $ogDescription = $ogDescription ?? trim(View::yieldContent('description', 'EcoCity'));
    $ogImage = $ogImage ?? asset('images/hero.jpg');
@endphp
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:type" content="{{ $ogType ?? 'website' }}">
<meta property="og:site_name" content="EcoCity">
<meta property="og:locale" content="ru_RU">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $ogDescription }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:url" content="{{ $canonical }}">
