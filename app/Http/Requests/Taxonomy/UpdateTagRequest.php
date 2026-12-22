<?php

namespace App\Http\Requests\Taxonomy;

use App\Models\Tag;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Tag|null $tag */
        $tag = $this->route('tag');

        return $tag !== null
            && $this->user() !== null
            && $this->user()->can('update', $tag);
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
        /** @var Tag|null $tag */
        $tag = $this->route('tag');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail) use ($group, $tag): void {
                    if ($group === null || $tag === null || ! is_string($value)) {
                        return;
                    }

                    $exists = $group->tags()
                        ->where('id', '!=', $tag->id)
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
