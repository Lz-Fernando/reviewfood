<?php

namespace App\Http\Requests\Restaurant;

use App\Models\Restaurant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateRestaurantPreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $restaurant = $this->route('restaurant');

        return $user !== null
            && $restaurant instanceof Restaurant
            && $user->can('setPreference', $restaurant);
    }

    public function rules(): array
    {
        return [
            'preference' => ['nullable', 'string', Rule::in(['favorite', 'would_not_return', 'none'])],
            'favorite' => ['nullable', 'boolean'],
            'would_not_return' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->hasAny(['preference', 'favorite', 'would_not_return'])) {
                    $validator->errors()->add('preference', 'Informe a preferência desejada.');

                    return;
                }

                if ($this->input('preference') === null && $this->boolean('favorite') && $this->boolean('would_not_return')) {
                    $validator->errors()->add(
                        'preference',
                        'Um restaurante não pode ser marcado como Favorito e Não voltaria ao mesmo tempo.'
                    );
                }
            },
        ];
    }
}
