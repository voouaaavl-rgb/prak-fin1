<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\EventFilterRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Services\EventQueryService;
use App\Services\EventStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(EventFilterRequest $request, EventQueryService $query): View
    {
        $user = $request->user();
        $events = $query->paginate($request->filters(), $user);

        return view('events.index', [
            'events' => $events,
            'filters' => $request->filters(),
            'directions' => Direction::orderBy('sort')->pluck('name', 'id'),
            'statuses' => collect(EventStatus::cases())
                ->filter(fn (EventStatus $s) => $user?->isAdmin() || $s->isPublic())
                ->mapWithKeys(fn (EventStatus $s) => [$s->value => $s->label()]),
            'teamRegistrations' => $user?->membership?->is_captain
                ? $query->teamRegistrations($events->items(), $user)
                : collect(),
        ]);
    }

    public function show(Request $request, Event $event, EventStatusService $statuses): View
    {
        Gate::authorize('view', $event);

        $event->load([
            'direction',
            'registrations' => fn ($q) => $q->whereIn('status', RegistrationStatus::activeValues())
                ->with('team')->withCount('members')->orderBy('waitlisted_at')->orderBy('id'),
        ]);

        $active = $event->registrations;
        $isAdmin = (bool) $request->user()?->isAdmin();

        return view('events.show', [
            'event' => $event,
            'occupied' => $event->occupiedSeats(),
            'confirmed' => $active->where('status', RegistrationStatus::Confirmed),
            'waitlist' => $active->where('status', RegistrationStatus::Waitlisted)->values(),
            'admin' => $isAdmin ? [
                'transitions' => $statuses->availableTransitions($event),
                'registrations' => $event->registrations()
                    ->with(['team', 'members.user'])
                    ->orderByRaw("FIELD(status, 'confirmed', 'waitlisted') DESC")
                    ->orderBy('waitlisted_at')
                    ->orderBy('id')
                    ->get(),
                'history' => $event->statusHistory()->with('user')->orderBy('created_at')->orderBy('id')->get(),
            ] : null,
        ]);
    }
}
