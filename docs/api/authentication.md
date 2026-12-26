# API authentication

Request a code at POST /api/v1/auth/otp and verify it with POST /api/v1/auth/verify. Use the returned token as a Bearer token for protected routes. Respect expiry and throttling. Keep credentials outside source, query strings and logs. Revoke the current token with POST /api/v1/auth/logout.

Local simulated OTP is for demos only. Check 401 without authorization, 403 for forbidden resources and 422 for invalid data. Staff actions may require another factor. See [controller](../../app/Http/Controllers/Api/V1/AuthController.php).
