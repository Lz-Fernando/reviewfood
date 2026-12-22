<?php

namespace App\Http\Requests\Visit;

use App\Models\Visit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class UpdateVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $visit = $this->route('visit');

        return $user !== null
            && $visit instanceof Visit
            && $user->can('update', $visit);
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
