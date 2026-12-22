<?php

return [
    'boolean' => 'O campo :attribute deve ser verdadeiro ou falso.',
    'confirmed' => 'A confirmação de :attribute não confere.',
    'current_password' => 'A senha atual está incorreta.',
    'email' => 'Informe um endereço de e-mail válido.',
    'file' => 'O campo :attribute deve ser um arquivo válido.',
    'image' => 'O campo :attribute deve ser uma imagem válida.',
    'max' => [
        'file' => 'O arquivo em :attribute não pode ser maior que :max KB.',
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
    ],
    'mimes' => 'O campo :attribute deve ser um arquivo do tipo: :values.',
    'mimetypes' => 'O campo :attribute deve ser uma imagem nos formatos permitidos (JPEG, PNG ou WebP).',
    'min' => [
        'string' => 'O campo :attribute deve ter pelo menos :min caracteres.',
    ],
    'password' => [
        'letters' => 'A senha deve conter pelo menos uma letra.',
        'mixed' => 'A senha deve conter pelo menos uma letra maiúscula e uma minúscula.',
        'numbers' => 'A senha deve conter pelo menos um número.',
        'symbols' => 'A senha deve conter pelo menos um caractere especial.',
        'uncompromised' => 'Esta senha apareceu em vazamentos de dados. Escolha outra.',
    ],
    'required' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute deve ser um texto válido.',
    'unique' => 'Este :attribute já está em uso.',
    'uploaded' => 'Falha ao enviar o arquivo de :attribute. Verifique o tamanho da imagem.',

    'attributes' => [
        'name' => 'nome',
        'email' => 'e-mail',
        'password' => 'senha',
        'password_confirmation' => 'confirmação de senha',
        'current_password' => 'senha atual',
        'category_id' => 'categoria',
        'address' => 'endereço',
        'notes' => 'observações',
        'cover_photo' => 'foto de capa',
        'visit_date' => 'data da visita',
        'quantity' => 'quantidade',
        'unit_price' => 'valor unitário',
        'photos' => 'fotos',
        'tag_ids' => 'tags',
        'new_tag_name' => 'nome da tag',
        'tags' => 'tags',
    ],
];
