# itam-web
## RabbitMQ (local)

- AMQP: `localhost:5672` (dentro dos containers: `rabbitmq:5672`)
- Painel: http://localhost:15672
- Usuário/senha: `sail` / `password` (vhost `/`, fila `default`), definidos no `.env` (`RABBITMQ_*`)

## RustFS / S3 (local)

- API S3: `localhost:9000` (dentro dos containers: `rustfs:9000`)
- Console: http://localhost:9001
- Usuário/senha: `sail` / `password` (`AWS_ACCESS_KEY_ID` / `AWS_SECRET_ACCESS_KEY` no `.env`)
- Bucket `itam-web` (`AWS_BUCKET`), criado automaticamente pelo serviço `rustfs-init` ao subir os containers
- Bucket `settings` (`AWS_SETTINGS_BUCKET`, URL pública em `AWS_SETTINGS_URL`), com leitura anônima, também criado pelo `rustfs-init`
- Uploads temporários do Livewire ficam no disco `local` (`LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK`), porque o navegador não resolve o host `rustfs`
- `FILESYSTEM_DISK=s3` é o disco padrão; nos testes é `local` (`phpunit.xml`)

## Git hooks (Husky)

Instalados automaticamente pelo `npm install` (script `prepare`).

- `pre-commit`: Pint (formata e readiciona os PHP do commit) e Larastan. A etapa do Rector está comentada até ele ser instalado.
- `commit-msg`: recusa mensagens que mencionem IA e adiciona o prefixo `<branch>: `.
