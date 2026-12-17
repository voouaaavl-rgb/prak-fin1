<?php

namespace App\Http\Controllers;

use App\Http\Requests\Events\ChangeStatusRequest;
use App\Models\Event;
use App\Services\EventStatusService;
use Illuminate\Http\RedirectResponse;

class EventStatusController extends Controller
{
    public function update(ChangeStatusRequest $request, Event $event, EventStatusService $service): RedirectResponse
    {
        $event = $service->transition($event, $request->status(), $request->user(), $request->validated('comment'));

        return redirect()->route('events.show', $event)
            ->with('success', 'Статус изменён на «'.$event->status->label().'».');
    }
}
