# Decisions

The [root decision log](../DECISIONS.md) retains the architectural history. These entries index choices that affect current work.

| Date | Decision and consequence | Basis and revisit trigger |
|---|---|---|
| 2026-12-01 | Scope the catalog scan exception to six exact line contents in one file. Any edit gets scanned again. | Confirmed by inspecting five product URL paths and one image path. Recheck when refreshing the catalog. |
| 2026-11-30 | Publish unverified catalog entries as staging previews with checkout disabled. Supplier quantity and price do not establish DeviceCare stock or selling terms. | [Catalog provenance](business-content/README.md). Revisit per SKU when the owner verifies the unit and terms. |
| 2026-11-30 | Share staging storage and reuse dependencies only when Composer lockfiles match. Keep the database backup and old public directory for rollback. | [Deployment record](HOSTINGER-STAGING.md). Revisit on dependency or hosting changes. |
| 2026-11-30 | Report gross profit for recorded sold units using acquisition and refurbishment cost. | [GrowthAnalytics](../app/Services/GrowthAnalytics.php). Confirm with finance before expanding to net profit or tax reporting. |

### Catalog URL review

The original six scanner hits in `docs/business-content/reference-products.json` are listed below. Each match starts at the final two letters of a model identifier and continues into the hyphenated product description. All six URLs have empty user credentials and query strings.

| Snapshot line | Field | Host | Model fragment |
|---:|---|---|---|
| 9592 | source_url | www.cashify.in | GL502VSK |
| 20167 | source_url | www.cashify.in | 320-15ISK |
| 24817 | source_url | www.cashify.in | 510S-14ISK |
| 32557 | source_url | www.cashify.in | 110-15ISK |
| 32561 | photo_source_url | s3n.cashify.in | 110-15ISK |
| 47992 | source_url | www.cashify.in | 320-15ISK |
