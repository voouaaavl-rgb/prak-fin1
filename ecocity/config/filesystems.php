<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Диск по умолчанию
    |--------------------------------------------------------------------------
    |
    | Диск для работы с файлами через фасад Storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Диски
    |--------------------------------------------------------------------------
    |
    | local — закрытые файлы в storage/app/private;
    | public — изображения мероприятий в storage/app/public (доступны по ссылке /storage).
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Символические ссылки
    |--------------------------------------------------------------------------
    |
    | Ссылки, которые создаёт php artisan storage:link:
    | public/storage указывает на storage/app/public.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
