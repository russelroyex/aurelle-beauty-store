# Payment webhooks: Stripe, PayPal and Tabby

Each provider tells the shop when a payment has gone through, even if the customer closes the
browser before coming back. All three webhooks:

- sit under `/webhooks/…`, outside the CSRF check, and are **verified before anything is read**;
- look the payment up by the provider's own reference (`payments.reference`), so a webhook can
  only ever touch the order that payment belongs to;
- answer `200 Ignored` for payments that are not this shop's, and `500` when something fails, so
  the provider tries again;
- are safe to receive twice: an order already paid is not marked paid again
  (`app/Services/Orders/OrderService.php`, `markPaid`).

Cash on delivery has no webhook: the order is placed as "payment pending" and marked paid in the
admin when the money is collected.

## Stripe (cards, Apple Pay, Google Pay)

| | |
| --- | --- |
| Endpoint | `POST https://yourdomain.com/webhooks/stripe` (route `webhooks.stripe`) |
| Code | `app/Http/Controllers/StripeWebhookController.php`, `app/Services/Payments/StripeGateway.php` |
| Verified by | the `Stripe-Signature` header, checked with `STRIPE_WEBHOOK_SECRET` (`whsec_…`); a wrong signature gets `400` |
| Events | `checkout.session.completed`, `checkout.session.async_payment_succeeded` (order paid), `checkout.session.expired` (payment voided, stock returned by the unpaid-order clean-up) |

**Set up:** Stripe Dashboard → Developers → Webhooks → Add endpoint, choose the three events,
then put the signing secret in `.env` as `STRIPE_WEBHOOK_SECRET` (or in Settings → Payments).
Test locally with the Stripe CLI: `stripe listen --forward-to localhost:8000/webhooks/stripe`.

## PayPal (Orders v2)

| | |
| --- | --- |
| Endpoint | `POST https://yourdomain.com/webhooks/paypal` (route `webhooks.paypal`, 120 requests a minute) |
| Code | `app/Http/Controllers/PayPalController.php`, `app/Services/Payments/PayPalGateway.php` |
| Verified by | PayPal's own `verify-webhook-signature` API, with the `PAYPAL-TRANSMISSION-*` headers and `PAYPAL_WEBHOOK_ID`; anything not verified gets `401` |
| Events | `CHECKOUT.ORDER.APPROVED` (the shop captures the payment), `PAYMENT.CAPTURE.COMPLETED` (order paid) |

**Set up:** Settings → Payments → PayPal → **Register webhook** creates it at PayPal with those two
events and saves the webhook ID. Or create it by hand at developer.paypal.com and put its ID in
`PAYPAL_WEBHOOK_ID`.

## Tabby (pay in 4)

| | |
| --- | --- |
| Endpoint | `POST https://yourdomain.com/webhooks/tabby` (route `webhooks.tabby`, 120 requests a minute) |
| Code | `app/Http/Controllers/TabbyController.php`, `app/Services/Payments/TabbyGateway.php` |
| Verified by | the `X-Webhook-Secret` header, compared in constant time with `TABBY_WEBHOOK_SECRET`; missing or wrong gets `401`. The payment's status and amount are then read back from Tabby's API, never taken from the webhook body |
| Statuses | `AUTHORIZED` (captured, order paid), `CLOSED` (already captured), `REJECTED` / `EXPIRED` (payment failed) |

**Set up:** put any long random text in `TABBY_WEBHOOK_SECRET` (or Settings → Payments), then
Settings → Payments → Tabby → **Register webhook**, which registers the endpoint with that header.

## Checking them

- Settings → Payments shows whether each provider's keys and webhook are in place.
- `php artisan store:launch-check` warns when card payments are on without a webhook secret.
- Failed webhook work is in `storage/logs/laravel.log`; the provider's dashboard shows each
  delivery and lets you resend it.
