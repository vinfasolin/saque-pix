# Saque PIX - Case Técnico Hyperf 3

API de conta digital para solicitação e processamento de saques via PIX usando o saldo disponível da conta.

O projeto foi desenvolvido para atender ao case técnico com foco em **Hyperf 3**, **Docker**, **MySQL 8.4 local**, **MailHog** e **Hyperf Crontab oficial**, priorizando segurança de saldo, transações, observabilidade, organização em camadas e execução simples a partir de um ambiente limpo.

---

## Sumário

- Requisitos atendidos
- Stack
- Arquitetura
- Fluxo funcional
- Banco de dados
- Como rodar
- Variáveis de ambiente
- Migrations
- Conta de teste
- Endpoints
- Exemplos de teste com PowerShell
- Processamento automático dos saques agendados
- E-mails com MailHog
- Observabilidade
- Segurança e concorrência
- Testes manuais validados
- Comandos úteis
- Troubleshooting
- Decisões técnicas relevantes
- Melhorias futuras
- Foco do case

---

## Requisitos atendidos

- Endpoint obrigatório: `POST /account/{accountId}/balance/withdraw`.
- Registro do saque em `account_withdraw`.
- Registro dos dados PIX em `account_withdraw_pix`.
- Saque imediato com processamento no momento da requisição.
- Saque agendado registrado como pendente e processado automaticamente depois.
- Dedução do saldo da conta no processamento do saque.
- Bloqueio de saque maior que o saldo disponível.
- Bloqueio de saldo negativo.
- PIX apenas com chave do tipo `email`, conforme escopo do case.
- Bloqueio de agendamento no passado.
- Envio de e-mail após saque processado com sucesso.
- Saque agendado sem saldo no momento do processamento é marcado como processado com erro.
- Docker para aplicação, MySQL local e MailHog.
- MySQL 8.4 com migrations, foreign keys e índices.
- Logs estruturados para auditoria e diagnóstico.
- Transações e `lockForUpdate()` para segurança em concorrência.
- Organização em camadas com Controller, Request, Service, Repository e Model.
- Processamento automático usando o **Hyperf Crontab oficial**.

---

## Stack

- PHP `>= 8.2`
- Hyperf `3.1`
- Swoole via Hyperf
- MySQL `8.4`
- Docker / Docker Compose
- MailHog
- Composer
- Hyperf Crontab
- Hyperf Database / Model
- Symfony Mailer
- Ramsey UUID
- Carbon
- BCMath para cálculo monetário seguro

---

## Arquitetura

Fluxo principal da aplicação:

```txt
HTTP Request
  ↓
Controller
  ↓
Form Request / Validation
  ↓
Service
  ↓
Repository
  ↓
Model / Query Builder
  ↓
MySQL 8.4
```

Estrutura principal:

```txt
app/
├── Controller/
├── Crontab/
├── Enum/
├── Exception/
│   └── Handler/
├── Middleware/
├── Model/
├── Repository/
├── Request/
├── Service/
│   ├── Notification/
│   └── Withdraw/
└── Support/

config/
├── autoload/
└── routes.php

migrations/
test/
docker-compose.yml
Dockerfile
```

Principais responsabilidades:

| Camada | Responsabilidade |
|---|---|
| `Controller` | Receber requisição e devolver resposta HTTP. |
| `Request` | Validar payload de entrada. |
| `Service` | Concentrar regra de negócio. |
| `Repository` | Isolar acesso ao banco. |
| `Model` | Representar tabelas e relacionamentos. |
| `Crontab` | Executar periodicamente o processamento de saques agendados. |
| `Notification` | Enviar e-mail de confirmação. |
| `Support` | Utilitários como UUID, Money e helpers. |

---

## Fluxo funcional

### Saque imediato

Quando `schedule` é `null`, o saque é processado imediatamente.

Fluxo:

1. Valida o método `PIX`.
2. Valida PIX do tipo `email`.
3. Valida valor positivo.
4. Abre transação.
5. Bloqueia a conta com `lockForUpdate()`.
6. Verifica saldo disponível.
7. Cria o registro em `account_withdraw`.
8. Cria o registro em `account_withdraw_pix`.
9. Deduz o saldo da conta.
10. Marca o saque como `done = true`.
11. Faz `commit`.
12. Envia e-mail fora da transação.

O e-mail fica fora da transação para evitar manter lock de banco durante operação externa.

---

### Saque agendado

Quando `schedule` possui data futura, o saque é apenas registrado como pendente.

Fluxo na criação:

1. Valida o método `PIX`.
2. Valida PIX do tipo `email`.
3. Valida valor positivo.
4. Valida se a data não está no passado.
5. Cria `account_withdraw` com:

```txt
scheduled = true
scheduled_for = data informada
done = false
error = false
```

6. Cria `account_withdraw_pix`.
7. Não deduz saldo nesse momento.

A dedução acontece apenas no processamento automático.

Motivo: o case exige que, caso não exista saldo no momento do processamento do saque agendado, o saque seja marcado como processado com erro de saldo insuficiente.

---

### Saque agendado sem saldo

Se, no momento do processamento, a conta não tiver saldo suficiente:

- O saldo não é alterado.
- O saque é marcado como `done = true`.
- O saque é marcado como `error = true`.
- O campo `error_reason` recebe `INSUFFICIENT_BALANCE`.
- Nenhum e-mail de sucesso é enviado.

---

## Banco de dados

### Tabela `account`

Representa a conta digital.

Campos principais:

```txt
id
name
balance
created_at
updated_at
deleted_at
```

---

### Tabela `account_withdraw`

Representa uma solicitação de saque.

Campos principais:

```txt
id
account_id
method
amount
scheduled
scheduled_for
done
error
error_reason
processed_at
email_sent
email_error
created_at
updated_at
```

---

### Tabela `account_withdraw_pix`

Representa os dados PIX vinculados ao saque.

Campos principais:

```txt
account_withdraw_id
type
key
created_at
updated_at
```

---

### Índices

Índices usados para performance:

```sql
idx_account_withdraw_account_id
idx_account_withdraw_scheduled_pending
idx_account_withdraw_done_error
idx_account_withdraw_pix_type_key
```

O índice mais importante para o processamento automático é:

```sql
(scheduled, done, scheduled_for)
```

Ele permite buscar rapidamente saques agendados vencidos e ainda pendentes.

---

## Como rodar

### Pré-requisitos

- Docker Desktop ativo.
- Docker Compose disponível.
- Porta `9501` livre para a API.
- Porta `8025` livre para a interface do MailHog.
- Porta `1025` livre para SMTP do MailHog.
- Porta `3308` livre para o MySQL local exposto pelo Docker.

---

### Subir a aplicação com MySQL local

Este é o modo recomendado para avaliação do case.

```powershell
copy .env.example .env
docker compose --profile local-db up -d --build
```

Verificar containers:

```powershell
docker compose ps
```

Resultado esperado:

```txt
saque-pix-app
saque-pix-mailhog-compose
saque-pix-mysql
```

Health check:

```powershell
curl.exe -i http://127.0.0.1:9501/health
```

Resposta esperada:

```json
{
  "ok": true,
  "service": "saque-pix",
  "framework": "hyperf-3",
  "time": "2026-05-20T14:15:03-03:00"
}
```

> No Windows, prefira `127.0.0.1` em vez de `localhost`, pois em alguns ambientes o `localhost` tenta IPv6 (`::1`) e pode causar falha de conexão.

---

## Variáveis de ambiente

Arquivo base:

```powershell
copy .env.example .env
```

Configuração padrão para MySQL local dockerizado:

```env
APP_NAME=saque-pix
APP_ENV=dev
APP_DEBUG=true
APP_TIMEZONE=America/Sao_Paulo
SERVER_PORT=9501

DB_DRIVER=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=saque_pix
DB_USERNAME=saque_pix_user
DB_PASSWORD=saque_pix_secret
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
DB_PREFIX=

DB_SSL_CA=
DB_SSL_VERIFY_SERVER_CERT=false

DB_POOL_MIN_CONNECTIONS=1
DB_POOL_MAX_CONNECTIONS=10
DB_POOL_CONNECT_TIMEOUT=10
DB_POOL_WAIT_TIMEOUT=3
DB_POOL_MAX_IDLE_TIME=60

MAIL_HOST=mailhog
MAIL_PORT=1025
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=no-reply@saque-pix.test
MAIL_FROM_NAME="Saque Pix"

SCHEDULED_WITHDRAW_BATCH_SIZE=50

LOG_LEVEL=info
```

Nesse modo:

```txt
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=saque_pix
DB_USERNAME=saque_pix_user
DB_PASSWORD=saque_pix_secret
```

A porta local do MySQL é exposta como `3308`, mas a aplicação acessa o serviço internamente por `mysql:3306`.

---

## MySQL externo

O projeto também permite uso de MySQL externo, como Aiven MySQL 8.4.

Para isso, ajuste no `.env`:

```env
DB_HOST=SEU_HOST_MYSQL
DB_PORT=SUA_PORTA
DB_DATABASE=saque_pix
DB_USERNAME=SEU_USUARIO
DB_PASSWORD=SUA_SENHA
```

Caso use certificado CA:

```env
DB_SSL_CA=/opt/www/certs/aiven-ca.pem
DB_SSL_VERIFY_SERVER_CERT=false
```

Cuidados:

Não versionar:

```txt
.env
certs/*.pem
certs/*.crt
certs/*.key
```

Para a entrega final do case, o modo com MySQL local via Docker é o mais simples e reproduzível.

---

## Migrations

Rodar migrations:

```powershell
docker compose exec app php bin/hyperf.php migrate
```

Ver status:

```powershell
docker compose exec app sh -lc "php bin/hyperf.php migrate:status"
```

Resultado esperado:

```txt
+------+-----------------------------------------------------+-------+
| Ran? | Migration                                           | Batch |
+------+-----------------------------------------------------+-------+
| Yes  | 2026_05_19_000001_create_account_table              | 1     |
| Yes  | 2026_05_19_000002_create_account_withdraw_table      | 1     |
| Yes  | 2026_05_19_000003_create_account_withdraw_pix_table  | 1     |
+------+-----------------------------------------------------+-------+
```

---

## Conta de teste

Conta usada nos exemplos:

```txt
id:      11111111-1111-4111-8111-111111111111
name:    Conta Teste
balance: 1000.00
```

Criar ou resetar a conta no MySQL local do compose:

```powershell
docker compose exec mysql mysql -u saque_pix_user -psaque_pix_secret saque_pix -e "INSERT INTO account (id, name, balance, created_at, updated_at) VALUES ('11111111-1111-4111-8111-111111111111', 'Conta Teste', 1000.00, NOW(), NOW()) ON DUPLICATE KEY UPDATE balance = 1000.00, updated_at = NOW(); SELECT * FROM account;"
```

---

## Endpoints

### Health check

```http
GET /health
```

Exemplo:

```powershell
curl.exe -i http://127.0.0.1:9501/health
```

---

### Criar saque

```http
POST /account/{accountId}/balance/withdraw
```

Body para saque imediato:

```json
{
  "method": "PIX",
  "pix": {
    "type": "email",
    "key": "fulano@email.com"
  },
  "amount": 150.75,
  "schedule": null
}
```

Body para saque agendado:

```json
{
  "method": "PIX",
  "pix": {
    "type": "email",
    "key": "fulano@email.com"
  },
  "amount": 50.00,
  "schedule": "2026-05-20 15:30"
}
```

Formato aceito para `schedule`:

```txt
yyyy-MM-dd HH:mm
```

---

### Listar saques da conta

```http
GET /account/{accountId}/withdraws
```

Exemplo:

```powershell
curl.exe -i -X GET "http://127.0.0.1:9501/account/11111111-1111-4111-8111-111111111111/withdraws" `
  -H "Accept: application/json"
```

---

## Exemplos de teste com PowerShell

Os exemplos abaixo usam arquivo JSON temporário com UTF-8 sem BOM para evitar problemas de encoding no Windows.

---

### Saque imediato com sucesso

```powershell
$json = @"
{
  "method": "PIX",
  "pix": {
    "type": "email",
    "key": "imediato-local@email.com"
  },
  "amount": 150.75,
  "schedule": null
}
"@

[System.IO.File]::WriteAllText(
  (Join-Path (Get-Location) "tmp-withdraw-immediate.json"),
  $json,
  [System.Text.UTF8Encoding]::new($false)
)

curl.exe -i -X POST "http://127.0.0.1:9501/account/11111111-1111-4111-8111-111111111111/balance/withdraw" `
  -H "Content-Type: application/json" `
  -H "Accept: application/json" `
  --data-binary "@tmp-withdraw-immediate.json"

Remove-Item .\tmp-withdraw-immediate.json
```

Resposta esperada:

```txt
HTTP/1.1 201 Created
```

Campos esperados:

```json
{
  "done": true,
  "error": false,
  "email_sent": true
}
```

---

### Saque imediato sem saldo

```powershell
$json = @"
{
  "method": "PIX",
  "pix": {
    "type": "email",
    "key": "sem-saldo@email.com"
  },
  "amount": 9999.99,
  "schedule": null
}
"@

[System.IO.File]::WriteAllText(
  (Join-Path (Get-Location) "tmp-withdraw-no-balance.json"),
  $json,
  [System.Text.UTF8Encoding]::new($false)
)

curl.exe -i -X POST "http://127.0.0.1:9501/account/11111111-1111-4111-8111-111111111111/balance/withdraw" `
  -H "Content-Type: application/json" `
  -H "Accept: application/json" `
  --data-binary "@tmp-withdraw-no-balance.json"

Remove-Item .\tmp-withdraw-no-balance.json
```

Resposta esperada:

```txt
HTTP/1.1 409 Conflict
```

Body esperado:

```json
{
  "message": "Saldo insuficiente para realizar o saque.",
  "error": "INSUFFICIENT_BALANCE"
}
```

---

### Saque agendado automático

```powershell
$schedule = (Get-Date).AddMinutes(2).ToString("yyyy-MM-dd HH:mm")

$json = @"
{
  "method": "PIX",
  "pix": {
    "type": "email",
    "key": "agendado-crontab-local@email.com"
  },
  "amount": 11.00,
  "schedule": "$schedule"
}
"@

[System.IO.File]::WriteAllText(
  (Join-Path (Get-Location) "tmp-withdraw-scheduled.json"),
  $json,
  [System.Text.UTF8Encoding]::new($false)
)

Write-Host "Agendamento criado para: $schedule"

curl.exe -i -X POST "http://127.0.0.1:9501/account/11111111-1111-4111-8111-111111111111/balance/withdraw" `
  -H "Content-Type: application/json" `
  -H "Accept: application/json" `
  --data-binary "@tmp-withdraw-scheduled.json"

Remove-Item .\tmp-withdraw-scheduled.json
```

Aguardar o horário do agendamento e conferir:

```powershell
Start-Sleep -Seconds 160

curl.exe -i -X GET "http://127.0.0.1:9501/account/11111111-1111-4111-8111-111111111111/withdraws" `
  -H "Accept: application/json"
```

Campos esperados para o saque agendado processado:

```json
{
  "scheduled": true,
  "done": true,
  "error": false,
  "email_sent": true
}
```

---

## Processamento automático dos saques agendados

A solução final usa o **Hyperf Crontab oficial**.

Arquivos principais:

```txt
config/autoload/processes.php
config/autoload/crontab.php
config/autoload/server.php
app/Crontab/ProcessScheduledWithdrawsCrontab.php
app/Service/Withdraw/ProcessScheduledWithdrawsService.php
```

O processo do Hyperf Crontab é registrado em:

```php
config/autoload/processes.php
```

Com:

```php
Hyperf\Crontab\Process\CrontabDispatcherProcess::class
```

A tarefa é registrada em:

```php
config/autoload/crontab.php
```

E executa periodicamente:

```php
App\Crontab\ProcessScheduledWithdrawsCrontab::execute()
```

Internamente, essa classe chama:

```php
App\Service\Withdraw\ProcessScheduledWithdrawsService::processDue()
```

A regra atual roda a cada 5 segundos:

```txt
*/5 * * * * *
```

O tamanho máximo do lote é configurável por:

```env
SCHEDULED_WITHDRAW_BATCH_SIZE=50
```

---

### Confirmar se o Crontab está ativo

```powershell
docker compose exec app sh -lc "ps aux | grep -Ei 'crontab|process|php' | grep -v grep"
```

Resultado esperado:

```txt
saque-pix.crontab-dispatcher.0
```

---

### Por que usar Hyperf Crontab oficial?

O processamento agendado precisa rodar em background junto com a API.

O Hyperf Crontab oficial permite:

- execução periódica controlada pelo ciclo de vida do Hyperf;
- integração nativa com processos do framework;
- logs e observabilidade;
- execução automática junto com o container da aplicação;
- evitar dependência de cron externo do sistema operacional;
- manter o projeto simples para avaliação local com Docker.

---

## E-mails com MailHog

MailHog fica disponível em:

```txt
http://127.0.0.1:8025
```

SMTP interno:

```env
MAIL_HOST=mailhog
MAIL_PORT=1025
```

O e-mail de confirmação é enviado apenas depois que o saque é processado com sucesso.

Eventos sem e-mail:

- saque agendado ainda pendente;
- saque recusado por saldo insuficiente na criação;
- saque agendado processado com erro de saldo insuficiente.

---

## Observabilidade

Logs principais ficam em:

```txt
runtime/logs/hyperf.log
```

Acompanhar logs:

```powershell
docker compose exec app sh -lc "tail -n 160 runtime/logs/hyperf.log || true"
```

Eventos importantes:

```txt
withdraw_create_requested
withdraw_scheduled_created
withdraw_immediate_processed
withdraw_processed_successfully
withdraw_processing_failed_insufficient_balance
withdraw_email_sent
withdraw_email_failed
scheduled_withdraw_cron_started
scheduled_withdraw_cron_finished
```

Como a solução final usa Hyperf Crontab oficial, os logs do processamento automático usam o termo `cron`.

---

## Segurança e concorrência

### Saldo protegido por transação

A dedução do saldo acontece dentro de transação.

Durante o processamento, a conta é carregada com lock:

```php
lockForUpdate()
```

Isso evita que duas requisições concorrentes usem o mesmo saldo ao mesmo tempo.

---

### Cálculo monetário

Valores monetários são tratados com BCMath para evitar problemas de ponto flutuante.

---

### Validação de entrada

O payload é validado antes de entrar na regra de negócio:

- `method` obrigatório e somente `PIX`;
- `pix.type` obrigatório e somente `email`;
- `pix.key` obrigatório e com formato de e-mail;
- `amount` obrigatório e positivo;
- `schedule` opcional, mas não pode estar no passado.

---

### SQL Injection

O projeto usa ORM, Query Builder e bindings internos.

Não há SQL concatenado com entrada do usuário.

---

### Idempotência e escala horizontal

A solução atual protege saldo com transações e locks de banco.

Para múltiplas réplicas em produção, há duas abordagens recomendadas:

1. Rodar o Hyperf Crontab em apenas uma réplica/worker dedicado.
2. Adicionar lock distribuído ou estratégia de claim atômico para garantir que apenas um worker processe cada saque.

Mesmo em ambiente local, as flags `done`, `error`, `scheduled` e os locks de banco reduzem risco de processamento duplicado.

---

## Testes manuais validados

Cenários validados durante a execução do case:

| Cenário | Resultado |
|---|---|
| `GET /health` | `200 OK` |
| Migrations | Aplicadas com sucesso |
| Saque imediato com saldo | `201 Created`, `done=true`, `email_sent=true` |
| Saque imediato sem saldo | `409 Conflict`, saldo preservado |
| Saque agendado com saldo | Criado pendente e processado automaticamente |
| Saque agendado sem saldo no processamento | `done=true`, `error=true`, `INSUFFICIENT_BALANCE` |
| Envio de e-mail | Capturado no MailHog |
| Hyperf Crontab oficial | `saque-pix.crontab-dispatcher.0` ativo |
| Teste final de regressão | Saque agendado processado automaticamente |

Exemplo de regressão validada em ambiente limpo:

```txt
Saldo inicial:              1000.00
Saque imediato validado:    -150.75
Saque agendado validado:     -11.00
------------------------------------
Saldo final esperado:        838.25
```

---

## Comandos úteis

### Regerar autoload

```powershell
docker compose exec app composer dump-autoload
```

Se o container estiver parado:

```powershell
docker compose run --rm app composer dump-autoload
```

---

### Reiniciar app

```powershell
docker compose restart app
```

---

### Ver status dos containers

```powershell
docker compose ps
```

---

### Ver processos PHP internos

```powershell
docker compose exec app sh -lc "ps aux | grep -Ei 'crontab|process|php' | grep -v grep"
```

---

### Ver logs da aplicação

```powershell
docker compose exec app sh -lc "tail -n 160 runtime/logs/hyperf.log || true"
```

---

### Rodar testes automatizados

```powershell
docker compose exec app composer test
```

---

### Ver pacotes Hyperf instalados

```powershell
docker compose exec app sh -lc "composer show | grep hyperf"
```

---

### Validar arquivos PHP

```powershell
docker compose exec app sh -lc "find app config migrations -name '*.php' -print0 | xargs -0 -n1 php -l"
```

---

## Troubleshooting

### `curl: (7) Failed to connect to 127.0.0.1 port 9501`

Verifique se o container está rodando:

```powershell
docker compose ps
```

Veja logs:

```powershell
docker compose logs app --tail=160
```

Suba novamente:

```powershell
docker compose --profile local-db up -d --build
```

---

### `service "app" is not running`

Use `run` para comandos pontuais:

```powershell
docker compose run --rm app composer dump-autoload
```

Depois suba:

```powershell
docker compose --profile local-db up -d --build
```

---

### `localhost` falha, mas container está de pé

Use:

```txt
http://127.0.0.1:9501
```

Em alguns ambientes Windows, `localhost` pode resolver para IPv6.

---

### Conflito de porta do MailHog

Se já existir MailHog manual:

```powershell
docker stop saque-pix-mailhog
docker rm saque-pix-mailhog
```

Depois suba o compose:

```powershell
docker compose --profile local-db up -d --build
```

---

### Alteração de dependências Composer derrubou o app

Rode:

```powershell
docker compose run --rm app composer dump-autoload
docker compose --profile local-db up -d --build
docker compose logs app --tail=160
```

---

### Crontab não processa saques agendados

Verifique se o processo do Hyperf Crontab está ativo:

```powershell
docker compose exec app sh -lc "ps aux | grep -Ei 'crontab|process|php' | grep -v grep"
```

Deve aparecer:

```txt
saque-pix.crontab-dispatcher.0
```

Verifique logs:

```powershell
docker compose exec app sh -lc "tail -n 160 runtime/logs/hyperf.log || true"
```

Procure por:

```txt
scheduled_withdraw_cron_started
scheduled_withdraw_cron_finished
```

---

## Decisões técnicas relevantes

### E-mail fora da transação

O e-mail é enviado depois do commit.

Isso evita manter a transação aberta esperando uma operação externa.

---

### Saque agendado não reserva saldo

O saldo é avaliado apenas no momento do processamento.

Isso segue o requisito de marcar erro se não houver saldo quando o agendamento vencer.

---

### `done=true` também para erro processado

Um saque agendado que falha por saldo insuficiente fica com:

```txt
done=true
error=true
error_reason=INSUFFICIENT_BALANCE
```

Isso indica que ele foi processado e não deve ser tentado novamente.

---

### Uso de UUID

IDs em UUID reduzem previsibilidade e facilitam integrações distribuídas.

---

### Processamento em lote

O crontab busca apenas saques vencidos e pendentes, limitado por:

```env
SCHEDULED_WITHDRAW_BATCH_SIZE=50
```

---

### Hyperf Crontab oficial

A solução final usa o componente oficial de crontab do Hyperf.

O processo responsável é:

```txt
saque-pix.crontab-dispatcher.0
```

A configuração principal fica em:

```txt
config/autoload/crontab.php
```

---

## Melhorias futuras

Itens fora do escopo do case, mas recomendados para produção:

- Autenticação e autorização por usuário.
- `Idempotency-Key` para evitar duplicidade em retries do cliente.
- Outbox pattern para envio de e-mails com retry confiável.
- Fila assíncrona para notificações.
- Métricas Prometheus.
- Health check com status do banco.
- Testes de integração HTTP completos.
- Suporte a outras chaves PIX.
- Suporte a outros métodos de saque.
- Lock distribuído para múltiplas réplicas processando agendamentos.
- Rate limiting.
- Auditoria avançada por usuário/IP/request id.

---

## Foco do case

O projeto evita escopo desnecessário e entrega o fluxo solicitado:

- criar saque PIX;
- processar saque imediato;
- agendar saque futuro;
- processar agendados automaticamente;
- proteger saldo;
- registrar erro de saldo insuficiente;
- enviar e-mail de sucesso;
- rodar com Docker;
- usar MySQL 8.4;
- manter logs e organização profissional;
- usar Hyperf Crontab oficial para o processamento automático.
