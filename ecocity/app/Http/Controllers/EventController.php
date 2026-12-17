<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Http\Requests\EventFilterRequest; // EventFilterRequest — параметры GET-фильтров списка мероприятий
use App\Models\Direction; // Direction — модель направления деятельности (озеленение, уборка парков и т. п.), таблица directions
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Services\EventQueryService; // EventQueryService — выборки мероприятий для публичных страниц: фильтры, сортировка, карточки
use App\Services\EventStatusService; // EventStatusService — жизненный цикл мероприятия
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\Support\Facades\Gate; // Gate — проверка прав доступа (политики)
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/** Публичные страницы мероприятий: список и карточка. */
class EventController extends Controller
{
    /** Список мероприятий с фильтрами, сортировкой и пагинацией. */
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

    /** Страница мероприятия: описание, места, блок участия команды и панель администратора. */
    public function show(Request $request, Event $event, EventStatusService $statuses): View
    {
        Gate::authorize('view', $event);

        $event->load([
            'direction',
            'registrations' => fn ($q) => $q->whereIn('status', RegistrationStatus::activeValues())
                ->with('team')->withCount('members')->orderBy('waitlisted_at')->orderBy('id'),
        ]);

        $active = $event->registrations;
        $user = $request->user();
        $isAdmin = (bool) $user?->isAdmin();
        $waitlist = $active->where('status', RegistrationStatus::Waitlisted)->values();

        // участие текущего пользователя: его команда и её регистрация
        $membership = $isAdmin ? null : $user?->membership()->with('team')->first();
        $teamRegistration = $membership ? $active->firstWhere('team_id', $membership->team_id) : null;

        return view('events.show', [
            'event' => $event,
            'occupied' => $event->occupiedSeats(),
            'confirmed' => $active->where('status', RegistrationStatus::Confirmed),
            'waitlist' => $waitlist,
            'participation' => [
                'membership' => $membership,
                'registration' => $teamRegistration,
                'position' => $teamRegistration ? ($waitlist->search(fn ($r) => $r->id === $teamRegistration->id) + 1) : null,
                'inSnapshot' => $teamRegistration?->status === RegistrationStatus::Confirmed
                    && $teamRegistration->members()->where('user_id', $user->id)->exists(),
                'teamSize' => $membership ? $membership->team->members()->count() : 0,
            ],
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
