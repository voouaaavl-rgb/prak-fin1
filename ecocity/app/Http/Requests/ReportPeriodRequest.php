<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ReportPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    protected function failedValidation(Validator $validator): void {}

    /**
     * Период по местным датам; по умолчанию — последние 90 дней и 90 дней вперёд.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: string, 3: string}
     */
    public function period(): array
    {
        $tz = config('ecocity.display_timezone');
        $ok = fn (string $key) => ! $this->validator->errors()->has($key) && $this->query($key);

        $from = $ok('from') ? CarbonImmutable::parse($this->query('from'), $tz) : CarbonImmutable::now($tz)->subDays(90);
        $to = $ok('to') ? CarbonImmutable::parse($this->query('to'), $tz) : CarbonImmutable::now($tz)->addDays(90);
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from->startOfDay()->utc(), $to->endOfDay()->utc(), $from->format('Y-m-d'), $to->format('Y-m-d')];
    }
}
