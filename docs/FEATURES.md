# Feature inventory

Implementation baseline on dev at 53b46a5. Paths below are relative to app/ and tests/Feature/ respectively. See [public routes](generated/routes.txt) and [the audit](../AUDIT.md) for module-level detail.

| User capability | Implementation | Regression coverage |
|---|---|---|
| OTP login and private account | Services/OtpService.php, Http/Controllers/AccountController.php | AuthTest, CustomerIsolationTest |
| Browse, compare, save and purchase laptops | Http/Controllers/ShopController.php, Services/CartService.php, Services/OrderService.php | OrderFlowTest, RouteSmokeTest |
| Import catalog previews and display reference prices | Console/Commands/ImportSourceCatalog.php, Console/Commands/PublishSourcePreview.php | SourceCatalogTest |
| Book repairs and track jobs | Livewire/Repair, Services/RepairService.php, Http/Controllers/TrackController.php | LifecycleTest, DeliveryOtpTest |
| Estimate buyback and arrange pickup | Livewire/Sell, Services/BuybackService.php | LifecycleTest, ApiV1Test |
| Check scrap rates and book collection | Livewire/Scrap, Services/ScrapService.php | LifecycleTest, ApiV1Test |
| Request business quotes and maintenance visits | Services/AmcService.php, Http/Controllers/AmcController.php | LifecycleTest, AmcVisitTest |
| Pay online, redeem rewards and track payouts | Services/Payments, Services/Payouts, Http/Controllers/PayablePaymentController.php | PaymentWebhookTest, PayoutTest, RewardsTest |
| Download invoices, job cards and certificates | Services/InvoiceService.php, Services/CertificateService.php | DocumentRenderTest |
| Manage inventory, bulk data and media | Filament/Admin, Services/InventoryService.php | FilamentCrudTest, BulkDataTest, BulkMediaTest |
| View cohorts, profit and inventory age | Filament/Admin/Pages/Reports.php, Services/GrowthAnalytics.php | GrowthAnalyticsTest |
| Access role-specific panels and audit records | Filament, Policies | PanelAccessTest, AuditLogTest |
| Use the API, install the PWA or switch language | Http/Controllers/Api, Http/Controllers/PwaController.php, Http/Middleware/SetLocale.php | ApiGateTest, PwaTest, LocalizationTest |
| Read policies, articles and submit enquiries | Http/Controllers/PageController.php, BlogController.php and ContactController.php in the same directory | LegalPagesTest, PublicPagesTest |
| Get pickup and drop only in covered pincodes | Services/PickupArea.php, Livewire/Repair/BookingWizard.php, Filament/Admin/Pages/ServiceAreaSettings.php | ServiceAreaTest |
| Publish the approved repair FAQ | Console/Commands/PublishFaq.php, docs/FAQ-DRAFT.md | PublishFaqTest |

All rows describe implemented capabilities. [Testing](TESTING.md) records verification scope. AI support and CRM remain planned.
