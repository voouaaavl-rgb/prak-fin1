<?php

namespace App\Http\Controllers;

use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\ApplicationIndexRequest;
use App\Http\Requests\RejectApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\VolunteerApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ApplicationController extends Controller
{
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

    public function show(VolunteerApplication $application): View
    {
        Gate::authorize('view', $application);

        return view('applications.show', [
            'application' => $application->load(['direction', 'reviewer', 'user']),
        ]);
    }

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

    public function reject(RejectApplicationRequest $request, VolunteerApplication $application, VolunteerApplicationService $service): RedirectResponse
    {
        Gate::authorize('review', $application);

        $service->reject($application, $request->user(), $request->validated('reason'));

        return redirect()->route('applications.show', $application)
            ->with('success', 'Заявка №'.$application->id.' отклонена, заявителю отправлено письмо с причиной.');
    }
}
