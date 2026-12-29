# Review guide

How to review changes to this repository. Reviews are run locally with Claude. Merging to `master` deploys to production and there are no automated tests, so read behaviour changes carefully.

## Severity

Report **medium and above** as findings, highest first.

- **High**: security, data loss, money or a broken deploy. For example: an order finalized without a confirmed payment, or twice; a price, quantity or stock level taken from the client; a `kirby()->impersonate('kirby')` write that user input can steer outside the visitor's own order; unescaped visitor input in a page or email; a logged key or address; orders or content that don't survive a deploy; a production config that fails to load.
- **Medium**: wrong behaviour a visitor or the site owner would see in realistic use. For example: the cart shows one total and Stripe charges another; a customer doesn't get an order or shipping email and nobody is told; a cached page shows one visitor's state to another; the Content-Security-Policy blocks a script the page needs; a currency or geolocation outage breaks a page; a CSS class missing from the production build.

No nits. Gather any style, lint and comment or doc wording issues into one short "lower priority" note at the end, or leave it out. Docs that would lead someone to break something (a wrong command, setting or deploy step) are a finding, not a note.

## Reporting bar

- Report a finding only if you can name the input or sequence of events that triggers it and the resulting wrong behaviour. For documentation, quote the statement and name the code that contradicts it.
- State the impact and a concrete fix, and say what you assumed if you couldn't verify something.
- Also check for regressions in existing callers, request and response shapes and stored data, and for unbounded or repeated work.
- Skip formatting, naming preferences, speculative refactors and code the change doesn't touch or affect.
- Finding nothing is an acceptable result.

## Repo rules

Security:

- Cart and order input is untrusted. State-changing actions check the CSRF token; price, quantity, stock and payment result are never taken from the client.
- Escape content in templates and emails.
- Never commit or log keys, addresses or other customer data (`maskEmail()` for email addresses).

Orders and money:

- An order is finalized only after the session id matches and the payment is confirmed. It is never finalized, deducted or emailed twice: keep the per-order lock and the `pending` check.
- Stock is shared by all orders: read, check and write it under the inventory lock, from freshly read content.
- All order lines are validated before any inventory is written.
- A blank stock field means unlimited and is never deducted.
- Variant prices are strings in CAD and Stripe amounts are integer cents. Round before casting.
- A cart change expires the open Stripe Checkout session.
- A failed currency or geolocation lookup must not break the page.

Caching, content and operations:

- Cached pages are served without running PHP, whatever the query string. Never cache a page that depends on the session, cart, geolocation or query.
- Most pages are cached, so code that fills or empties the cart calls `Cart::syncMenuCookie()`.
- The Content-Security-Policy is in `site/snippets/partials/csp.php`: inline scripts must be hashed there, `<style>` blocks are blocked and a new external origin must be added.
- The `page.update:after` hook lives in each environment's config. New config keys go in `config.base` too, and a new secret also in `infra/secrets.list` and `infra/env.example`.
- Blueprints must be valid Symfony YAML for the Kirby version in use.
- After CSS or JavaScript changes, `assets/dist/` is rebuilt and committed. PurgeCSS drops classes it can't find in templates or scripts.
- Anything Kirby writes that must survive a deploy needs a persistent link in `infra/deploy.conf`.
- Use pnpm. Don't review or suggest edits inside `kirby/`, `vendor/`, submodule plugins or `assets/dist/` (but do flag a stale `assets/dist/`).

## Documentation

A behaviour change updates the affected docs in the same pull request: code comments (including unchanged ones), `README.md`, `infra/README.md`, this file, and the local `CLAUDE.md` if there is one (it is not committed). Flag old names still referenced, undocumented settings, routes or scheduled work, and `infra/` changes whose manual step isn't written down.

## Past incidents

Fixed problems worth not repeating. Add a line when you fix a bug.

- A blank stock field was treated as a number and inventory failures were silent. Check blank, zero and missing variants, and that failures reach the logs and an alert.
- Stock was clamped against the wrong variant, and the cart's + button never worked. Check that the exact variant is looked up by `suuid`.
- A changed cart could still be paid through its old Checkout session, and reloads could process an order twice. Check session expiry, locking and that `paid` is saved before emails.
- Stripe prices lost cents and quantities, and a failed price sync could leave a variant unbuyable. Check rounding, and that a new price id is saved before the old one is retired.
- Every paid order triggered a Stripe product sync that could overwrite stock. Check what a page update sets off through the hook.
- A failed order showed the previous confirmation, and a failed page rename broke the confirmation page. Check the failure paths of the return from Stripe.
- Address line 2 was not escaped in emails. Check every customer field in templates and emails.
- Removing Kirby's `go()` helper made the confirmation page fatal without a session. Check for callers before disabling a helper.
- Clearing generated images without the page cache left cached pages with broken images. Check that the two are cleared together.
- A static file rule in the web server returned 404 for Panel icons served by PHP. Check new server rules against routes that end in a file extension.
- The setting that blocks dependency install scripts was in a file pnpm did not read. Check that a new setting actually takes effect.
- Sessions and logs lived inside the release, so each deploy dropped carts and history. Check where new writable paths live.
- Two orders finalizing together could both take the last item. Check that shared data is locked, not just the order.
- A price change left open carts holding a retired Stripe price, so checkout failed. Check what carts copy from products.
- A failed shipping email still marked the order as handled, and nobody was told. Check that a failed send is surfaced and can be retried.
- Portraits smaller than the largest thumbnail rendered tiny because their `srcset` widths were the configured ones. Check that width descriptors match the files served.
