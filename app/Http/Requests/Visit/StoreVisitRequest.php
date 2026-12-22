<?php

namespace App\Http\Requests\Visit;

use App\Models\Restaurant;
use App\Models\Visit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class StoreVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $restaurant = $this->route('restaurant');

        return $user !== null
            && $restaurant instanceof Restaurant
            && $user->can('create', [Visit::class, $restaurant]);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('visit_date') || $this->input('visit_date') === null || $this->input('visit_date') === '') {
            $this->merge([
                'visit_date' => Carbon::now(config('app.timezone'))->toDateString(),
            ]);
        }
    }

    public function rules(): array
    {
        $todayInAppTz = Carbon::now(config('app.timezone'))->toDateString();

        return [
            'visit_date' => ['required', 'date_format:Y-m-d', "before_or_equal:{$todayInAppTz}"],
        ];
    }

    public function messages(): array
    {
        return [
            'visit_date.before_or_equal' => 'A data da visita não pode ser uma data futura.',
            'visit_date.date_format' => 'Informe uma data válida para a visita.',
        ];
    }
}
