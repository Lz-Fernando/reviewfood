<?php

namespace App\Http\Requests\Restaurant;

use App\Models\Restaurant;
use App\Rules\ValidGroupCategory;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRestaurantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $restaurant = $this->route('restaurant');

        return $user !== null
            && $restaurant instanceof Restaurant
            && $user->can('update', $restaurant);
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if (is_string($this->input('name'))) {
            $payload['name'] = preg_replace('/\s+/u', ' ', trim($this->input('name')));
        }

        if ($this->has('address')) {
            $address = is_string($this->input('address')) ? trim($this->input('address')) : null;
            $payload['address'] = $address === '' ? null : $address;
        }

        if ($this->has('notes')) {
            $notes = is_string($this->input('notes')) ? trim($this->input('notes')) : null;
            $payload['notes'] = $notes === '' ? null : $notes;
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    public function rules(): array
    {
        /** @var Restaurant $restaurant */
        $restaurant = $this->route('restaurant');
        $group = $restaurant->group;

        return [
            'name' => ['required', 'string', 'max:180'],
            'category_id' => [
                'required',
                'string',
                ...($group !== null ? [new ValidGroupCategory($group)] : []),
            ],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'cover_photo' => [
                'nullable',
                'file',
                'mimetypes:image/jpeg,image/png,image/webp',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'remove_cover_photo' => ['nullable', 'boolean'],
        ];
    }
}
