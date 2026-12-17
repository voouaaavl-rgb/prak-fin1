<?php

// Маршруты сайта: адрес → метод контроллера. name() задаёт имя маршрута для route('...').
// middleware('auth') — только для вошедших, 'guest' — только для гостей.
// Права администратора проверяются не здесь, а в политиках (Gate::authorize в контроллерах).
// whereNumber('event') — параметр должен быть числом, иначе 404.

use App\Http\Controllers\ApplicationController; // ApplicationController — контроллер раздела «Заявки волонтёров» (только администратор): список, просмотр, одобрение и…
use App\Http\Controllers\AttendanceController; // AttendanceController — контроллер отметок присутствия участников на завершённом мероприятии
use App\Http\Controllers\AuditController; // AuditController — журнал аудита: только просмотр, записи не изменяются и не удаляются
use App\Http\Controllers\Auth\LoginController; // LoginController — вход и выход пользователя
use App\Http\Controllers\Auth\RegisterController; // RegisterController — регистрация нового пользователя на сайте
use App\Http\Controllers\EventAdminController; // EventAdminController — создание, редактирование и удаление мероприятий (только администратор)
use App\Http\Controllers\EventController; // EventController — публичные страницы мероприятий: список и карточка
use App\Http\Controllers\EventStatusController; // EventStatusController — смена статуса мероприятия администратором
use App\Http\Controllers\InviteController; // InviteController — ссылки-приглашения в команду: создание, отзыв, просмотр и принятие
use App\Http\Controllers\JoinRequestController; // JoinRequestController — заявки на вступление в команду
use App\Http\Controllers\NotificationController; // NotificationController — внутренние уведомления
use App\Http\Controllers\PageController; // PageController — статические страницы сайта
use App\Http\Controllers\PasswordController; // PasswordController — смена пароля в профиле
use App\Http\Controllers\ProfileController; // ProfileController — профиль пользователя
use App\Http\Controllers\RegistrationController; // RegistrationController — регистрация команд на мероприятия и лист ожидания
use App\Http\Controllers\ReportController; // ReportController — отчёты для администратора
use App\Http\Controllers\SeoController; // SeoController — служебные файлы для поисковых систем
use App\Http\Controllers\TeamController; // TeamController — команды: список, создание, просмотр, редактирование, выход, исключение, передача капитанства
use App\Http\Controllers\UserController; // UserController — управление пользователями (администратор)
use App\Http\Controllers\VolunteerController; // VolunteerController — публичная форма «Как стать волонтёром»
use App\Http\Middleware\ThrottleVolunteerApplications; // ThrottleVolunteerApplications — не более volunteer_form_rate_limit заявок в час с одного IP, иначе 429
use Illuminate\Support\Facades\Route; // Route — фасад для объявления маршрутов

/*
| Публичный сайт
*/
// Главная, «О компании», список и страница мероприятия
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');

// Как стать волонтёром: инструкция и предварительная заявка
Route::get('/volunteer', [VolunteerController::class, 'create'])->name('volunteer');
Route::post('/volunteer', [VolunteerController::class, 'store'])
    ->middleware(['guest', ThrottleVolunteerApplications::class])
    ->name('volunteer.store');
Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');

// SEO: динамические карта сайта и robots.txt
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

/*
| Учётные записи
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

// выход только POST-запросом; GET /logout → 405
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Профиль, смена пароля и уведомления — только для вошедших
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [PasswordController::class, 'edit'])->name('profile.password.edit');
    Route::put('/profile/password', [PasswordController::class, 'update'])->name('profile.password.update');

    // уведомления: список, «прочитать все», «прочитать одно» (id — UUID)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');
});

/*
| Команды, заявки на вступление, приглашения
*/
Route::middleware('auth')->group(function () {
    // команды: список, создание, страница, редактирование, выход, исключение, передача капитанства
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->whereNumber('team')->name('teams.show');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');
    Route::post('/teams/{team}/leave', [TeamController::class, 'leave'])->name('teams.leave');
    Route::delete('/teams/{team}/members/{member}', [TeamController::class, 'kick'])->scopeBindings()->name('teams.members.destroy');
    Route::post('/teams/{team}/captain', [TeamController::class, 'transfer'])->name('teams.captain');

    // заявки на вступление: подать, отозвать, одобрить, отклонить
    Route::post('/teams/{team}/requests', [JoinRequestController::class, 'store'])->name('join-requests.store');
    Route::delete('/requests/{joinRequest}', [JoinRequestController::class, 'destroy'])->name('join-requests.destroy');
    Route::post('/requests/{joinRequest}/approve', [JoinRequestController::class, 'approve'])->name('join-requests.approve');
    Route::post('/requests/{joinRequest}/reject', [JoinRequestController::class, 'reject'])->name('join-requests.reject');

    // приглашения: создать, отозвать, принять
    Route::post('/teams/{team}/invites', [InviteController::class, 'store'])->name('invites.store');
    Route::delete('/invites/{invite}', [InviteController::class, 'destroy'])->name('invites.destroy');
    Route::post('/invite/{token}', [InviteController::class, 'accept'])->name('invites.accept');

    // регистрация команды на мероприятие, лист ожидания, отмена, исключение администратором
    Route::post('/events/{event}/registrations', [RegistrationController::class, 'store'])->whereNumber('event')->name('registrations.store');
    Route::post('/events/{event}/waitlist', [RegistrationController::class, 'waitlist'])->whereNumber('event')->name('registrations.waitlist');
    Route::delete('/registrations/{registration}', [RegistrationController::class, 'destroy'])->name('registrations.destroy');
    Route::post('/registrations/{registration}/exclude', [RegistrationController::class, 'exclude'])->name('registrations.exclude');
});

// страница приглашения доступна и гостю
Route::get('/invite/{token}', [InviteController::class, 'show'])->name('invites.show');

/*
| Администрирование (без отдельной панели и префикса URL)
*/
Route::middleware('auth')->group(function () {
    // заявки волонтёров
    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::post('/applications/{application}/approve', [ApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('/applications/{application}/reject', [ApplicationController::class, 'reject'])->name('applications.reject');

    // мероприятия: создание, редактирование, удаление, смена статуса, присутствие
    Route::get('/events/new', [EventAdminController::class, 'create'])->name('events.create');
    Route::post('/events', [EventAdminController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventAdminController::class, 'edit'])->whereNumber('event')->name('events.edit');
    Route::put('/events/{event}', [EventAdminController::class, 'update'])->whereNumber('event')->name('events.update');
    Route::delete('/events/{event}', [EventAdminController::class, 'destroy'])->whereNumber('event')->name('events.destroy');
    Route::post('/events/{event}/status', [EventStatusController::class, 'update'])->whereNumber('event')->name('events.status');
    Route::post('/events/{event}/attendance', [AttendanceController::class, 'update'])->whereNumber('event')->name('events.attendance');

    // журнал аудита
    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

    // отчёты и выгрузка CSV
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/events/{event}', [ReportController::class, 'event'])->whereNumber('event')->name('reports.event');
    Route::get('/reports/events/{event}.csv', [ReportController::class, 'eventCsv'])->whereNumber('event')->name('reports.event.csv');

    // пользователи: список, выгрузка CSV, блокировка
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/export.csv', [UserController::class, 'export'])->name('users.export');
    Route::post('/users/{user}/block', [UserController::class, 'block'])->name('users.block');
    Route::post('/users/{user}/unblock', [UserController::class, 'unblock'])->name('users.unblock');
});
