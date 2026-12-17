<?php

namespace App\Http\Requests\Events;

use App\Enums\EventStatus; // EventStatus — статусы мероприятия: черновик, регистрация открыта/закрыта, завершено, отменено
use App\Models\Event; // Event — модель мероприятия, таблица events
use App\Support\Fmt; // Fmt — форматирование для шаблонов: даты в Asia/Almaty, телефоны, обрезка текста
use Illuminate\Foundation\Http\FormRequest; // FormRequest — базовый класс запроса с валидацией формы
use Illuminate\Validation\Rule; // Rule — построитель правил валидации (unique, in, exists)
use Illuminate\Validation\Validator; // Validator — объект валидатора (для дополнительных проверок)

/**
 * Создание и редактирование мероприятия (раздел 7.1, 7.6).
 * Даты вводятся по местному времени (Asia/Almaty) и хранятся в UTC.
 */
class EventRequest extends FormRequest
{
    private const DATE_FIELDS = ['starts_at', 'ends_at', 'registration_starts_at', 'registration_ends_at'];

    /** Кто может отправить эту форму (права проверяются ещё и в политиках). */
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    /** Подготовка данных перед проверкой (обрезка пробелов, приведение формата). */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title')),
            'address' => trim((string) $this->input('address')),
            'description' => trim(str_replace("\r\n", "\n", (string) $this->input('description'))),
        ]);
    }

    /** Правила валидации полей. */
    public function rules(): array
    {
        $min = (int) config('ecocity.min_team_size');
        $max = (int) config('ecocity.event_max_participants');

        $rules = [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', Rule::exists('directions', 'id')],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'address' => ['required', 'string', 'max:255'],
            'max_participants' => ['required', 'integer', 'min:'.$min, 'max:'.$max],
            'registration_starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'registration_ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after_or_equal:registration_starts_at', 'before_or_equal:starts_at'],
            // тип проверяется по содержимому файла (finfo), а не по расширению
            'image' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048', 'dimensions:min_width=800,min_height=450'],
            'remove_image' => ['nullable', 'boolean'],
        ];

        if ($this->route('event') instanceof Event) {
            $rules['version'] = ['required', 'integer'];
        }

        return $rules;
    }

    /** Русские тексты ошибок валидации. */
    public function messages(): array
    {
        return [
            'ends_at.after' => 'Окончание мероприятия должно быть позже начала.',
            'registration_ends_at.after_or_equal' => 'Окончание регистрации не может быть раньше её начала.',
            'registration_ends_at.before_or_equal' => 'Регистрация должна закончиться не позже начала мероприятия.',
            'image.mimetypes' => 'Допустимые форматы изображения: JPEG, PNG или WebP.',
            'image.max' => 'Размер изображения — не более 2 МБ.',
            'image.dimensions' => 'Изображение должно быть не менее 800×450 пикселей.',
            '*.date_format' => 'Укажите дату и время.',
        ];
    }

    /** Русские названия полей для сообщений об ошибках. */
    public function attributes(): array
    {
        return [
            'title' => 'Название',
            'direction_id' => 'Направление',
            'description' => 'Описание',
            'starts_at' => 'Начало мероприятия',
            'ends_at' => 'Окончание мероприятия',
            'address' => 'Адрес',
            'max_participants' => 'Максимальное количество участников',
            'registration_starts_at' => 'Начало регистрации',
            'registration_ends_at' => 'Окончание регистрации',
            'image' => 'Изображение',
        ];
    }

    /** Дополнительные проверки, которые выполняются после основных правил. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['starts_at', 'ends_at'])) {
                return;
            }
            $data = $this->dates() + ['max_participants' => (int) $this->input('max_participants')];
            $hours = (int) config('ecocity.event_max_duration_hours');
            if ($data['starts_at']->diffInMinutes($data['ends_at']) > $hours * 60) {
                $validator->errors()->add('ends_at', "Продолжительность мероприятия — не более {$hours} часов.");
            }

            $event = $this->route('event');
            if (! $event instanceof Event || $validator->errors()->has('max_participants')) {
                return;
            }

            // в закрытой регистрации и финальных статусах дата и лимит не меняются
            $locked = in_array($event->status, [EventStatus::Closed, EventStatus::Completed, EventStatus::Cancelled], true);
            if ($locked) {
                foreach (['starts_at', 'ends_at'] as $field) {
                    if (! $data[$field]->equalTo($event->{$field})) {
                        $validator->errors()->add($field, 'В статусе «'.$event->status->label().'» нельзя изменить дату и время проведения.');
                    }
                }
                if ((int) $data['max_participants'] !== $event->max_participants) {
                    $validator->errors()->add('max_participants', 'В статусе «'.$event->status->label().'» нельзя изменить максимальное количество участников.');
                }
            }

            if (in_array($event->status, [EventStatus::Open, EventStatus::Closed], true)) {
                $occupied = $event->occupiedSeats();
                if ((int) $data['max_participants'] < $occupied) {
                    $validator->errors()->add('max_participants', "Нельзя установить лимит меньше занятых мест ({$occupied}).");
                }
            }
        }];
    }

    /** Поля мероприятия с датами в UTC */
    public function eventData(): array
    {
        $data = $this->safe()->only([
            'title', 'direction_id', 'description', 'address', 'max_participants',
        ]);

        return $data + $this->dates();
    }

    /** @return array<string, \Carbon\CarbonImmutable|null> */
    private function dates(): array
    {
        $dates = [];
        foreach (self::DATE_FIELDS as $field) {
            $dates[$field] = Fmt::parseLocal($this->input($field));
        }

        return $dates;
    }
}
