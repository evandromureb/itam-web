# itam-web
## Idioma e validação

- Locale padrão: `pt_BR` (`APP_LOCALE` e `APP_FAKER_LOCALE` no `.env`). Os testes rodam em `en`, fixado no `phpunit.xml`.
- Traduções do Laravel em `lang/pt_BR` e `lang/pt_BR.json`, publicadas por [lucascudo/laravel-pt-br-localization](https://github.com/lucascudo/laravel-pt-BR-localization) (`php artisan vendor:publish --tag=laravel-pt-br-localization`).
- Regras de validação brasileiras (`cpf`, `cnpj`, `cpf_ou_cnpj`, `celular_com_ddd`, `telefone_com_ddd`, `formato_cep`, `uf`, `cnh`, `pis`, `formato_placa_de_veiculo` etc.) via [laravellegends/pt-br-validator](https://github.com/LaravelLegends/pt-br-validator), registradas automaticamente.
