<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Exceptions\NotEnoughSeatsException; // NotEnoughSeatsException — мест не хватает — капитану предлагается встать в лист ожидания
use App\Http\Requests\Events\ExcludeRegistrationRequest; // ExcludeRegistrationRequest — проверка формы исключения команды (обязательна причина)
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\Registration; // Registration — модель регистрации команды на мероприятие, таблица registrations
use App\Services\EventRegistrationService; // EventRegistrationService — регистрация команд на мероприятия
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\Support\Facades\Gate; // Gate — проверка прав доступа (политики)

/** Регистрация команд на мероприятия и лист ожидания. */
class RegistrationController extends Controller
{
    /** Капитан регистрирует команду; если мест не хватает — предлагается лист ожидания. */
    public function store(Request $request, Event $event, EventRegistrationService $service): RedirectResponse
    {
        Gate::authorize('register', $event);

        try {
            $registration = $service->register($event, $request->user());
        } catch (NotEnoughSeatsException $e) {
            // регистрация не подтверждена; лист ожидания — отдельным действием
            return redirect()->route('events.show', $event)
                ->with('warning', $e->getMessage())
                ->with('offer_waitlist', true);
        }

        return redirect()->route('events.show', $event)
            ->with('success', __('messages.registration_created', ['team' => $registration->team->name]));
    }

    /** Записывает команду в лист ожидания и показывает её позицию. */
    public function waitlist(Request $request, Event $event, EventRegistrationService $service): RedirectResponse
    {
        Gate::authorize('register', $event);

        $registration = $service->joinWaitlist($event, $request->user());
        $queue = Registration::where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->orderBy('waitlisted_at')
            ->orderBy('id')
            ->pluck('id');
        $position = $queue->search($registration->id) + 1;

        return redirect()->route('events.show', $event)->with('success', __('messages.registration_waitlisted', [
            'team' => $registration->team->name,
            'position' => $position,
        ]));
    }

    /** Капитан отменяет регистрацию (только пока регистрация открыта). */
    public function destroy(Request $request, Registration $registration, EventRegistrationService $service): RedirectResponse
    {
        Gate::authorize('cancel', $registration);

        $service->cancel($registration, $request->user());

        return redirect()->route('events.show', $registration->event_id)->with('success', __('messages.registration_cancelled'));
    }

    /** Администратор исключает команду с мероприятия с указанием причины. */
    public function exclude(ExcludeRegistrationRequest $request, Registration $registration, EventRegistrationService $service): RedirectResponse
    {
        $service->exclude($registration, $request->user(), $request->validated('reason'));

        return redirect()->route('events.show', $registration->event_id)
            ->with('success', __('messages.registration_excluded', ['team' => $registration->team->name]));
    }
}
