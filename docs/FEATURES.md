# Feature inventory

## mydeviceservice launch

Only laptop, MacBook and desktop repairs in Bengaluru are enabled for launch. Customers can visit the shop or request staff pickup and drop at an allowed address. See the [shop guide](STAFF-GUIDE.md) and [current release evidence](STATUS.md). Paths in the table are relative to `app/` and test names to `tests/Feature/` unless specified.

| Item | Capability | Implementation | Regression coverage |
|---|---|---|---|
| 8 | Intake and handover, protected photos, downloadable job card | Livewire/Staff/DeviceIntakeForm, Services/DeviceIntakeService, Services/RepairDocumentService | DeviceIntakeTest |
| 9 | Quote warnings, locked acknowledgement, repeat claims | Services/RepairService, Filament/Admin/Actions/RepairActions, Filament/Admin/Resources/WarrantyClaims | UncertainOutcomeTest |
| 10 | Collection reminders, call tasks and controlled disposal | Services/UnclaimedDeviceService, Console/Commands/SendUnclaimedReminders | UnclaimedDeviceTest |
| 11 | [Staff authority](STAFF-AUTHORITY.md), discounts and separate payment exceptions | Services/StaffAuthorityService, Filament/Admin/Pages/RepairSettings | StaffAuthorityTest |
| 12–13 | Account and guest privacy cases, grievances and deadlines | Http/Controllers/PrivacyController, Services/PrivacyCaseService, Services/GrievanceService, Console/Commands/CheckPrivacyDeadlines | PrivacyCaseTest |
| 14–15 | [Retention](DATA-RETENTION.md), cookie decisions and marketing withdrawal | Services/ConsentService, Console/Commands/PruneChats, PruneTickets and PruneChallenges | DataRetentionTest, CookieConsentTest, PrivacyCaseTest |
| 16–17 | Daily summary and alerts, assigned stops, single-use handovers | Services/ShopAlerts, Services/RepairDispatch, Http/Controllers/DispatchController | RepairDispatchTest, DeliveryOtpTest |
| 18–19 | Numbered cash and UPI receipts, daily totals and GST-free documents | Http/Controllers/ReceiptController, Services/RepairDocumentService, Services/InvoiceService | ShopReceiptTest, GstToggleTest, DocumentRenderTest |
| 20–21 | Customer updates, tracking and optional review link | Services/NotificationService, Console/Commands/RequestRepairReviews | RepairMessagesTest |
| 22 | Separate [upload backup and restore](PRODUCTION-DEPLOY.md) with per-disk checks | `config/upload_backup.php`, `routes/console.php`, Console/Commands/HealthCheck | MonitoringTest |
| 23–24 | Two-factor enrolment, recovery, restricted tracking and private files | Services/StaffFactor, Http/Middleware/RequireStaffFactor, Console/Commands/PrivatiseRepairFiles | StaffFactorTest, ApiStaffTest, CustomerIsolationTest, SecurityHeadersTest, DeviceIntakeTest |
| 25 | Live staff chat, waiting queue, replies and ticket transfer | Livewire/Chat/Widget, Services/StaffChat, Filament/Admin/Pages/LiveChats, Jobs/NotifyAwayChat | StaffChatTest, ChatWidgetTest, ChatHandoffTest |
| 26–27 | [Optional assistant](AI-ASSISTANT.md), disabled at launch | Services/Ai/LaunchAssistant, Services/Ai/AssistantService | LaunchAssistantTest, AssistantEvaluationTest |
| 28–30 | Public scope, customer and staff journeys, local preflight checks | `routes/web.php`, Console/Commands/GoLiveCheck | LaunchScopeTest, LaunchBookingTest, GoLiveCheckTest, `tests/e2e/zz-launch.spec.ts` |
| — | Signed payment and payout callbacks, simulated checkout restrictions and Cashfree endpoint preflight | Http/Middleware/VerifyPaymentWebhook, Http/Controllers/WebhookController, Services/Payments/PaymentManager, Services/Payments/CashfreeSignature, Services/Payouts/PayoutService | PaymentSafeguardsTest, CashfreePaymentTest, PaymentWebhookTest, PayoutTest, `tests/e2e/z-release.spec.ts` |
| — | Blue repair landing on the home page and `/repair`: 12 repair groups with their own illustration and lowest catalogue price, devices, brands, why us, shop visit or pickup, steps and shop details | Services/RepairShowcase, `resources/views/components/repair/*`, `public/images/repair/*` | RepairShowcaseTest, HindiCoverageTest |

## Wider application

This inventory includes disabled modules retained for later use. Their browser coverage runs on an isolated all-services database. Repair-only journeys use a separate database with launch switches. See [public routes](generated/routes.txt) and [the audit](../AUDIT.md) for module-level detail.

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

See [testing](TESTING.md) for the test environment and [the progress log](../PROGRESS.md) for measured results.
