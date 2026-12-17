<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Models\Event;
use App\Services\EventQueryService;
use App\Services\HomeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(Request $request, EventQueryService $events, HomeService $home): View
    {
        return view('pages.home', [
            'cta' => $home->callToAction($request->user()),
            'upcoming' => $events->upcomingForHome(),
        ]);
    }

    public function about(): View
    {
        $directions = Direction::query()
            ->withCount(['events as published_events_count' => fn ($q) => $q->whereIn('status', Event::publicStatuses())])
            ->orderBy('sort')
            ->get();

        return view('pages.about', ['directions' => $directions]);
    }
}
