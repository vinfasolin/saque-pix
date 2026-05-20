$Schedule = (Get-Date).AddMinutes(1).ToString("yyyy-MM-dd HH:mm")

$Body = @{
  method = "PIX"
  pix = @{
    type = "email"
    key = "fulano@email.com"
  }
  amount = 50.00
  schedule = $Schedule
} | ConvertTo-Json -Depth 5

curl.exe -X POST "http://localhost:9501/account/11111111-1111-4111-8111-111111111111/balance/withdraw" `
  -H "Content-Type: application/json" `
  --data-binary $Body
