<?php

namespace App\Http\Controllers;

use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Http\Requests\VolunteerApplicationRequest;
use App\Models\Direction;
use App\Services\VolunteerApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VolunteerController extends Controller
{
    public function create(): View
    {
        return view('volunteer.create', [
            'directions' => Direction::orderBy('sort')->pluck('name', 'id'),
            'formats' => ParticipationFormat::cases(),
            'slots' => TimeSlot::cases(),
        ]);
    }

    public function store(VolunteerApplicationRequest $request, VolunteerApplicationService $service): RedirectResponse
    {
        $ip = (string) $request->ip();

        $number = $request->isBot()
            ? $service->fakeSubmit($ip)
            : $service->submit($request->applicationData(), $ip)->id;

        return redirect()->route('volunteer.thanks')->with('application_number', $number);
    }

    public function thanks(Request $request): View|RedirectResponse
    {
        $number = $request->session()->get('application_number');

        if ($number === null) {
            return redirect()->route('volunteer');
        }

        return view('volunteer.thanks', ['number' => $number]);
    }
}
