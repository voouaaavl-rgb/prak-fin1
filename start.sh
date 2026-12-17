#!/bin/sh
# Кнопка «Запуск» для Linux/macOS: сайт, планировщик и очередь одним скриптом.
# Остановка — Ctrl+C. Требуется php в PATH и выполненная установка (см. expert_readme.txt).
cd "$(dirname "$0")/ecocity" || exit 1

command -v php >/dev/null 2>&1 || { echo "[ОШИБКА] PHP не найден в PATH"; exit 1; }
[ -f .env ] && [ -f vendor/autoload.php ] || { echo "[ОШИБКА] Сначала: composer install, cp .env.example .env, php artisan key:generate, php artisan migrate:fresh --seed"; exit 1; }

php artisan schedule:work >/dev/null 2>&1 &
SCHED=$!
php artisan queue:work >/dev/null 2>&1 &
QUEUE=$!
trap 'kill $SCHED $QUEUE 2>/dev/null' EXIT INT TERM

echo "Сайт: http://127.0.0.1:8060  (остановка — Ctrl+C)"
php artisan serve --host=127.0.0.1 --port=8060
