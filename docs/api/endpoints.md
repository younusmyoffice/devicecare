# Endpoint groups

All paths below are relative to /api/v1. Check [routes](../../routes/api.php) for per-service middleware and ownership requirements.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | /catalog/categories | Device categories |
| GET | /products | Shop listings |
| GET | /repair/prices | Service estimates |
| POST | /repair/bookings | Submit booking |
| POST | /buyback/quote | Estimate buyback value |
| GET | /scrap/rates | Collection rates |
| POST | /scrap/pickups | Request collection |
| GET | /me | Authenticated account |

See [request details](../api.md).
