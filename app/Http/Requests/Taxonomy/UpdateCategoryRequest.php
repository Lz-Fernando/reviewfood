<?php

namespace App\Http\Requests\Taxonomy;

use App\Models\Category;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Category|null $category */
        $category = $this->route('category');

        return $category !== null
            && $this->user() !== null
            && $this->user()->can('update', $category);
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
        /** @var Category|null $category */
        $category = $this->route('category');

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                function (string $attribute, mixed $value, Closure $fail) use ($group, $category): void {
                    if ($group === null || $category === null || ! is_string($value)) {
                        return;
                    }

                    $exists = Category::query()
                        ->availableForGroup($group)
                        ->where('id', '!=', $category->id)
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($value)])
                        ->exists();

                    if ($exists) {
                        $fail('Já existe uma categoria com este nome disponível para o seu grupo.');
                    }
                },
            ],
        ];
    }
}
