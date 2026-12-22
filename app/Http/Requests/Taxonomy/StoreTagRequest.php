<?php

namespace App\Http\Requests\Taxonomy;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->activeGroup() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $normalized = preg_replace('/\s+/', ' ', trim((string) $this->input('name')));
            $this->merge(['name' => $normalized]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $group = $this->user()?->activeGroup();

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail) use ($group): void {
                    if ($group === null || ! is_string($value)) {
                        return;
                    }

                    $exists = $group->tags()
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($value)])
                        ->exists();

                    if ($exists) {
                        $fail('Já existe uma tag com este nome no seu grupo.');
                    }
                },
            ],
        ];
    }
}
