<?php

namespace App\Http\Controllers;

use App\Models\Event; // Event — модель мероприятия, таблица events
use Illuminate\Http\Response; // Response — HTTP-ответ
use Illuminate\Support\Carbon; // Carbon — дата и время
use Illuminate\Support\Facades\Route; // Route — фасад для объявления маршрутов

/** Служебные файлы для поисковых систем. */
class SeoController extends Controller
{
    /** Закрытые разделы, которые не индексируются */
    private const PRIVATE_PATHS = [
        '/profile', '/teams', '/invite/', '/notifications', '/users', '/applications',
        '/reports', '/audit', '/events/new', '/login', '/register', '/volunteer/thanks',
    ];

    /** Карта сайта sitemap.xml с публичными страницами и мероприятиями. */
    public function sitemap(): Response
    {
        $events = Event::published()->orderBy('id')->get(['id', 'updated_at']);
        $latest = $events->max('updated_at') ?? now();

        $pages = [
            ['loc' => route('home'), 'lastmod' => $latest],
            ['loc' => route('about'), 'lastmod' => $this->viewModified('pages/about')],
            ['loc' => route('events.index'), 'lastmod' => $latest],
        ];
        if (Route::has('volunteer')) {
            $pages[] = ['loc' => route('volunteer'), 'lastmod' => $this->viewModified('volunteer/create')];
        }

        foreach ($events as $event) {
            $pages[] = ['loc' => route('events.show', $event), 'lastmod' => $event->updated_at];
        }

        return response()
            ->view('seo.sitemap', ['pages' => $pages])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** Файл robots.txt. */
    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        foreach (self::PRIVATE_PATHS as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** Дата изменения файла шаблона — используется как lastmod в карте сайта. */
    private function viewModified(string $view): Carbon
    {
        $path = resource_path('views/'.$view.'.blade.php');

        return is_file($path) ? Carbon::createFromTimestamp(filemtime($path)) : now();
    }
}
