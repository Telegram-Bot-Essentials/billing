# Changelog

All notable changes to this project are documented here. Format follows
[Keep a Changelog](https://keepachangelog.com/en/1.0.0/). Until the API
stabilizes at 1.0 a `0.0.x` bump may carry breaking changes.

## [Unreleased]

## [0.0.55] - 2026-12-17

### Added

- `PaymentAttempt::awaitsReview()`, false by default: a gateway that reviews
  payments by hand says when a member's payment is waiting on a reviewer.

### Fixed

- The overdue job no longer fails an invoice whose payment awaits review. A
  receipt sent in time was failed a day later, and its review could no longer
  be accepted.

## [0.0.54] - 2026-11-11

### Added

- Type invoices, offers and their relations.
- Manage invoices and offer codes in the panel.
- Add the billing panel plugin.
- Add the invoice and offer views.
- Register the plugin and link the profile's invoices.
- Translate the screens to english.
- Translate the screens to persian.
- Chart revenue instead of the text stats.
- Put the revenue cards above the invoices.
- Add the revenue widgets to the dashboard.
- Translate the charts to english.
- Translate the charts to persian.
- Add the plain profile section title.
- Add the persian profile section title.
- Give the profile section as a summary.
- Add empty-list messages.
- Group, date and tidy the panel screens.
- Find invoices from the sidebar search.
- Build the invoice and offer pages from the shared components.
- Let the record number be copied from the list.

### Changed

- Conflict with user-management before 0.0.30.
- Move invoice status changes into a service.
- Change invoices from the bot through the service.
- Drop the text stats views.

### Fixed

- Skip the reply when the member has no known chat.

## [0.0.53] - 2026-11-03

### Changed

- The messages about an invoice (pending, paid, failed, reverted, not delivered)
  reply to the member's invoice message, and go out as plain messages if it was
  deleted. `Invoice::replyToView()` gives the reply parameters.

## [0.0.52] - 2026-11-03

### Changed

- Purchase alerts target essence's `RecipientGroups` and no longer know about
  tbe-access. Roles still appear as targets when tbe-access is installed, and
  stored choices keep working.

## [0.0.51] - 2026-11-03

### Changed

- Purchase alerts can target several recipients: the owner, any roles, or both.
  Someone holding several targeted roles, or an owner who also holds one, still
  gets one message. Needs settings with `MULTISELECT` storing keys.

## [0.0.50] - 2026-11-03

### Added

- Purchase alerts: an optional message for every paid invoice, off by default,
  under Billing in the settings. It goes to everyone holding a chosen role from
  tbe-access, or to the owner when none is chosen or nobody holds it. Free orders
  and prizes are left out, a payment that rolls back alerts nobody, and a failed
  alert cannot affect the order.

## [0.0.49] - 2026-11-03

### Added

- Invoices record whether what they paid for was delivered (`fulfilled_at`,
  `fulfillment_error`). When delivery fails the invoice stays paid, the owner is
  alerted, the member is told it is delayed, and an admin can retry from the
  invoice. Invoices already paid are taken as delivered. `Invoice::fulfill()`
  and the `InvoiceFulfillmentFailed` event are the hooks for bots and packages.

### Changed

- Reacting to a paid invoice no longer depends on anything else working: a failed
  order hook no longer stops other listeners or aborts the request that paid it,
  an offer that cannot be confirmed no longer holds up the order, and the "paid"
  message is its own queued task with retries. Needs essence with `isolated()`.

## [0.0.48] - 2026-11-01

### Added

- `lang/<locale>/abilities.php` labels this package's Gate abilities for
  essence's `abilities()` catalog, so a roles screen (tbe-access) shows
  them by name.

## [0.0.47] - 2026-10-31

### Fixed

- Requires essence 0.19.0-beta.2 or later; 0.19.0-beta.1 still had the
  permission API.

## [0.0.46] - 2026-10-31

### Changed

- Requires essence 0.19. The admin handlers name a Laravel Gate ability
  (`billing.invoices.manage`, `billing.offers.manage`) instead of a permission, and nothing is registered with essence
  any more: the app's Gate decides who holds it. Essence no longer lets the
  bot owner through by default, so an app grants these with `Gate::before`
  or `Gate::define`.

### Removed

- The permission labels (`lang/*/permissions.php`).

## [0.0.45] - 2026-10-12

### Changed

- Requires essence 0.18. A flow's state is read and written on the webhook's
  conversation (`wHook()->conversation()`) instead of the user, so it stays
  in the chat it started in.

## [0.0.44] - 2026-10-12

Requires essence 0.17, which replaces power levels with named permissions.

### Changed

- The admin screens ask for `billing.offers.manage` and `billing.invoices.manage` instead of the admin power level.
  The names are registered with essence's permission registry, so a role
  package can grant them separately.

## [0.0.43] - 2026-10-01

### Added

- With user-management installed, the user list can be sorted by what a member has paid.

## [0.0.42] - 2026-10-01

### Fixed

- Static analysis passes with the optional user-management section classes present.

## [0.0.41] - 2026-10-01

### Added

- With user-management installed, a member's profile gets an "Invoices" button into the invoice list narrowed to that member.

### Changed

- The paid-invoice figures moved from the user-management list header to the top of the invoice list; billing no longer registers a user-management stat.

## [0.0.40] - 2026-10-01

### Changed

- Reworded the user-facing English and Persian strings to read more naturally; no keys or placeholders changed.

## [0.0.39] - 2026-09-28

### Changed

- Accepts essence 0.16 alongside 0.15.

### Removed

- The `invoice.summary.keys.to_zirgozar` string: the Zirgozar gateway has shut
  down and essence no longer ships it.

## [0.0.38] - 2026-09-27

### Changed

- Requires essence `^0.15` for `tbeLog()->for()` and placeholder messages.
- Log messages name what they are about (`Invoice #12 paid: 250000`,
  `Invoice #12 created for ServiceOrder #40: 250000`) and are bound to the
  invoice's user, so a line from a gateway callback or the overdue sweep
  says whose invoice it is without expanding its context.

## [0.0.37] - 2026-09-22

### Changed

- Pagination now uses `TelegramPaginator::addNavigationRow()` instead of
  `makeNavigationButtonsRow()`, so the nav row is skipped entirely on a
  single-page list.

## [0.0.36] - 2026-09-22

### Changed

- Accepts `telegram-bot-essentials/essence` `^0.14` as well as `^0.13`:
  0.14.0 only removed `DoneLimited`/`CannotSetItAsDone`/`HidesDone`, none of
  which this package uses.

## [0.0.35] - 2026-09-20

### Fixed

- Declares `brick/math` `>=0.14.2`: the rounding code uses the `HalfUp` / `Down`
  enum cases introduced there, but the package only inherited brick/math through
  laravel/framework, so a resolution pinned to an older release failed with an
  undefined constant.

## [0.0.34] - 2026-09-20

### Added

- `Order::offersAllowed()`: an order type can opt its invoices out of offer
  codes entirely (defaults `true`). `OfferService::redeem()` enforces it,
  `InvoiceFeature` hides the use-code button on such an invoice, and
  `InvoiceQuery::useOfferCode()` guards the callback too, in case a stale
  `callback_data` reaches it directly.
- `ManageInvoicesFeature::show()` now displays the offer code applied to an
  invoice and the price it replaced.

## [0.0.33] - 2026-09-20

### Added

- Offer codes: an admin manager (list, detail, stats, enable/disable, per-field
  edit) and a creation form built on essence's forms engine. `CreateOfferForm`
  asks the code, type, amount and the optional limits with Back / Next / Skip
  / Finish on the reply keyboard, drops the max-discount cap step for fixed offers,
  and writes nothing until the admin confirms the summary, so an abandoned
  form leaves no half-built offer behind (there is no draft row, no
  `PruneAbandonedOfferDrafts` command, and `offers.type` / `amount` are
  `NOT NULL`).
- `InvoiceFeature::paymentSummary()` and `offerSummary()`: what paying an
  invoice costs, including the offer code applied and the price it replaced,
  for a gateway to show next to its own instructions (the card gateway now
  does).

### Changed

- **BREAKING:** requires `telegram-bot-essentials/essence` `^0.13` (the forms
  engine and the JSON user state).

## [0.0.32] - 2026-09-01

### Changed

- **BREAKING:** requires `telegram-bot-essentials/essence` `^0.12`. Handlers
  hold translation keys and resolve them lazily via `__()`, and the invoice
  page prompt resumes through `StateAnswer::requireMessageMeta()` so a resume
  against a pruned `MessageMeta` shows a "step expired" notice instead of
  crashing the worker.

### Added

- Revenue-stats block in the bot-user-list header (when
  `telegram-bot-essentials/user-management` is installed): paid invoices per
  payable type over 24h / 7d / 30d / all time, plus distinct buyers for the
  month. `Order::statsLabel()` lets each order type name itself (0.0.31).
- Pest test suite, Laravel Pint, Larastan (level max), GitHub Actions CI,
  Laravel Workbench, `LICENSE` (MIT) and this changelog.

### Fixed

- The admin invoice-detail screen reads its order description and amount from
  `$invoice->payable` instead of the always-empty
  `$invoice->paymentAttempt->description`, and no longer labels an invoice
  that never had a payment attempt as "Pending" (0.0.31).
- `Currency::multiply()` no longer accepts `float` — `brick/math` 0.18 rejects
  it, since a float can't hold most decimal money values exactly.
