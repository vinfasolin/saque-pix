# Script opcional para criar/resetar a conta de teste em um MySQL externo com SSL.
#
# Uso:
# $env:MYSQL_HOST="seu-host-mysql"
# $env:MYSQL_PORT="3306"
# $env:MYSQL_DATABASE="saque_pix"
# $env:MYSQL_USERNAME="seu_usuario"
# .\scripts\create-account-aiven.ps1
#
# A senha será solicitada pelo cliente mysql por causa do parâmetro -p.

$mysqlHost = $env:MYSQL_HOST
$mysqlPort = if ($env:MYSQL_PORT) { $env:MYSQL_PORT } else { "3306" }
$mysqlDatabase = if ($env:MYSQL_DATABASE) { $env:MYSQL_DATABASE } else { "saque_pix" }
$mysqlUsername = $env:MYSQL_USERNAME

if ([string]::IsNullOrWhiteSpace($mysqlHost)) {
    Write-Error "Defina a variável de ambiente MYSQL_HOST antes de executar o script."
    exit 1
}

if ([string]::IsNullOrWhiteSpace($mysqlUsername)) {
    Write-Error "Defina a variável de ambiente MYSQL_USERNAME antes de executar o script."
    exit 1
}

docker run -it --rm mysql:8.4 mysql --ssl-mode=REQUIRED `
  -h $mysqlHost `
  -P $mysqlPort `
  -u $mysqlUsername `
  -p `
  $mysqlDatabase `
  -e "INSERT INTO account (id, name, balance, created_at, updated_at) VALUES ('11111111-1111-4111-8111-111111111111', 'Conta Teste', 1000.00, NOW(), NOW()) ON DUPLICATE KEY UPDATE balance = 1000.00, updated_at = NOW(); SELECT * FROM account;"