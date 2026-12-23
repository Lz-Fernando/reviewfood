<x-mail::message>
# Confirme seu e-mail

Olá, **{{ $user->name }}**!

Falta apenas confirmar o seu endereço de e-mail para liberar o acesso completo ao **Diário Gastronômico**.

<x-mail::button :url="$verificationUrl">
Confirmar meu e-mail
</x-mail::button>

Se o botão acima não abrir no seu aplicativo de e-mail (no Hotmail/Outlook, mova a mensagem da caixa de *Lixo Eletrônico* para a *Caixa de Entrada* ou copie o endereço direto abaixo no navegador):

`{{ $verificationUrl }}`

Se você não criou uma conta no Diário Gastronômico, nenhuma ação é necessária.

Com carinho,<br>
{{ config('app.name') }}
</x-mail::message>
