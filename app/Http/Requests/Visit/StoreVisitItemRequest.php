<?php

namespace App\Http\Requests\Visit;

use App\Models\Visit;
use Illuminate\Foundation\Http\FormRequest;

class StoreVisitItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $visit = $this->route('visit');

        return $user !== null
            && $visit instanceof Visit
            && $user->can('manageItems', $visit);
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if (is_string($this->input('name'))) {
            $payload['name'] = preg_replace('/\s+/u', ' ', trim($this->input('name')));
        }

        if ($this->has('unit_price') && is_string($this->input('unit_price'))) {
            $raw = trim(str_replace(['R$', ' '], '', $this->input('unit_price')));
            if (str_contains($raw, ',') && str_contains($raw, '.')) {
                $raw = str_replace('.', '', $raw);
                $raw = str_replace(',', '.', $raw);
            } elseif (str_contains($raw, ',')) {
                $raw = str_replace(',', '.', $raw);
            }
            $payload['unit_price'] = $raw;
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.min' => 'A quantidade deve ser de pelo menos 1.',
            'unit_price.min' => 'O valor unitário não pode ser negativo.',
            'unit_price.numeric' => 'Informe um valor monetário válido.',
        ];
    }
}
