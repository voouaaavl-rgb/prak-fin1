<?php

namespace Tests\Feature\Admin;

use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Foundation\Testing\RefreshDatabase; // RefreshDatabase — пересоздаёт тестовую базу и откатывает изменения после каждого теста
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use PHPUnit\Framework\Attributes\TestDox; // TestDox — атрибут с понятным описанием теста
use Tests\TestCase; // TestCase — базовый класс тестов проекта

/** Тесты отчётов. */
class ReportsTest extends TestCase
{
    use RefreshDatabase; // трейты: RefreshDatabase — чистая база для каждого теста

    /** Перед каждым тестом: заполнение тестовой базы демонстрационными данными. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** Демонстрационный администратор. */
    private function admin(): User
    {
        return User::where('email', 'admin@ecocity.wsk')->firstOrFail();
    }

    /** Тест: Сводный отчёт считается агрегирующими запросами и показывает показатели по направлениям */
    #[TestDox('Сводный отчёт считается агрегирующими запросами и показывает показатели по направлениям')]
    public function test_summary(): void
    {
        DB::enableQueryLog();
        $response = $this->actingAs($this->admin())->get('/reports');
        $queries = collect(DB::getQueryLog())->pluck('query');

        $response->assertOk()->assertSee('Очистка берегов водоёмов');
        $this->assertTrue($queries->contains(fn ($q) => str_contains($q, 'group by')));
        $this->assertLessThan(20, $queries->count());

        $rivers = collect($response->viewData('summary'))->firstWhere('direction', 'Очистка берегов водоёмов');
        // мероприятие 2 (открыто, Эко-десант 8/15) и 5 (завершено, 12/25)
        $this->assertSame(1, $rivers->statuses['open']);
        $this->assertSame(1, $rivers->statuses['completed']);
        $this->assertSame(2, $rivers->teams);
        $this->assertSame(12, $rivers->participants); // 8 (Эко-десант) + 4 (снимок патруля), без повторов
        $this->assertEqualsWithDelta((8 / 15 + 12 / 25) / 2 * 100, $rivers->fill, 0.1);
        $this->assertEqualsWithDelta(10 / 12 * 100, $rivers->attendance, 0.1);
    }

    /** Тест: Топ-10 волонтёров по посещённым мероприятиям */
    #[TestDox('Топ-10 волонтёров по посещённым мероприятиям')]
    public function test_top_volunteers(): void
    {
        $top = $this->actingAs($this->admin())->get('/reports')->viewData('top');

        $this->assertCount(10, $top);
        $this->assertSame(1, (int) $top->first()->visited);
        $this->assertNotContains('user19@ecocity.wsk', $top->pluck('email')); // отсутствовал
    }

    /** Тест: Отчёт по мероприятию и CSV: BOM, «;», русские заголовки */
    #[TestDox('Отчёт по мероприятию и CSV: BOM, «;», русские заголовки')]
    public function test_event_report_csv(): void
    {
        $this->actingAs($this->admin())->get('/reports/events/5')->assertOk()->assertSee('Присутствовал')->assertSee('Отсутствовал');

        $response = $this->actingAs($this->admin())->get('/reports/events/5.csv');
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Команда;Участник;Email;Телефон;Присутствие', $csv);
        $this->assertSame(10, substr_count($csv, ';Присутствовал'));
        $this->assertSame(2, substr_count($csv, ';Отсутствовал'));
    }

    /** Тест: Отчёты доступны только администратору */
    #[TestDox('Отчёты доступны только администратору')]
    public function test_reports_admin_only(): void
    {
        $user = User::where('email', 'user01@ecocity.wsk')->first();
        $this->actingAs($user)->get('/reports')->assertForbidden();
        $this->actingAs($user)->get('/reports/events/5')->assertForbidden();
        $this->actingAs($user)->get('/reports/events/5.csv')->assertForbidden();
    }
}
