# Finding a change

Trace /repair/book from routes/web.php to app/Livewire/Repair/BookingWizard.php and its Blade view. The wizard manages choices and validation. RepairService records the booking, BookingCapacityService checks availability and RepairStatus defines transitions. Inspect app/Filament for role-specific actions. Use [the booking test](../../tests/Feature/Commerce/ServiceBookingTest.php) as a starting point.

See app/Policies for record checks, app/Providers for bindings, resources/views for templates, lang for messages and routes/console.php for scheduled work. Keep analytics calculations in GrowthAnalytics. Check [generated references](../generated/README.md) against the live source.
