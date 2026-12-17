<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Exceptions\NotEnoughSeatsException;
use App\Http\Requests\Events\ExcludeRegistrationRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RegistrationController extends Controller
{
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

    public function destroy(Request $request, Registration $registration, EventRegistrationService $service): RedirectResponse
    {
        Gate::authorize('cancel', $registration);

        $service->cancel($registration, $request->user());

        return redirect()->route('events.show', $registration->event_id)->with('success', __('messages.registration_cancelled'));
    }

    public function exclude(ExcludeRegistrationRequest $request, Registration $registration, EventRegistrationService $service): RedirectResponse
    {
        $service->exclude($registration, $request->user(), $request->validated('reason'));

        return redirect()->route('events.show', $registration->event_id)
            ->with('success', __('messages.registration_excluded', ['team' => $registration->team->name]));
    }
}
