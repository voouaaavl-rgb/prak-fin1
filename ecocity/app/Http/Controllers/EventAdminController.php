<?php

namespace App\Http\Controllers;

use App\Exceptions\StaleModelException;
use App\Http\Requests\Events\EventRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Services\EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventAdminController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('events.form', ['event' => null, 'directions' => $this->directions()]);
    }

    public function store(EventRequest $request, EventService $service): RedirectResponse
    {
        $event = $service->create($request->eventData(), $request->file('image'), $request->user());

        return redirect()->route('events.show', $event)->with('success', 'Мероприятие создано в статусе «Черновик».');
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('events.form', ['event' => $event, 'directions' => $this->directions()]);
    }

    public function update(EventRequest $request, Event $event, EventService $service): RedirectResponse
    {
        try {
            $service->update(
                $event,
                $request->eventData(),
                (int) $request->validated('version'),
                $request->file('image'),
                $request->boolean('remove_image'),
                $request->user(),
            );
        } catch (StaleModelException) {
            // форма показывается повторно с введёнными значениями
            return back()->withInput($request->except('image'))->with('error', __('messages.optimistic_lock'));
        }

        return redirect()->route('events.show', $event)->with('success', 'Изменения сохранены.');
    }

    public function destroy(Request $request, Event $event, EventService $service): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $service->delete($event, $request->user());

        return redirect()->route('events.index')->with('success', 'Мероприятие «'.$event->title.'» удалено.');
    }

    private function directions()
    {
        return Direction::orderBy('sort')->pluck('name', 'id');
    }
}
