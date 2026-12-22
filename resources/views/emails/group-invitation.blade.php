<x-mail::message>
# Convite

{{ $user->name }} está te convidando para fazer um grupo e compartilhar o diário gastronomico com você

<x-mail::button :url="route('invitations.show', ['token' => $plainToken])">
Fazer parte do grupo
</x-mail::button>

Obrigado,<br>
{{ config('app.name') }}
</x-mail::message>
