$Body = @{
  method = "PIX"
  pix = @{
    type = "email"
    key = "fulano@email.com"
  }
  amount = 150.75
  schedule = $null
} | ConvertTo-Json -Depth 5

curl.exe -X POST "http://localhost:9501/account/11111111-1111-4111-8111-111111111111/balance/withdraw" `
  -H "Content-Type: application/json" `
  --data-binary $Body
