<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Models\Direction; // Direction — модель направления деятельности (озеленение, уборка парков и т. п.), таблица directions
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Models\User; // User — модель пользователя, таблица users
use App\Support\Fmt; // Fmt — форматирование для шаблонов: даты в Asia/Almaty, телефоны, обрезка текста
use Illuminate\Foundation\Testing\RefreshDatabase; // RefreshDatabase — пересоздаёт тестовую базу и откатывает изменения после каждого теста
use Illuminate\Http\UploadedFile; // UploadedFile — загруженный файл
use Illuminate\Support\Facades\Storage; // Storage — работа с файлами на дисках (storage/app/public)
use PHPUnit\Framework\Attributes\TestDox; // TestDox — атрибут с понятным описанием теста
use Tests\TestCase; // TestCase — базовый класс тестов проекта

/** Тесты создания, изменения и удаления мероприятий. */
class EventCrudTest extends TestCase
{
    use RefreshDatabase; // трейты: RefreshDatabase — чистая база для каждого теста

    /** Перед каждым тестом: заполнение тестовой базы демонстрационными данными. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    /** Демонстрационный администратор. */
    private function admin(): User
    {
        return User::where('email', 'admin@ecocity.wsk')->firstOrFail();
    }

    /** Корректные данные формы для теста. */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Уборка двора на Сарыарке',
            'direction_id' => Direction::where('slug', 'streets')->value('id'),
            'description' => str_repeat('Собираем мусор во дворе и на детской площадке. ', 3),
            'starts_at' => now()->addDays(20)->setTimezone(Fmt::tz())->format('Y-m-d').'T10:00',
            'ends_at' => now()->addDays(20)->setTimezone(Fmt::tz())->format('Y-m-d').'T13:00',
            'address' => 'г. Астана, ул. Сарыарка, 5',
            'max_participants' => 20,
            'registration_starts_at' => now()->addDay()->setTimezone(Fmt::tz())->format('Y-m-d').'T09:00',
            'registration_ends_at' => now()->addDays(18)->setTimezone(Fmt::tz())->format('Y-m-d').'T18:00',
        ], $overrides);
    }

    /** Тест: 3. Обычный пользователь получает 403 на /events/new и при создании */
    #[TestDox('3. Обычный пользователь получает 403 на /events/new и при создании')]
    public function test_user_forbidden(): void
    {
        $user = User::where('email', 'user01@ecocity.wsk')->first();

        $this->actingAs($user)->get('/events/new')->assertForbidden();
        $this->actingAs($user)->post('/events', $this->payload())->assertForbidden();
        $this->actingAs($user)->get('/events/1/edit')->assertForbidden();
    }

    /** Тест: Создание: черновик, время по Астане хранится в UTC, изображение в двух размерах WebP */
    #[TestDox('Создание: черновик, время по Астане хранится в UTC, изображение в двух размерах WebP')]
    public function test_admin_creates_draft_with_image(): void
    {
        $image = UploadedFile::fake()->image('photo.jpg', 1600, 1000);

        $this->actingAs($this->admin())
            ->post('/events', $this->payload(['image' => $image]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $event = Event::latest('id')->first();
        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertSame('05:00', $event->starts_at->format('H:i')); // 10:00 по Астане (UTC+5)
        foreach (['thumb' => [400, 225], 'full' => [1200, 675]] as $size => [$w, $h]) {
            $path = 'events/'.$event->image.'-'.$size.'.webp';
            Storage::disk('public')->assertExists($path);
            [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($path));
            $this->assertSame([$w, $h, IMAGETYPE_WEBP], [$width, $height, $type]);
        }
        $this->assertStringNotContainsString('photo', $event->image);
        $this->assertSame(1, $event->statusHistory()->count());
    }

    /** Тест: Проверки: длительность до 12 часов, регистрация до начала, маленькое изображение и подмена типа */
    #[TestDox('Проверки: длительность до 12 часов, регистрация до начала, маленькое изображение и подмена типа')]
    public function test_validation(): void
    {
        $day = now()->addDays(20)->setTimezone(Fmt::tz())->format('Y-m-d');
        $fakeImage = UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo 1;');

        $this->actingAs($this->admin())
            ->post('/events', $this->payload([
                'ends_at' => now()->addDays(21)->setTimezone(Fmt::tz())->format('Y-m-d').'T10:00',
                'registration_ends_at' => $day.'T12:00',
                'max_participants' => 1,
                'image' => $fakeImage,
            ]))
            ->assertSessionHasErrors(['ends_at', 'registration_ends_at', 'max_participants', 'image']);

        $this->actingAs($this->admin())
            ->post('/events', $this->payload(['image' => UploadedFile::fake()->image('small.png', 640, 360)]))
            ->assertSessionHasErrors(['image' => 'Изображение должно быть не менее 800×450 пикселей.']);
    }

    /** Тест: 19. Оптимистическая блокировка: устаревшая версия формы не перезаписывает изменения */
    #[TestDox('19. Оптимистическая блокировка: устаревшая версия формы не перезаписывает изменения')]
    public function test_optimistic_lock(): void
    {
        $event = Event::find(2);
        $form = $this->payload([
            'title' => $event->title,
            'direction_id' => $event->direction_id,
            'description' => $event->description,
            'starts_at' => Fmt::input($event->starts_at),
            'ends_at' => Fmt::input($event->ends_at),
            'address' => $event->address,
            'max_participants' => $event->max_participants,
            'registration_starts_at' => Fmt::input($event->registration_starts_at),
            'registration_ends_at' => Fmt::input($event->registration_ends_at),
            'version' => $event->version,
        ]);

        // первый администратор сохраняет изменения
        $this->actingAs($this->admin())
            ->put('/events/2', ['title' => 'Очистка берега Есиля — весна'] + $form)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $this->assertSame($form['version'] + 1, $event->fresh()->version);

        // второй отправляет форму, открытую раньше
        $second = User::where('email', 'admin2@ecocity.wsk')->first();
        $this->actingAs($second)
            ->from('/events/2/edit')
            ->put('/events/2', ['title' => 'Устаревшее название'] + $form)
            ->assertRedirect('/events/2/edit')
            ->assertSessionHas('error', __('messages.optimistic_lock'))
            ->assertSessionHasInput('title', 'Устаревшее название');

        $this->assertSame('Очистка берега Есиля — весна', $event->fresh()->title);
    }

    /** Тест: Нельзя уменьшить лимит ниже занятых мест; при закрытой регистрации дата и лимит не меняются */
    #[TestDox('Нельзя уменьшить лимит ниже занятых мест; при закрытой регистрации дата и лимит не меняются')]
    public function test_edit_restrictions(): void
    {
        $open = Event::find(1); // занято 12
        $this->actingAs($this->admin())
            ->put('/events/1', $this->formFor($open, ['max_participants' => 10]))
            ->assertSessionHasErrors(['max_participants' => 'Нельзя установить лимит меньше занятых мест (12).']);

        $closed = Event::find(4);
        $this->actingAs($this->admin())
            ->put('/events/4', $this->formFor($closed, ['max_participants' => 40, 'starts_at' => Fmt::input($closed->starts_at->addHour())]))
            ->assertSessionHasErrors(['max_participants', 'starts_at']);
    }

    /** Тест: Замена и удаление изображения удаляют старые файлы */
    #[TestDox('Замена и удаление изображения удаляют старые файлы')]
    public function test_image_replace_and_remove(): void
    {
        $this->actingAs($this->admin())->post('/events', $this->payload(['image' => UploadedFile::fake()->image('a.png', 900, 500)]));
        $event = Event::latest('id')->first();
        $first = $event->image;

        $this->actingAs($this->admin())->put('/events/'.$event->id, $this->formFor($event, ['image' => UploadedFile::fake()->image('b.jpg', 1200, 900)]));
        $event->refresh();
        $this->assertNotSame($first, $event->image);
        Storage::disk('public')->assertMissing('events/'.$first.'-full.webp');

        $this->actingAs($this->admin())->put('/events/'.$event->id, $this->formFor($event, ['remove_image' => '1']));
        $this->assertNull($event->fresh()->image);
        $this->assertCount(0, Storage::disk('public')->allFiles('events'));
    }

    /** Тест: Удалить можно только черновик */
    #[TestDox('Удалить можно только черновик')]
    public function test_delete_only_draft(): void
    {
        $this->actingAs($this->admin())->delete('/events/1')->assertForbidden();
        $this->actingAs($this->admin())->delete('/events/7')->assertRedirect(route('events.index'));
        $this->assertNull(Event::find(7));
    }

    /** Данные формы редактирования для мероприятия. */
    private function formFor(Event $event, array $overrides = []): array
    {
        return array_merge([
            'title' => $event->title,
            'direction_id' => $event->direction_id,
            'description' => $event->description,
            'starts_at' => Fmt::input($event->starts_at),
            'ends_at' => Fmt::input($event->ends_at),
            'address' => $event->address,
            'max_participants' => $event->max_participants,
            'registration_starts_at' => Fmt::input($event->registration_starts_at),
            'registration_ends_at' => Fmt::input($event->registration_ends_at),
            'version' => $event->version,
        ], $overrides);
    }
}
