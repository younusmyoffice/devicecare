# Local API smoke

After [enabling the API](introduction.md), use a synthetic local phone only. Do not include response tokens in issue reports.

```sh
base=http://127.0.0.1:8000/api/v1
curl -i -H 'Accept: application/json' "$base/catalog/categories"
curl -i -H 'Accept: application/json' "$base/me"
curl -i -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"phone":"9000000004"}' "$base/auth/otp"
```

Expect a catalog response, a denial for the unauthenticated account and a local OTP challenge. See [authentication](authentication.md) to continue.
