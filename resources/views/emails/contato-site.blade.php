<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo contato pelo site</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f5;font-family:Arial,Helvetica,sans-serif;color:#18181b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f4f5;padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:8px;padding:32px;line-height:1.6;font-size:15px;">
                    <tr>
                        <td>
                            <h2 style="margin:0 0 16px;">Novo contato pelo site</h2>
                            <p><strong>Nome:</strong> {{ $contato->nome }}</p>
                            <p><strong>E-mail:</strong> {{ $contato->email }}</p>
                            @if ($contato->telefone)
                                <p><strong>Telefone:</strong> {{ $contato->telefone }}</p>
                            @endif
                            @if ($contato->escola)
                                <p><strong>Escola:</strong> {{ $contato->escola }}</p>
                            @endif
                            <p><strong>Mensagem:</strong></p>
                            <p style="white-space:pre-wrap;">{{ $contato->mensagem }}</p>
                            <p style="color:#71717a;font-size:13px;margin-top:24px;">
                                Responda este e-mail para falar diretamente com o contato. A mensagem também está no painel Platform.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
