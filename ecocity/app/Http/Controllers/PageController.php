<?php

namespace App\Http\Controllers;

use App\Models\Direction; // Direction — модель направления деятельности (озеленение, уборка парков и т. п.), таблица directions
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Services\EventQueryService; // EventQueryService — выборки мероприятий для публичных страниц: фильтры, сортировка, карточки
use App\Services\HomeService; // HomeService — данные для главной страницы
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/** Статические страницы сайта. */
class PageController extends Controller
{
    /** Главная страница со статистикой и ближайшими мероприятиями. */
    public function home(Request $request, EventQueryService $events, HomeService $home): View
    {
        return view('pages.home', [
            'cta' => $home->callToAction($request->user()),
            'upcoming' => $events->upcomingForHome(),
        ]);
    }

    /** Страница «О компании». */
    public function about(): View
    {
        $directions = Direction::query()
            ->withCount(['events as published_events_count' => fn ($q) => $q->whereIn('status', Event::publicStatuses())])
            ->orderBy('sort')
            ->get();

        return view('pages.about', ['directions' => $directions]);
    }
}
