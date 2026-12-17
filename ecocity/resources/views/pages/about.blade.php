{{-- Страница «О компании»: миссия, направления, статистика. --}}
@extends('layouts.app')

@section('title', 'О компании')
@section('description', 'EcoCity организует экологические мероприятия по уборке парков, скверов, улиц и берегов водоёмов. Миссия, принципы и направления деятельности.')
@section('seo')
    @include('partials.seo', ['canonical' => route('about'), 'ogImage' => asset('images/about-team.jpg')])
@endsection

@section('content')
    <section class="page-banner">
        <div class="container">
            <h1>О компании EcoCity</h1>
            <p class="lead">Организуем экологические мероприятия, привлекаем волонтёров и помогаем им объединяться в команды.</p>
        </div>
    </section>

    <section class="section" aria-labelledby="who-title">
        <div class="container split">
            <div>
                <h2 id="who-title">Кто мы</h2>
                <p>EcoCity — компания, которая организует экологические мероприятия по уборке городских территорий, парков, скверов и берегов рек и озёр. Мы привлекаем волонтёров, запускаем экологические инициативы и помогаем добровольцам объединяться в команды.</p>
                <p>Мы работаем вместе с городскими службами, школами, университетами и бизнесом. Каждое мероприятие готовим заранее: согласовываем территорию, обеспечиваем участников инвентарём и организуем вывоз собранных отходов.</p>
            </div>
            <img src="{{ asset('images/about-team.jpg') }}" alt="Волонтёры EcoCity после уборки парка" width="1200" height="800" loading="lazy">
        </div>
    </section>

    <section class="section section-mint" aria-labelledby="mission-title">
        <div class="container">
            <div class="section-head">
                <h2 id="mission-title">Миссия и принципы</h2>
                <p><strong>Миссия:</strong> сделать заботу о городской среде привычкой каждого жителя.</p>
            </div>
            <div class="grid grid-3">
                @foreach ([
                    ['hand-heart', 'Открытость', 'Участвовать в наших мероприятиях может любой человек старше 14 лет.'],
                    ['check', 'Безопасность', 'Каждое мероприятие начинается с инструктажа, все участники получают средства защиты.'],
                    ['recycle', 'Ответственность', 'Мы сортируем собранные отходы и отправляем их на переработку.'],
                    ['team', 'Командная работа', 'Вместе мы добиваемся большего, чем поодиночке.'],
                    ['leaf', 'Уважение к природе', 'Бережём растения, животных и водоёмы.'],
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

    <section class="section" aria-labelledby="directions-title">
        <div class="container">
            <div class="section-head">
                <h2 id="directions-title">Направления деятельности</h2>
                <p>Количество опубликованных мероприятий по каждому направлению.</p>
            </div>
            <div class="grid grid-4">
                @foreach ($directions as $direction)
                    <div class="card direction-card">
                        <span class="icon-bubble"><img src="{{ asset('icons/'.$direction->icon.'.svg') }}" alt="" width="48" height="48"></span>
                        <h3 class="mb-0">{{ $direction->name }}</h3>
                        <p class="muted mb-0">{{ $direction->description }}</p>
                        <span class="count">{{ $direction->published_events_count }}</span>
                        <span class="muted small">{{ Fmt::plural($direction->published_events_count, 'мероприятие', 'мероприятия', 'мероприятий') }}</span>
                        <a href="{{ route('events.index', ['direction' => $direction->id]) }}">Смотреть мероприятия<span class="visually-hidden"> направления «{{ $direction->name }}»</span></a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section-mint" aria-labelledby="why-title">
        <div class="container split">
            <img src="{{ asset('images/volunteer.jpg') }}" alt="Волонтёр собирает мусор на берегу" width="1200" height="800" loading="lazy">
            <div>
                <h2 id="why-title">Почему волонтёрство важно</h2>
                <p>Волонтёры — сердце EcoCity. Городские службы не всегда успевают поддерживать порядок на каждой территории, а участие жителей помогает быстро решать проблемы загрязнения.</p>
                <p>Кроме того, человек, который однажды убирал мусор в парке, уже никогда не бросит его там сам — так волонтёрство меняет отношение людей к своему городу.</p>
            </div>
        </div>
    </section>

    <x-stats heading="Наш вклад в жизнь города" />
@endsection
