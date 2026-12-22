<?php

namespace App\Rules;

use App\Models\Category;
use App\Models\Group;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class ValidGroupCategory implements ValidationRule
{
    public function __construct(private Group $group) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Str::isUuid($value)) {
            $fail('Selecione uma categoria válida para o seu grupo.');

            return;
        }

        $exists = Category::query()
            ->availableForGroup($this->group)
            ->whereKey($value)
            ->exists();

        if (! $exists) {
            $fail('Selecione uma categoria válida para o seu grupo.');
        }
    }
}
