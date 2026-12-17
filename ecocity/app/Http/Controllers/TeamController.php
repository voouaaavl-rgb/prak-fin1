<?php

namespace App\Http\Controllers;

use App\Enums\JoinRequestStatus; // JoinRequestStatus — статусы заявки на вступление в команду: на рассмотрении, одобрена, отклонена, отозвана…
use App\Enums\RegistrationStatus; // RegistrationStatus — статусы регистрации команды на мероприятие: подтверждена, в листе ожидания, отменена…
use App\Http\Requests\Teams\TeamIndexRequest; // TeamIndexRequest — проверка фильтров списка команд
use App\Http\Requests\Teams\TeamRequest; // TeamRequest — проверка формы создания и редактирования команды
use App\Http\Requests\Teams\TransferCaptaincyRequest; // TransferCaptaincyRequest — проверка передачи капитанства: выбранный участник и текущий пароль
use App\Models\JoinRequest; // JoinRequest — модель заявки на вступление в команду, таблица join_requests
use App\Models\Team; // Team — модель команды волонтёров, таблица teams
use App\Models\TeamMember; // TeamMember — модель членства пользователя в команде, таблица team_members
use App\Services\TeamMembershipService; // TeamMembershipService — бизнес-логика команд: создание, заявки, вступление, выход, исключение, передача капитанства…
use App\Services\TeamQueryService; // TeamQueryService — выборка команд для списка: поиск, фильтры, количество участников
use App\Support\Fmt; // Fmt — форматирование для шаблонов: даты в Asia/Almaty, телефоны, обрезка текста
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\Support\Facades\Gate; // Gate — проверка прав доступа (политики)
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/** Команды: список, создание, просмотр, редактирование, выход, исключение, передача капитанства. */
class TeamController extends Controller
{
    /** Список команд с поиском и фильтрами. */
    public function index(TeamIndexRequest $request, TeamQueryService $query): View
    {
        Gate::authorize('viewAny', Team::class);

        return view('teams.index', [
            'teams' => $query->paginate($request->filters()),
            'filters' => $request->filters(),
            'maxSize' => (int) config('ecocity.max_team_size'),
        ]);
    }

    /** Форма создания команды. */
    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', Team::class);

        if ($membership = $request->user()->membership) {
            return redirect()->route('teams.show', $membership->team_id)
                ->with('error', __('messages.already_in_team', ['team' => $membership->team->name]));
        }

        return view('teams.form', ['team' => null]);
    }

    /** Создаёт команду, создатель становится капитаном. */
    public function store(TeamRequest $request, TeamMembershipService $service): RedirectResponse
    {
        $team = $service->createTeam($request->user(), $request->validated('name'), $request->validated('description'));

        return redirect()->route('teams.show', $team)->with('success', __('messages.team_created', ['team' => $team->name]));
    }

    /** Страница команды: участники, заявки, приглашения, регистрации. */
    public function show(Request $request, Team $team): View
    {
        Gate::authorize('view', $team);
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $canManage = $user->can('manage', $team);

        $team->load(['members' => fn ($q) => $q->with('user')->orderByDesc('is_captain')->orderBy('joined_at')]);

        $registrations = $team->registrations()
            ->with('event')
            ->withCount('members')
            ->when(! $isAdmin, fn ($q) => $q->whereIn('status', array_merge(RegistrationStatus::activeValues(), [])))
            ->latest('id')
            ->get();

        $myRequest = null;
        $cooldownUntil = null;
        if (! $isAdmin && $user->membership === null) {
            $myRequest = JoinRequest::where('team_id', $team->id)->where('user_id', $user->id)
                ->where('status', JoinRequestStatus::Pending->value)->first();
            $lastRejected = JoinRequest::where('team_id', $team->id)->where('user_id', $user->id)
                ->where('status', JoinRequestStatus::Rejected->value)->latest('decided_at')->first();
            $until = $lastRejected?->decided_at?->copy()->addHours((int) config('ecocity.reapply_cooldown_hours'));
            $cooldownUntil = $until?->isFuture() ? Fmt::dt($until) : null;
        }

        return view('teams.show', [
            'team' => $team,
            'captain' => $team->members->firstWhere('is_captain', true),
            'registrations' => $registrations,
            'canManage' => $canManage,
            'isAdmin' => $isAdmin,
            'isMember' => $user->isMemberOf($team),
            'myRequest' => $myRequest,
            'cooldownUntil' => $cooldownUntil,
            'pendingRequests' => $canManage
                ? $team->joinRequests()->with('user')->where('status', JoinRequestStatus::Pending->value)->oldest()->get()
                : collect(),
            'invites' => $canManage ? $team->invites()->latest()->get() : collect(),
            'history' => $isAdmin ? $team->memberships()->with('user')->orderBy('joined_at')->get() : collect(),
            'newInviteUrl' => session('invite_url'),
            'maxSize' => (int) config('ecocity.max_team_size'),
        ]);
    }

    /** Форма редактирования команды (капитан). */
    public function edit(Team $team): View
    {
        Gate::authorize('update', $team);

        return view('teams.form', ['team' => $team]);
    }

    /** Сохраняет название и описание команды. */
    public function update(TeamRequest $request, Team $team, TeamMembershipService $service): RedirectResponse
    {
        $service->updateTeam($team, $request->validated('name'), $request->validated('description'));

        return redirect()->route('teams.show', $team)->with('success', __('messages.team_updated'));
    }

    /** Выход из команды (единственный участник — команда расформировывается). */
    public function leave(Request $request, Team $team, TeamMembershipService $service): RedirectResponse
    {
        Gate::authorize('leave', $team);

        $disbanded = $service->leave($request->user());

        return redirect()->route('teams.index')->with('success', $disbanded
            ? __('messages.left_and_disbanded', ['team' => $team->name])
            : __('messages.left_team', ['team' => $team->name]));
    }

    /** Капитан исключает участника. */
    public function kick(Request $request, Team $team, TeamMember $member, TeamMembershipService $service): RedirectResponse
    {
        Gate::authorize('kick', $team);

        $service->kick($team, $member, $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('messages.member_kicked', ['user' => $member->user->name]));
    }

    /** Передача прав капитана другому участнику (с подтверждением паролем). */
    public function transfer(TransferCaptaincyRequest $request, Team $team, TeamMembershipService $service): RedirectResponse
    {
        $newCaptain = $service->transferCaptaincy($team, $request->user(), (int) $request->validated('user_id'));

        return redirect()->route('teams.show', $team)->with('success', __('messages.captain_transferred', ['user' => $newCaptain->name]));
    }
}
