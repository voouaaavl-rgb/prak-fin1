<?php

namespace Tests\Feature\Site;

use App\Models\User; // User — модель пользователя, таблица users
use Illuminate\Foundation\Testing\RefreshDatabase; // RefreshDatabase — пересоздаёт тестовую базу и откатывает изменения после каждого теста
use PHPUnit\Framework\Attributes\TestDox; // TestDox — атрибут с понятным описанием теста
use Tests\TestCase; // TestCase — базовый класс тестов проекта

/** Тесты публичных страниц. */
class PublicPagesTest extends TestCase
{
    use RefreshDatabase; // трейты: RefreshDatabase — чистая база для каждого теста

    /** Перед каждым тестом: заполнение тестовой базы демонстрационными данными. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** Тест: 4. Пользователь и гость получают 404 при открытии черновика; администратор видит его */
    #[TestDox('4. Пользователь и гость получают 404 при открытии черновика; администратор видит его')]
    public function test_draft_is_404_for_non_admin(): void
    {
        $this->get('/events/7')->assertNotFound();
        $this->actingAs(User::where('email', 'user01@ecocity.wsk')->first())->get('/events/7')->assertNotFound();
        $this->actingAs(User::where('email', 'admin@ecocity.wsk')->first())->get('/events/7')->assertOk()->assertSee('Озеленение школьного двора');
    }

    /** Тест: Публичные страницы доступны гостю, у каждой один h1 и title */
    #[TestDox('Публичные страницы доступны гостю, у каждой один h1 и title')]
    public function test_public_pages(): void
    {
        foreach (['/', '/about', '/events', '/events/1', '/volunteer', '/login', '/register'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<h1'), $url);
            $this->assertMatchesRegularExpression('/<title>[^<]+<\/title>/u', $html);
        }
    }

    /** Тест: Список мероприятий: черновики скрыты, занятые и свободные места считаются по людям */
    #[TestDox('Список мероприятий: черновики скрыты, занятые и свободные места считаются по людям')]
    public function test_events_list(): void
    {
        $this->get('/events')
            ->assertDontSee('Озеленение школьного двора')
            ->assertSee('Субботник в Центральном парке')
            ->assertSee('Занято 12')
            ->assertSee('свободно 8');
    }

    /** Тест: Фильтр «только со свободными местами» и поиск */
    #[TestDox('Фильтр «только со свободными местами» и поиск')]
    public function test_events_filters(): void
    {
        $this->get('/events?q='.urlencode('Есиль'))->assertSee('Очистка берега реки Есиль')->assertDontSee('Субботник в Центральном парке');
        $this->get('/events?status=cancelled')->assertSee('Эко-марафон')->assertDontSee('Очистка берега реки Есиль');
    }

    /** Тест: Капитан видит на карточке статус регистрации своей команды */
    #[TestDox('Капитан видит на карточке статус регистрации своей команды')]
    public function test_captain_sees_registration_status_on_card(): void
    {
        $this->actingAs(User::where('email', 'user01@ecocity.wsk')->first())
            ->get('/events')
            ->assertSee('В листе ожидания');
    }

    /** Тест: Отменённое мероприятие показывает причину; до начала регистрации — дата начала */
    #[TestDox('Отменённое мероприятие показывает причину; до начала регистрации — дата начала')]
    public function test_event_page_texts(): void
    {
        $this->get('/events/6')->assertSee('Неблагоприятный прогноз погоды');
        $this->get('/events/8')->assertSee('Регистрация начнётся');
    }

    /** Тест: sitemap.xml без черновиков, robots.txt ссылается на карту сайта */
    #[TestDox('sitemap.xml без черновиков, robots.txt ссылается на карту сайта')]
    public function test_sitemap_and_robots(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('/events/1', false)->assertDontSee('/events/7<', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:');
    }

    /** Тест: Заголовки безопасности присутствуют */
    #[TestDox('Заголовки безопасности присутствуют')]
    public function test_security_headers(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
