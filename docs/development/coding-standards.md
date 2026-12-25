# Coding standards

Run Pint on changed PHP and inspect its diff. Use typed services for business logic, enums for state transitions, policies for access checks and thin Filament actions. Prefer transactions for multi-record changes. Validate inputs on the server at the point of use. Represent money in integer paise. Audit staff actions without placing customer secrets in logs.

Keep migrations forward-only in shared history. Use constructors or container bindings for provider doubles. Test an invalid transition and a denied actor alongside the happy path. Document compatibility changes, especially API response types.
