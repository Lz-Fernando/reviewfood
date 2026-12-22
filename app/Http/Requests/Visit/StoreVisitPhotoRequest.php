<?php

namespace App\Http\Requests\Visit;

use App\Models\Visit;
use Illuminate\Foundation\Http\FormRequest;

class StoreVisitPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $visit = $this->route('visit');

        return $user !== null
            && $visit instanceof Visit
            && $user->can('uploadPhoto', $visit);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->hasFile('photos') && $this->hasFile('photo')) {
            $this->files->set('photos', [$this->file('photo')]);
        }
    }

    public function rules(): array
    {
        return [
            'photos' => ['required', 'array', 'min:1', 'max:10'],
            'photos.*' => [
                'required',
                'file',
                'mimetypes:image/jpeg,image/png,image/webp',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'photos.required' => 'Selecione pelo menos uma foto para enviar.',
            'photos.max' => 'Você pode enviar no máximo 10 fotos por vez.',
            'photos.*.mimetypes' => 'Envie apenas fotos nos formatos JPEG, PNG ou WebP.',
            'photos.*.mimes' => 'Envie apenas fotos nos formatos JPEG, PNG ou WebP.',
            'photos.*.max' => 'Cada foto não pode ultrapassar 5 MB.',
        ];
    }
}
