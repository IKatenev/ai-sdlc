<!-- ai-sdlc:profile=woocommerce -->
# Profile add-on: WooCommerce

## Setup (once; record results in `.ai-sdlc/project-context.md`)

1. WooCommerce version and HPOS status (`wp option get woocommerce_custom_orders_table_enabled`), cart/checkout type (blocks or shortcodes), template overrides in the theme (`woocommerce/` folder; outdated ones under WooCommerce > Status).
2. Payment gateways and their test/sandbox modes, shipping zones, taxes, emails, extensions (subscriptions, bookings, memberships), multicurrency or multilingual.
3. Which data is real (customers, orders) and which is fixtures.

## Working rules

- Orders, products and customers only through WooCommerce APIs (`wc_get_orders`, `WC_Order`, `wc_get_products`, the REST API, `wp wc ...`). Never query post meta for orders directly (HPOS).
- Custom plugins declare compatibility with HPOS and with the cart/checkout blocks.
- Payments only in test/sandbox mode with test keys on local and staging. Deliver webhooks to local sites with the gateway's CLI (for example `stripe listen --forward-to <local URL>`). Live keys never go to local or staging.
- No real customer data in tests; use fixtures.
- Prefer hooks over template overrides. If an override is unavoidable, record its template version and re-check it on every WooCommerce update.
- Before updating WooCommerce or its extensions: backup, then on staging cart -> checkout -> order -> emails -> refund.
- Skills if installed: `woocommerce-plugin-dev`, `woo-checkout-qa`, `woo-plugin-evaluator` (build vs buy).

## Store acceptance (copy into `.ai-sdlc/acceptance.md` for a launch)

- Catalog, search and filters; product variations and stock.
- Cart, coupons, shipping and taxes per zone.
- Checkout for every gateway in test mode; order statuses and customer/admin emails; refunds.
- Customer account; mobile checkout; legal pages (terms, privacy, returns).
