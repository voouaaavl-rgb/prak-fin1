<?php

namespace App\Http\Controllers;

use App\Enums\VolunteerApplicationStatus; // VolunteerApplicationStatus — статусы заявки волонтёра с сайта: на рассмотрении, одобрена, отклонена
use App\Http\Requests\ApplicationIndexRequest; // ApplicationIndexRequest — проверка параметров фильтра списка заявок волонтёров
use App\Http\Requests\RejectApplicationRequest; // RejectApplicationRequest — проверка формы отклонения заявки волонтёра (обязательна причина)
use App\Models\VolunteerApplication; // VolunteerApplication — модель заявки волонтёра с сайта, таблица volunteer_applications
use App\Services\VolunteerApplicationService; // VolunteerApplicationService — приём и рассмотрение заявок волонтёров
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\Support\Facades\Gate; // Gate — проверка прав доступа (политики)
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/**
 * Контроллер раздела «Заявки волонтёров» (только администратор):
 * список, просмотр, одобрение и отклонение заявок.
 */
class ApplicationController extends Controller
{
    /** Список заявок с фильтром по статусу (по умолчанию «на рассмотрении»), поиском и пагинацией. */
    public function index(ApplicationIndexRequest $request): View
    {
        Gate::authorize('viewAny', VolunteerApplication::class);

        $status = $request->status();
        $search = $request->search();

        $applications = VolunteerApplication::query()
            ->with('direction')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search, function ($q) use ($search) {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('full_name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('applications.index', [
            'applications' => $applications,
            'status' => $status,
            'search' => $search,
            'statuses' => VolunteerApplicationStatus::cases(),
        ]);
    }

    /** Карточка одной заявки. */
    public function show(VolunteerApplication $application): View
    {
        Gate::authorize('view', $application);

        return view('applications.show', [
            'application' => $application->load(['direction', 'reviewer', 'user']),
        ]);
    }

    /** Одобряет заявку: создаёт пользователя с временным паролем и, если указана команда, заявку в неё. */
    public function approve(Request $request, VolunteerApplication $application, VolunteerApplicationService $service): RedirectResponse
    {
        Gate::authorize('review', $application);

        $result = $service->approve($application, $request->user());

        $redirect = redirect()->route('applications.show', $application)
            ->with('success', 'Заявка №'.$application->id.' одобрена. Создан пользователь '.$result['user']->email.', временный пароль отправлен на почту.');

        if ($application->team_name && ! $result['teamRequested']) {
            $redirect->with('warning', 'Команда «'.$application->team_name.'» не найдена среди активных команд — заявка на вступление не создана.');
        } elseif ($result['teamRequested']) {
            $redirect->with('info', 'Создана заявка на вступление в команду «'.$result['team']->name.'», капитан получил уведомление.');
        }

        return $redirect;
    }

    /** Отклоняет заявку с указанием причины и отправляет письмо заявителю. */
    public function reject(RejectApplicationRequest $request, VolunteerApplication $application, VolunteerApplicationService $service): RedirectResponse
    {
        Gate::authorize('review', $application);

        $service->reject($application, $request->user(), $request->validated('reason'));

        return redirect()->route('applications.show', $application)
            ->with('success', 'Заявка №'.$application->id.' отклонена, заявителю отправлено письмо с причиной.');
    }
}
