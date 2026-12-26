# Request flow

The [web routes](../../routes/web.php) expose public pages and customer actions. Optional [API routes](../../routes/api.php) share the domain services. Filament supplies staff forms, actions and lists. Gate access before reading or writing a record. Recheck ownership on every action.

```mermaid
flowchart TD
    HTTP --> Middleware[Session, locale and feature gates]
    Middleware --> Handler[Controller or Livewire component]
    Handler --> Rules[Authorization and validation]
    Panel[Filament action] --> Rules
    Rules --> Domain[Services and status enums]
    Domain --> Models[Eloquent and transactions]
    Domain --> Providers[Provider interfaces]
    Domain --> Reports[Documents and notifications]
```

[Application directories](application-structure.md) · [Database](database.md) · [Examples](business-workflows.md) · [Detailed architecture](../ARCHITECTURE.md)
