<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\BlockUserRequest; // BlockUserRequest — проверка формы блокировки пользователя (причина не короче 5 символов)
use App\Http\Requests\Users\UserIndexRequest; // UserIndexRequest — проверка фильтров списка пользователей
use App\Models\User; // User — модель пользователя, таблица users
use App\Services\UserAdminService; // UserAdminService — поиск, экспорт, блокировка и разблокировка пользователей
use App\Support\Fmt; // Fmt — форматирование для шаблонов: даты в Asia/Almaty, телефоны, обрезка текста
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\Support\Facades\Gate; // Gate — проверка прав доступа (политики)
use Illuminate\View\View; // View — ответ в виде Blade-шаблона
use Symfony\Component\HttpFoundation\StreamedResponse; // StreamedResponse — ответ, который отдаётся по частям (выгрузка CSV)

/** Управление пользователями (администратор). */
class UserController extends Controller
{
    /** Список пользователей с поиском, фильтрами и сортировкой. */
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

    /** Блокирует пользователя: исключает из команды и завершает его сессии. */
    public function block(BlockUserRequest $request, User $user, UserAdminService $service): RedirectResponse
    {
        $service->block($user, $request->user(), $request->validated('reason'));

        return back()->with('success', __('messages.user_blocked_done', ['user' => $user->name]));
    }

    /** Снимает блокировку. */
    public function unblock(Request $request, User $user, UserAdminService $service): RedirectResponse
    {
        Gate::authorize('admin');

        $service->unblock($user, $request->user());

        return back()->with('success', __('messages.user_unblocked_done', ['user' => $user->name]));
    }
}
