{{-- Страница ошибки 404 «Страница не найдена». --}}
@include('errors.page', [
    'code' => 404,
    'heading' => 'Страница не найдена',
    'text' => ($exception->getMessage() !== '' && ! str_contains($exception->getMessage(), 'No query results') && ! str_contains($exception->getMessage(), 'could not be found')) ? $exception->getMessage() : 'Такой страницы нет или она ещё не опубликована. Проверьте адрес или вернитесь на главную.',
    'icon' => 'tree',
])
