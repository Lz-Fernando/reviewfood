<?php

namespace App\Http\Requests\Review;

use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\Visit;
use Illuminate\Foundation\Http\FormRequest;

class SaveReviewRequest extends FormRequest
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
        $payload = [];

        foreach (['food', 'environment', 'service', 'value_for_money'] as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $payload[$field] = null;
            }
        }

        if ($this->has('comment')) {
            $comment = is_string($this->input('comment')) ? trim($this->input('comment')) : null;
            $payload['comment'] = $comment === '' ? null : $comment;
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    public function rules(): array
    {
        /** @var Visit $visit */
        $visit = $this->route('visit');

        $alreadyCompleted = Review::query()
            ->where('visit_id', $visit->id)
            ->where('user_id', $this->user()->id)
            ->where('status', ReviewStatus::COMPLETED)
            ->exists();

        $scoreRule = $alreadyCompleted
            ? ['required', 'integer', 'min:0', 'max:10']
            : ['nullable', 'integer', 'min:0', 'max:10'];

        return [
            'food' => $scoreRule,
            'environment' => $scoreRule,
            'service' => $scoreRule,
            'value_for_money' => $scoreRule,
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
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
