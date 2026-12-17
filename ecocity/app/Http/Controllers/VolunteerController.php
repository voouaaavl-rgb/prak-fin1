<?php

namespace App\Http\Controllers;

use App\Enums\ParticipationFormat; // ParticipationFormat — формат участия в заявке волонтёра: индивидуально или в составе команды
use App\Enums\TimeSlot; // TimeSlot — удобное время участия из анкеты волонтёра (утро, день, вечер, выходные)
use App\Http\Requests\VolunteerApplicationRequest; // VolunteerApplicationRequest — предварительная заявка волонтёра с публичной формы /volunteer
use App\Models\Direction; // Direction — модель направления деятельности (озеленение, уборка парков и т. п.), таблица directions
use App\Services\VolunteerApplicationService; // VolunteerApplicationService — приём и рассмотрение заявок волонтёров
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/** Публичная форма «Как стать волонтёром». */
class VolunteerController extends Controller
{
    /** Показывает форму заявки (только гостям). */
    public function create(): View
    {
        return view('volunteer.create', [
            'directions' => Direction::orderBy('sort')->pluck('name', 'id'),
            'formats' => ParticipationFormat::cases(),
            'slots' => TimeSlot::cases(),
        ]);
    }

    /** Сохраняет заявку волонтёра. */
    public function store(VolunteerApplicationRequest $request, VolunteerApplicationService $service): RedirectResponse
    {
        $ip = (string) $request->ip();

        $number = $request->isBot()
            ? $service->fakeSubmit($ip)
            : $service->submit($request->applicationData(), $ip)->id;

        return redirect()->route('volunteer.thanks')->with('application_number', $number);
    }

    /** Страница благодарности после отправки заявки. */
    public function thanks(Request $request): View|RedirectResponse
    {
        $number = $request->session()->get('application_number');

        if ($number === null) {
            return redirect()->route('volunteer');
        }

        return view('volunteer.thanks', ['number' => $number]);
    }
}
