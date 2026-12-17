<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest; // UpdateProfileRequest — проверка формы профиля
use App\Services\ProfileService; // ProfileService — изменение профиля пользователя
use Illuminate\Http\RedirectResponse; // RedirectResponse — ответ-перенаправление на другую страницу
use Illuminate\Http\Request; // Request — входящий HTTP-запрос (параметры, пользователь, сессия)
use Illuminate\View\View; // View — ответ в виде Blade-шаблона

/** Профиль пользователя. */
class ProfileController extends Controller
{
    /** Страница профиля. */
    public function show(Request $request, ProfileService $profiles): View
    {
        $user = $request->user()->load('membership.team');

        return view('profile.show', [
            'user' => $user,
            'membership' => $user->membership,
            'events' => $profiles->myEvents($user),
            'preferences' => $profiles->volunteerPreferences($user),
        ]);
    }

    /** Сохраняет имя, email и телефон. */
    public function update(UpdateProfileRequest $request, ProfileService $profiles): RedirectResponse
    {
        $profiles->update($request->user(), $request->validated());

        return redirect()->route('profile.show')->with('success', __('messages.profile_updated'));
    }
}
