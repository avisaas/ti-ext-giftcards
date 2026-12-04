# Gift Cards for TastyIgniter v4+

Self-contained multilingual Gift Card and Store Credit Wallet extension for TastyIgniter v4+. Built natively on TastyIgniter carts, orders, checkout, and payment gateways without external third-party services.

## Features

- Storefront studio (`/gift-cards`): 10 ready-made multilingual templates plus custom card design with photo upload, colors, patterns, fonts, custom message, preset or custom amounts, quantity, per-card language (`en`, `it`, `es`, `fr`, `de`), and instant or scheduled delivery.
- Native cart and checkout integration: inserts the Gift Card code and Account Balance widget directly into `CartBox`, `Checkout`, and `OrderPreview`.
- Native `CartCondition` (`giftcard`): supports partial payments alongside active payment gateways as well as orders covered at 100% with automatic paymentless checkout.
- Balance safety: uses database locks (`lockForUpdate`) for checkout reservations, atomic balance deductions on payment confirmation, and automatic refunds on order cancellation.
- Printable cards and images: public view (`/gift-cards/view/{token}`), balance checker (`/gift-cards/balance`), printable voucher and 4-panel folding card (`/gift-cards/print/{token}?folding=1`), inline SVG QR codes, and downloadable 1200x720 PNG images.
- Customer wallet (`/account/gift-cards`): 1-click claim from email, balance ledger, purchased and received card history, and `/account` dashboard summary.
- Admin suite: Marketing management for Gift Cards, Templates, and Transactions, plus Customers and Orders edit tabs, dashboard counters, and System Settings.

## Requirements

- PHP `^8.2`
- TastyIgniter `^4.0`
- `ext-gd` (optional, used for downloadable PNG rendering)

## Installation

Install via Composer:

```bash
composer require rossinipaolo/ti-ext-giftcards
php artisan igniter:up
```

Or copy this extension into `extensions/rossinipaolo/giftcards` and run:

```bash
php artisan igniter:up
```
