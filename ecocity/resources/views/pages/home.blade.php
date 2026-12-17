{{-- Главная страница: баннер, миссия, направления, ближайшие мероприятия, статистика. --}}
@extends('layouts.app')

@section('title', 'Чистый город начинается с тебя')
@section('description', 'EcoCity объединяет волонтёров для уборки парков, скверов, улиц и берегов водоёмов. Присоединяйтесь к экологическим мероприятиям в составе команды.')
@section('seo')
    @include('partials.seo', ['canonical' => route('home')])
@endsection

@section('content')
    <section class="hero" aria-labelledby="hero-title">
        <div class="container">
            <span class="eyebrow">Чистый город · Зелёное будущее</span>
            <h1 id="hero-title">Сделаем наш город чище вместе</h1>
            <p>EcoCity объединяет неравнодушных жителей, которые хотят видеть свой город чистым и зелёным. Присоединяйтесь к уборке парков, скверов и берегов — каждый час вашего времени делает городскую среду лучше.</p>
            <div class="btn-row">
                <a class="btn btn-sun" href="{{ $cta['url'] }}">{{ $cta['label'] }}</a>
                <a class="btn btn-light" href="{{ route('events.index') }}">Смотреть мероприятия</a>
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="mission-title">
        <div class="container split">
            <div>
                <h2 id="mission-title">Наша миссия</h2>
                <p>Мы строим сообщество людей, которым не всё равно, каким будет их город. Наша миссия — сделать заботу об окружающей среде ежедневной привычкой каждого жителя, а участие в экологических инициативах — простым и доступным.</p>
                <h3>Цели компании</h3>
                <ol class="goal-list">
                    <li>Регулярно очищать от мусора парки, скверы, улицы и берега водоёмов.</li>
                    <li>Вовлекать в экологические инициативы жителей всех возрастов.</li>
                    <li>Увеличивать количество зелёных насаждений в городе.</li>
                    <li>Формировать культуру раздельного сбора отходов.</li>
                </ol>
            </div>
            <img src="{{ asset('images/about-team.jpg') }}" alt="Команда волонтёров EcoCity с мешками собранного мусора" width="1200" height="800" loading="lazy">
        </div>
    </section>

    <section class="section section-mint" aria-labelledby="benefits-title">
        <div class="container">
            <div class="section-head">
                <h2 id="benefits-title">Почему стоит присоединиться</h2>
                <p>Участие в экологических мероприятиях — это польза для города и для вас.</p>
            </div>
            <div class="grid grid-3">
                @foreach ([
                    ['check', 'Реальный результат', 'Уже после первого субботника вы увидите, как меняется любимое место в городе.'],
                    ['team', 'Новые друзья', 'Работайте в команде единомышленников и знакомьтесь с людьми, которые разделяют ваши интересы.'],
                    ['calendar', 'Гибкий график', 'Выбирайте мероприятия в будни или выходные, утром или вечером.'],
                    ['sun', 'Опыт и сертификаты', 'Получайте сертификат волонтёра и подтверждённые волонтёрские часы.'],
                    ['trash-bag', 'Всё необходимое на месте', 'Перчатки, мешки, инвентарь и инструктаж по безопасности — на месте.'],
                    ['heart', 'Забота о будущем', 'Вы делаете город лучше для себя, своих близких и будущих поколений.'],
                ] as [$icon, $title, $text])
                    <div class="card feature">
                        <span class="icon-bubble"><img src="{{ asset('icons/'.$icon.'.svg') }}" alt="" width="48" height="48"></span>
                        <div>
                            <h3>{{ $title }}</h3>
                            <p>{{ $text }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="upcoming-title">
        <div class="container">
            <div class="section-head">
                <h2 id="upcoming-title">Ближайшие мероприятия</h2>
                <p>Выберите мероприятие и примите участие вместе с командой EcoCity.</p>
            </div>
            @if ($upcoming->isEmpty())
                <p class="empty">Скоро здесь появятся новые мероприятия. Следите за обновлениями!</p>
            @else
                <div class="grid grid-3">
                    @foreach ($upcoming as $event)
                        @include('partials.event-card', ['event' => $event])
                    @endforeach
                </div>
            @endif
            <p class="section-foot"><a class="btn btn-outline" href="{{ route('events.index') }}">Все экологические мероприятия</a></p>
        </div>
    </section>

    <x-stats />

    @guest
        <section class="section" aria-labelledby="cta-title">
            <div class="container">
                <div class="cta">
                    <div class="cta-body">
                        <h2 id="cta-title">Готовы изменить свой город к лучшему?</h2>
                        <p>Заполните короткую заявку, создайте команду или присоединитесь к существующей — и уже в эти выходные выходите на первый субботник.</p>
                        <a class="btn btn-sun" href="{{ Route::has('volunteer') ? route('volunteer') : route('register') }}">Подать заявку</a>
                    </div>
                </div>
            </div>
        </section>
    @endguest
@endsection
