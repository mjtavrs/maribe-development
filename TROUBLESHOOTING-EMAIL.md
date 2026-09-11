# Troubleshooting: envio de e-mails

Os formulários usam SMTP autenticado da Hostinger com a conta `no-reply@maribe.arq.br`. O envio antigo pela função `mail()` do PHP não é utilizado.

## Fluxo esperado

1. A Maribe recebe a mensagem interna em `maribe.arquitetura@gmail.com`.
2. Somente após esse envio ser aceito pelo SMTP, o visitante recebe a confirmação automática.
3. Se apenas a confirmação falhar, o formulário continua mostrando sucesso, pois a solicitação chegou à Maribe.
4. Ao responder a uma mensagem interna, a resposta vai para o visitante. Ao responder à confirmação, ela vai para `contato@maribe.arq.br`.

## Verificações no arquivo privado

O arquivo `maribe-config.php` deve ficar um nível acima de `public_html` e conter:

```php
'MAIL_SMTP_HOST' => 'smtp.hostinger.com',
'MAIL_SMTP_PORT' => '465',
'MAIL_SMTP_ENCRYPTION' => 'ssl',
'MAIL_SMTP_TIMEOUT_SECONDS' => '10',
'MAIL_SMTP_USERNAME' => 'no-reply@maribe.arq.br',
'MAIL_SMTP_PASSWORD' => 'senha-real-da-caixa-postal',
'MAIL_FROM_NAME' => 'Maribe Arquitetura',
'MAIL_INTERNAL_RECIPIENT' => 'maribe.arquitetura@gmail.com',
'MAIL_REPLY_TO' => 'contato@maribe.arq.br',
```

Confirme que a conta está ativa, que a senha pertence exatamente a essa caixa postal e que a extensão PHP `openssl` está habilitada. Nunca copie a senha para arquivos públicos ou logs.

## Se nenhum e-mail chegar

- Confirme o toast exibido pelo site. Um erro indica que o envio interno não foi aceito.
- Confira os logs de erro da hospedagem por `Maribe SMTP delivery failed.` ou `Maribe mail delivery failed unexpectedly.`.
- Revise host, porta, criptografia, usuário e senha no arquivo privado.
- Confirme que toda a pasta `src/php/lib/phpmailer/` foi enviada.
- Verifique se a Hostinger permite conexão de saída com `smtp.hostinger.com:465`.
- Como diagnóstico, tente porta `587` com `MAIL_SMTP_ENCRYPTION` definido como `tls`.

## Se a Maribe receber, mas o visitante não

- Procure no log por `Maribe automatic confirmation delivery failed after the internal notification succeeded.`.
- Verifique Spam, Lixo Eletrônico e abas de promoções.
- Teste com destinatários de provedores diferentes.
- Confira no cabeçalho da mensagem os resultados de SPF, DKIM e DMARC.
- Confirme que o endereço digitado no formulário está correto.

## Teste após deploy

Envie cada um dos quatro formulários (`contato`, `orçamento`, `contrato` e `proposta`) usando um e-mail que você possa consultar. Para cada envio, valide:

- toast de sucesso;
- mensagem interna no Gmail da Maribe;
- `Responder para` apontando ao visitante na mensagem interna;
- confirmação automática no idioma do formulário;
- apenas o primeiro nome na saudação;
- logo, texto e versão responsiva da confirmação;
- `Responder para` apontando a `contato@maribe.arq.br` na confirmação.

**Última atualização:** Setembro 2026
