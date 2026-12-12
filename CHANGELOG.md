# Changelog

Maintained by Platform team. One section per release tag on `develop`: v0.1 (week-2 checkpoint) and v1.0 (final demo).

## v0.1 — 2026-12-12
Week-2 checkpoint release on `develop` (`bead6b0` — 100% of external Groups 2–9 Musts complete; 309 passed, 1 skipped in CI).

### Added
- **Users & Auth:** Login, registration, profile edit, address book, password reset, and `/admin/users` role management (#38–#42, #85)
- **Product Catalog:** Category listing, product detail gallery, image uploads, multiple product images, related products, and admin category management (#48–#61)
- **Search & Filters:** Keyword search, category filter, price range filter, sorting, suggestions, validation, and minimum rating filter (#49–#70)
- **Checkout & Orders:** Checkout validation/integration, order history, order cancellation, admin order filters, printable receipt, edge-case & event contract tests (#37, #47, #71–#79)
- **Cart & Wishlist:** Cart stock validation, quantity update, item removal, and wishlist management (#81–#83)
- **Payments:** Online checkout redirect, payment return pages, webhook handler, signature verification, and webhook tests — 4/4 Musts (#56, #63, #84, #86, #87)
- **Inventory & Dashboard:** Stock restoration (`restoreStock()`), low-stock tracking, admin sales/inventory reports, CSV export, `/admin/inventory/{product}/history` stock history (#60, #89), reasoned stock adjustments (#98), and daily sales chart & AOV period comparison (#102)
- **Shipping & Tracking (4/4 Musts):** Shipping fee lookup, `ShippingRateSeeder`, `CreateShipment`, `/admin/shipments`, and `/orders/{order}/tracking` (#93, #91)
- **Notifications (4/4 Musts):** Blade `Mailable` templates & listeners for `OrderPlaced`, `PaymentConfirmed`, `OrderCancelled`, `OrderShipped`, and `StockLow` (#90, #99)
- **Reviews & Ratings (4/4 Musts):** Review submission form (#94), buyer-only & one-review guard (#96), `ReviewService` methods (#97), `/admin/reviews` moderation (#103), and service/partial refactor + integration matrix tests (#104)

### Known issues
- All external groups (Groups 2–9) Musts are complete; only enabling/merging Group 1 integration tests (`CancelOrderFlowTest`, `#45`, `#46`, `#77`, `#80`) and final `v1.0` release remain.

## v0.0 — Starter code
- Laravel project with 12 module folders, shared contracts and events
- Working path: browse → cart → COD checkout → stock deducted → email logged → order history → admin dashboard
- `StarterFlowTest` integration test and CI workflow

<!--
## v0.1 — YYYY-MM-DD
### Added
- [Cart] Update and remove cart items (#12)
### Fixed
- [Inventory] Stock no longer goes negative (#15)
### Known issues
-
-->
