# FoodieCampus — Agent Guidelines & Business Rules

## 0. Repository Setup (Technical)
- **Stack:** Monolith Laravel (Blade), PostgreSQL (Supabase), Vanilla JS, custom CSS (`public/styles.css`), Cloudinary, Midtrans Sandbox, deployed on Render.
- **Prerequisites:** `php -v` (8.3+), `composer -V` (2.10+). OS install scripts: https://php.new (macOS/Linux/Windows).
- **Boost:** `composer require laravel/boost --dev && php artisan boost:install`. Re-read this file after install.
- **DB:** Never run `migrate:fresh`/`migrate:reset`/`db:wipe`. Additive, backward-compatible migrations only.
- **After changes:** run `php artisan view:clear` / `route:clear` / `config:clear` (and `php artisan migrate` when migrations added).

## 1. Project Overview
- Campus pre-order food & beverage marketplace (UIN Walisongo Semarang).
- UI language: **Bahasa Indonesia** for all user-facing text, labels, validation, notifications, emails.
- Locale: timezone `Asia/Jakarta` (WIB); Rupiah formatting `Rp10.000` (`id-ID`).

## 2. Engineering Guardrails
- Never read/modify/print/commit `.env` secrets.
- Inspect existing controllers, models, migrations, routes, views, and `public/styles.css` before editing.
- Wrap financial, balance, withdrawal, COD debt, and stock mutations in `DB::transaction()` with `lockForUpdate()` + idempotency guards.
- Store `null` (not `""`) for nullable unique columns such as `nim`.
- Wrap SMTP dispatch in `try/catch` (log failures) so email errors never break flows.
- Upload images via `CloudinaryService::upload(...)` and resolve via `CloudinaryService::resolveUrl(...)`; never rely on `public/storage`.

## 3. Core Financial & Pricing (Single Source of Truth: `config/foodiecampus.php`)
- Buyer service fee: flat **Rp500** (both Midtrans/QRIS and COD); `total_amount = subtotal + 500`.
- Seller commission: flat **5%** (`0.05`) of product subtotal (both payment methods).
- Min product base price: **Rp5.000** on base `price` only (not variants/add-ons).
- Optional promo price (`Harga Promo`): only inside seller's "Ajukan Promosi"; `promo_price >= 5000` and `< product.price`; active only while approved, paid, within schedule; reverts via `Product::effective_price`. Checkout, commission, and earnings must use `effective_price`.
- COD settlement & debt cap (Rp10.000): buyer pays exact `subtotal + 500`; on completion (idempotent via `cod_fee_settled`) seller obligation = `round(subtotal * 0.05) + 500`; auto-deduct from `Saldo Tersedia` first, remainder adds to `stores.cod_fee_debt` (cap 10000 pauses COD until paid via Midtrans QRIS or auto-offset). Show itemized breakdown in Seller Pendapatan.

## 4. Seller Withdrawal ("Tarik Saldo") & Admin Payouts
- Shared `SellerBalanceService` for seller `Pendapatan` and admin `Pencairan dana`.
- Transfer fee Rp0; min withdrawal Rp30.000; cooldown max 1x/week (7 days) from latest `'completed'` withdrawal (`'rejected'` restores balance and does not consume cooldown).
- Eligibility: verified bank/e-wallet, `withdrawable_balance >= 30000`, `cod_fee_debt == 0`, no `'pending'` withdrawal, not in cooldown.
- Admin approves by uploading Cloudinary transfer proof (`withdrawals` folder) or rejects with required reason.

## 5. COD Safety, Handover & 3-Tier Strike System
- COD eligibility: max order Rp50.000, max 2 active COD orders, buyer free of COD sanctions.
- Handover proof: seller uploads Cloudinary photo; buyer confirms or auto-completes after 2 hours.
- Strikes (Admin Strike Management): Strike 1 = warning + 7-day COD lock; Strike 2 = permanent COD lock + temp freeze (default 3 days, up to 7); Strike 3 = permanent suspension until Admin restores.

## 6. Auth, Registration & Campus Verification
- Initial buyer registration: no NIM input (`users.nim` nullable).
- Seller campus verification ("Buka Toko"): numeric NIM-only input + fixed non-editable `@student.walisongo.ac.id` suffix (auto-strip domain if pasted); server builds `$nim . '@student.walisongo.ac.id'` and persists both `nim` and `campus_email`.

## 7. Promotions, Hero Carousel & Landing Page
- Buyer home hero: no Story Highlight / "Sorotan Hari Ini" strips. Slide 1 (default "Promo Minggu Ini"): black-left -> warm-orange-right gradient. Slides 2..N (approved promos): warm-orange-left -> deep-charcoal-black-right gradient with full-height food photo left (narrow right-edge CSS `mask-image` fade, no over-zoom), text/CTA right. 5s auto-slide (pause on hover/touch), swipe/drag, centered bottom round dots.
- Landing "Menu pilihan hari ini": show only active promoted products when `>= 1`; else 2–4 popular active PO items.
- Admin promotion approval: clean 2-tier card (Header + Footer), no empty tagline box, no duplicate action buttons.

## 8. Chat & Meetup Conventions
- Target: 1 conversation per Buyer–Store pair (`UNIQUE (buyer_id, store_id)`), pre-checkout "Tanya Penjual / Chat Toko" with product inquiry context, in-chat order context divider cards.
- Slim single-line header: partner name, interactive active-hours badge, order shortcut `FC-XXXX ↗` (or compact dropdown for 2+ active orders), agreed meetup strip only when agreed.
- Order detail: no disabled cancel buttons.

## 9. UI/UX & Mobile Responsiveness
- Preserve desktop layouts; clean render at 360–430px and 768px with zero horizontal overflow.
- Wrap data `<table>` in `.fc-table-scroll` (`overflow-x: auto`).
- Mount modals at root `</body>` with blur backdrop and `max-height: 90dvh; overflow-y: auto;`.
- Collapse Seller/Admin sidebars into slide-over drawers on `<= 960px`.