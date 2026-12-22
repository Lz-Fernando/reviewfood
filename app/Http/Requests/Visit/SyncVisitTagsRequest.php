<?php

namespace App\Http\Requests\Visit;

use App\Models\Visit;
use App\Rules\ValidGroupTag;
use Illuminate\Foundation\Http\FormRequest;

class SyncVisitTagsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $visit = $this->route('visit');

        return $user !== null
            && $visit instanceof Visit
            && $user->can('manageTags', $visit);
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if (! $this->has('tag_ids') || $this->input('tag_ids') === null) {
            $payload['tag_ids'] = [];
        }

        if ($this->has('new_tag_name')) {
            $rawName = is_string($this->input('new_tag_name'))
                ? preg_replace('/\s+/u', ' ', trim($this->input('new_tag_name')))
                : null;
            $payload['new_tag_name'] = $rawName === '' ? null : $rawName;
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    public function rules(): array
    {
        /** @var Visit $visit */
        $visit = $this->route('visit');
        $group = $visit->restaurant?->group;

        return [
            'tag_ids' => ['present', 'array'],
            'tag_ids.*' => [
                'string',
                'distinct',
                ...($group !== null ? [new ValidGroupTag($group)] : []),
            ],
            'new_tag_name' => ['nullable', 'string', 'max:80'],
        ];
    }
}
