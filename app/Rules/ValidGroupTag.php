<?php

namespace App\Rules;

use App\Models\Group;
use App\Models\Tag;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class ValidGroupTag implements ValidationRule
{
    public function __construct(private Group $group) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Str::isUuid($value)) {
            $fail('Selecione apenas tags pertencentes ao seu grupo.');

            return;
        }

        $exists = Tag::query()
            ->where('group_id', $this->group->id)
            ->whereKey($value)
            ->exists();

        if (! $exists) {
            $fail('Selecione apenas tags pertencentes ao seu grupo.');
        }
    }
}
