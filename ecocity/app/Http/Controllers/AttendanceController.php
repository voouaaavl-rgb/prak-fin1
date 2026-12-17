<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AttendanceController extends Controller
{
    public function update(Request $request, Event $event, AttendanceService $service): RedirectResponse
    {
        Gate::authorize('admin');

        $data = $request->validate([
            'attended' => ['nullable', 'array'],
            'attended.*' => ['integer'],
        ]);

        $service->save($event, $data['attended'] ?? [], $request->user());

        return redirect()->route('events.show', $event)->with('success', 'Отметки присутствия сохранены.');
    }
}
