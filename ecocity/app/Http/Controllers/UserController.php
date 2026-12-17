<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\BlockUserRequest;
use App\Http\Requests\Users\UserIndexRequest;
use App\Models\User;
use App\Services\UserAdminService;
use App\Support\Fmt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(UserIndexRequest $request, UserAdminService $service): View
    {
        return view('users.index', [
            'users' => $service->paginate($request->filters()),
            'filters' => $request->filters(),
        ]);
    }

    /**
     * Экспорт текущей выборки без пагинации: UTF-8 с BOM, разделитель «;».
     * Строки читаются курсором (lazy) и сразу пишутся в поток.
     */
    public function export(UserIndexRequest $request, UserAdminService $service): StreamedResponse
    {
        $query = $service->query($request->filters());

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Имя', 'Телефон', 'Email', 'Команда', 'Капитан', 'Статус', 'Причина блокировки', 'Дата регистрации'], ';', '"', '');

            foreach ($query->lazy(500) as $user) {
                fputcsv($out, [
                    $user->name,
                    Fmt::phone($user->phone),
                    $user->email,
                    $user->membership?->team->name ?? '',
                    $user->membership?->is_captain ? 'да' : '',
                    $user->is_blocked ? 'Заблокирован' : 'Активен',
                    $user->blocked_reason ?? '',
                    Fmt::dt($user->created_at),
                ], ';', '"', '');
            }
            fclose($out);
        }, 'users-'.now(config('ecocity.display_timezone'))->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function block(BlockUserRequest $request, User $user, UserAdminService $service): RedirectResponse
    {
        $service->block($user, $request->user(), $request->validated('reason'));

        return back()->with('success', __('messages.user_blocked_done', ['user' => $user->name]));
    }

    public function unblock(Request $request, User $user, UserAdminService $service): RedirectResponse
    {
        Gate::authorize('admin');

        $service->unblock($user, $request->user());

        return back()->with('success', __('messages.user_unblocked_done', ['user' => $user->name]));
    }
}
