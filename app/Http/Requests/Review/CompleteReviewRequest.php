<?php

namespace App\Http\Requests\Review;

use App\Models\Review;
use App\Models\Visit;
use Illuminate\Foundation\Http\FormRequest;

class CompleteReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $visit = $this->route('visit');

        return $user !== null
            && $visit instanceof Visit
            && $user->can('review', $visit);
    }

    protected function prepareForValidation(): void
    {
        /** @var Visit|null $visit */
        $visit = $this->route('visit');
        $user = $this->user();

        $existingDraft = ($visit instanceof Visit && $user !== null)
            ? Review::query()
                ->where('visit_id', $visit->id)
                ->where('user_id', $user->id)
                ->first()
            : null;

        $payload = [];

        foreach (['food', 'environment', 'service', 'value_for_money'] as $field) {
            if (! $this->has($field) && $existingDraft !== null && $existingDraft->{$field} !== null) {
                $payload[$field] = $existingDraft->{$field};
            } elseif ($this->has($field) && $this->input($field) === '') {
                $payload[$field] = null;
            }
        }

        if ($this->has('comment')) {
            $comment = is_string($this->input('comment')) ? trim($this->input('comment')) : null;
            $payload['comment'] = $comment === '' ? null : $comment;
        } elseif ($existingDraft !== null && $existingDraft->comment !== null) {
            $payload['comment'] = $existingDraft->comment;
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    public function rules(): array
    {
        return [
            'food' => ['required', 'integer', 'min:0', 'max:10'],
            'environment' => ['required', 'integer', 'min:0', 'max:10'],
            'service' => ['required', 'integer', 'min:0', 'max:10'],
            'value_for_money' => ['required', 'integer', 'min:0', 'max:10'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'food.required' => 'Selecione uma nota de 0 a 10 para Comida.',
            'environment.required' => 'Selecione uma nota de 0 a 10 para Ambiente.',
            'service.required' => 'Selecione uma nota de 0 a 10 para Atendimento.',
            'value_for_money.required' => 'Selecione uma nota de 0 a 10 para Custo-benefício.',
            'food.integer' => 'A nota de comida deve ser um número inteiro de 0 a 10.',
            'environment.integer' => 'A nota de ambiente deve ser um número inteiro de 0 a 10.',
            'service.integer' => 'A nota de atendimento deve ser um número inteiro de 0 a 10.',
            'value_for_money.integer' => 'A nota de custo-benefício deve ser um número inteiro de 0 a 10.',
            'food.min' => 'A nota de comida deve estar entre 0 e 10.',
            'food.max' => 'A nota de comida deve estar entre 0 e 10.',
            'environment.min' => 'A nota de ambiente deve estar entre 0 e 10.',
            'environment.max' => 'A nota de ambiente deve estar entre 0 e 10.',
            'service.min' => 'A nota de atendimento deve estar entre 0 e 10.',
            'service.max' => 'A nota de atendimento deve estar entre 0 e 10.',
            'value_for_money.min' => 'A nota de custo-benefício deve estar entre 0 e 10.',
            'value_for_money.max' => 'A nota de custo-benefício deve estar entre 0 e 10.',
        ];
    }
}
