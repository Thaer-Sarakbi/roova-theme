# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Instructions for Claude Code

After completing any task, feature, or file change in this project, 
automatically update this CLAUDE.md file to reflect what was built. 
Do this without being asked. Never end a session without syncing 
this file to the current state of the project.

## What this is

A **WordPress theme** (`roova/`) that turns WooCommerce into a multi-property hotel booking site.
Shipped as an uploadable `.zip`. There is no build toolchain, no npm, no Composer — plain PHP, CSS and
vanilla JS that WordPress loads directly.

The booking engine lives **inside the theme** rather than in a companion plugin. That was an explicit
product decision (one upload for the client), not an oversight — don't "fix" it by extracting a plugin
without asking.

## Commands

macOS has no system PHP; this repo assumes Homebrew PHP at `/opt/homebrew/bin/php`. Windows has none
either, and `bin/build.sh` / `bin/lint.sh` hardcode the Homebrew path — but `bin/testenv-win.sh`
downloads a portable PHP to `.testenv/php/php.exe`, which runs the linter and every test script below
(`.testenv/php/php.exe tests/test-vip.php`, `… -l roova/inc/attributes.php`). To build the zip on
Windows, put a `php` shim that execs `.testenv/php/php.exe` on `PATH` and run `bash bin/build.sh`.
With no `zip` binary it packs through PHP's ZipArchive.

```bash
bin/build.sh                              # lint, then package dist/roova.zip
bin/lint.sh                               # php -l over every theme file
php tests/test-availability.php           # booking logic, and the room order on a hotel page (47 assertions, no WordPress)
php tests/test-cashback.php               # cashback rules and balances (49 assertions, no WordPress)
php tests/test-vip.php                    # VIP tiers, free nights and the discount (78 assertions, no WordPress)
php tests/test-received.php               # confirmation: who may see it, cashback forecast, next steps (52 assertions)
php tests/test-search.php                 # results page: the featured landmark, the sort order, the map's areas (34 assertions)
php tests/test-contact.php                # contact channels, address, hours, map query, socials (69 assertions)
php tests/test-stay-status.php            # upcoming / completed / cancelled / payment due for a booking (12 assertions)
php tests/test-destination.php            # destination page: which town, the landmark filter, the pills, the pins (53 assertions)
php tests/test-seo.php                    # town URLs, titles, descriptions, sitemap XML, the Hotel schema node (62 assertions)
php tests/test-about.php                  # About page: the two list textareas, paragraphs, a cleared field (53 assertions)
php tests/test-flash-sale.php             # flash sale: double-room match, excluded hotels, the hourly pick, hotel rotation, line expiry (35 assertions)
php tests/test-careers.php                # Join us: shifts, summary, team/location filters and chip counts, share links, form rules (66 assertions)
php tests/test-load.php [admin|no-wc]     # loads every file against WP stubs; catches include-time fatals
python3 bin/makepot.py roova roova/languages/roova.pot   # regenerate translations after string changes
php bin/makepot.php roova roova/languages/roova.pot      # identical output, for machines without Python
bin/testenv.sh                            # build a throwaway WP+WooCommerce site with the theme installed
```

`test-availability.php`, `test-cashback.php`, `test-vip.php`, `test-received.php`, `test-search.php`,
`test-contact.php`, `test-stay-status.php`, `test-destination.php`, `test-seo.php`, `test-about.php`, `test-flash-sale.php` and `test-careers.php` are single flat scripts with a
`check( $label, $actual, $expected )` helper — there is no test runner and no per-test filtering. Add
assertions by calling `check()`; they exit non-zero on any failure. Each stubs the handful of
WordPress functions the pure logic touches, so they run anywhere PHP does. `test-cashback.php` stubs
the ledger's storage and `roova_account_stays()` as well, and gives each case its own user id —
`roova_cashback_sync()` guards itself with a static, so a reused id would silently skip the sync.
`test-vip.php` stubs `roova_account_completed_count()` so a member's tier can be set by hand,
`get_current_user_id()` through a global so the signed-out case is reachable, and enough of `WC_Cart`
— the lines, a record of the fees it was asked to add, and totals taxed at one flat rate — to price a
stay, read back what the tier took off it, and check the price quoted to a signed-out guest is the one
a new member is then charged.
`test-received.php` stubs an order as the five methods the confirmation actually asks it, the booking
line as the keys the cashback matcher reads, and `WC()->session` as the one address the guest gate
compares — so it covers **who may see a confirmation** without a database. That gate is the reason
the file exists; see *Order received*.
`test-search.php` stubs hotel meta and `roova_hotel_rating()`, so it covers the two pieces of the
results page that are pure decisions: which popular landmark a card features — and that the same
hotel features the same one every time — and the order the list is put in. See *Search results*.
`test-contact.php` stubs the Customizer, so it covers what the contact page does with what a client
typed: which channel cards appear and what each one links to, how the address and opening-hours
textareas are parsed, which query the map embed is built from, and which social links survive. Every
one of those is a pure function of theme mods. See *Contact us*.
`test-destination.php` hands in landmarks as `roova_landmark_details()` arrays and hotels as stubbed
meta, so it covers the whole destination page's reasoning without a term or a product: which town
`?roova_dest=` opens, what the category filter keeps, what the pills say and link to, where the map
is framed, and which places get a pin — including that the map carries the whole town rather than the
filtered list the cards show. See *Destination page*.

`bin/build.sh` refuses to package if the lint fails, if `style.css` has lost its theme header, or if
`screenshot.png` is missing.

## Verifying real behaviour

Lint and the twelve test scripts cover syntax, include-time fatals, the pure booking maths, which
state a booking is in, the cashback rules, what a VIP tier takes off a cart, who may see a confirmation, how the results
page picks a landmark and orders its list, and what the contact page makes of the fields a client
filled in. Anything
touching hooks, the database or templates needs a real site: run `bin/testenv.sh`, serve it with
`php -S 127.0.0.1:8099 -t .testenv/site`, and drive it with curl (a cookie jar per "guest" is enough
to simulate several visitors competing for the same room).

On Windows there is usually no PHP or MariaDB at all: `bin/testenv-win.sh` downloads portable copies
into `.testenv/`, installs the site, starts both services and seeds demo content
(`bin/testenv-seed.php`). It also serves the site itself — a plain `php -S … site/index.php` routes
every asset through WordPress and the page arrives unstyled, so the script generates a router that
returns real files first. It junctions the theme rather than copying it, so edits are live — but
**check before trusting that**: the junction does not survive every way the site gets rebuilt, and a
`.testenv/site/wp-content/themes/roova` that is a real directory silently serves a stale copy. If a
change seems to have no effect, `cp -r roova/. .testenv/site/wp-content/themes/roova/` first.

**The live site is `https://roovainn.com`** (Hostinger, LiteSpeed Cache, Yoast SEO). Its REST API is
reachable with a WordPress *Application Password* kept in the repo-root `.env`
(`ROOVA_WP_USER`, `ROOVA_WP_APP_PASS`) — git-ignored, never commit it, never print it. Read the two
values out of the file inside the command (`curl -u "$U:$P"`) rather than writing the login into a
command, and ask before any write: that site takes real bookings. `/wp/v2/users` is blocked (403)
for anonymous requests, deliberately.

Environment gotchas that cost real time once:

- **WooCommerce "coming soon" mode** is on by default for a fresh install and replaces every store
  page with a placeholder, which looks exactly like a broken theme. `bin/testenv.sh` disables it.
- The **PHP built-in server runs sandboxed** here: it cannot write `debug.log` or any file outside the
  site. To debug a live request, echo diagnostics into the page (e.g. an HTML comment on `wp_footer`)
  rather than logging them.
- The **cart** is the Blocks version, rendered client-side. Server HTML will not show stay details;
  read `?rest_route=/wc/store/v1/cart` instead. Checkout is the theme's own classic template (see
  *Checkout* below) and can be read straight out of the HTML.
- **Nested `<form>` elements are dropped by the browser**, not by the parser you are grepping. Markup
  that looks right in `curl` output can be absent from the DOM. Anything layout- or behaviour-related
  has to be checked with `node .testenv/drive.js <url> <script.js> [out.png]`, which evaluates a
  script in headless Edge and prints what it returns.

## Architecture

### Loading

`roova/functions.php` is the only entry point. It defines `ROOVA_VERSION` / `ROOVA_DIR` / `ROOVA_URI`,
loads WooCommerce-independent files unconditionally, and loads everything else **only when WooCommerce
is active** — then explicitly calls `Roova_Schema::init()`, `Roova_Holds::init()`, `Roova_Cart::init()`,
`Roova_Orders::init()`, `Roova_Blocks::init()`. Admin-only files load behind `is_admin()`. A new class
file needs both a `roova_require()` line and its `::init()` call. The account feature files —
`inc/likes.php`, `inc/vip.php`, `inc/account.php`, `inc/reviews.php`, `inc/cashback.php`, `inc/account-tabs.php` — are
plain function files, so they need only the `roova_require()` line, but their order matters:
`inc/reviews.php` reads `roova_account_stays()`, `inc/vip.php` reads
`roova_account_completed_count()`, and `inc/cashback.php` reads `roova_account_stays()` too. Each of
those reaches into `inc/account.php` only through a function call, never at include time, which is
what lets them load before it. `inc/order.php` then `inc/received.php` load last of the group: the
order page reads the stay status and the review rule, and the confirmation reads the order page's
booking line and the cashback rules. `inc/review-us.php` comes after them; it asks
`roova_can_review()` at send time.

`inc/destination.php` loads straight after `inc/search.php`: it lists a town's hotels through
`roova_search_hotels()` and reads its landmarks out of `inc/attributes.php`, both at call time, so
the order is for the reader rather than the parser. `inc/seo.php` follows it, because it reads the
destination page's URL helpers (see *Search engines*).

`inc/flash-sale.php` loads straight after `inc/ajax.php`. It is a plain function file (no `::init()`),
reads `Roova_Availability` and the helpers at call time, and is reached from `Roova_Cart` and
`inc/vip.php` only through `function_exists()`-guarded calls. See *Flash sale*.
`inc/avani.php` follows it, also a plain function file. See *Featured resort*.

`inc/auth.php` is in the unconditional group on purpose: `header.php` calls `roova_account_control()`
on every page, and signing in has to keep working on a site whose WooCommerce is switched off. Its
WooCommerce calls are each guarded by `function_exists()`.

`inc/contact.php` is unconditional for the same kind of reason: a reception phone number and an
address are the last things that should vanish from a site whose shop is switched off, and nothing on
that page touches WooCommerce at all. The site footer reads its phone, WhatsApp, email and socials
on every page.

`inc/about.php` sits straight after it in the same group, for the same reason. The About page is
copy and links and touches nothing in WooCommerce. `inc/footer.php` follows them: the footer is on
every page and reads both files' helpers. Every WooCommerce-side helper it touches
(`roova_destination_page_url()`, `roova_account_tab_url()`, `roova_vip_enabled()`,
`roova_cashback_enabled()`) is guarded with `function_exists()`. See *Site footer*.

`inc/careers.php` comes straight after `inc/footer.php`, still unconditional, with
`inc/admin/careers-admin.php` behind `is_admin()` beside it. It reuses `inc/about.php`'s list
parsers, and it reads the destination attribute only when that taxonomy exists. See *Join us*.

### Products

Hotels and rooms are WooCommerce product types, not custom post types:

- `hotel` (`WC_Product_Hotel`) — catalogue-only container, `is_purchasable()` is false, price shows as
  "From {cheapest room}".
- `room` (`WC_Product_Room`) — purchasable, price field is the **nightly rate**, belongs to one hotel
  via `_roova_hotel_id`.

Class names follow WooCommerce's `WC_Product_{Type}` convention so the data store resolves without
registration. Rooms are hidden from the shop catalogue and site search (`pre_get_posts`) and redirect
to their hotel page, because a room can't be booked without hotel context. The redirect is a **301**
(since 1.13.0, a 302 before). The live site's Yoast sitemap was listing about 89 room URLs, every one
of them a redirect, and `inc/seo.php` now keeps them out of the sitemap too.

**Rooms deliberately bypass WooCommerce stock.** Inventory is the `_roova_units` field, because Woo
stock decrements permanently on order — wrong for date-based inventory. `managing_stock()` returns
false and the room metabox forces `set_manage_stock( false )`.

**A quad room is always listed last on a hotel page** (asked for directly).
`roova_sort_hotel_rooms()` in `inc/helpers.php` partitions the list `single-hotel.php` draws:
everything keeps the order it already had — the client's menu order, then title — and the quads move
to the bottom, keeping their order relative to each other.

- **It matches a word, not a title.** `roova_room_sorts_last()` tests `/\bquad/iu`, so "Quad room",
  "Quad Room (4 pax)", "Deluxe Quad Suite" and "Quadruple room" all count and "Squad bunk room" does
  not. An exact title match would stop working the moment a client renamed the room, which is the one
  thing they are certain to do. The word list is `roova_rooms_last_keywords`.
- **A partition, not a sort.** A `usort()` comparator would have to invent an ordering for every
  other pair of rooms too; this touches only the rooms that move.
- **The keys are room IDs and have to stay that way** — `single-hotel.php` reads
  `$room_id => $room`, the card's anchor is `#room-{id}` (where "Order again" lands) and the
  add-to-cart value is that ID. So the tail is appended one key at a time: `array_merge()`
  renumbers integer keys and would have drawn every card against the wrong room.
- **It lives in `inc/helpers.php`, not `Roova_Availability`.** That class decides what is bookable
  and says nothing about the order it is read in. `roova_hotel_rooms_order` filters the result.
  `tests/test-availability.php` covers both functions.

### Availability

`{$wpdb->prefix}roova_bookings` is the single source of truth. `Roova_Availability` is the only class
that should decide whether something is bookable.

The core rule: for a requested stay, sum the units taken on **each individual night** across every
overlapping booking, and take the busiest night (`peak_units()`). Overlap is `check_in < :out AND
check_out > :in`, so a same-day turnaround is not a conflict. That maths is the part `tests/` covers —
change it and update the tests.

Statuses `hold | pending | confirmed | cancelled`. **Only `hold` and `confirmed` occupy inventory**
(`Roova_Availability::active_statuses()`, filterable as `roova_active_booking_statuses`): a room is
taken while it sits in a cart, and taken again once the order behind it is *paid*. `pending` — an
order placed and not paid for — deliberately holds nothing. Letting it hold dates meant anyone could
empty a hotel by walking up to the Place order button and stopping there, and it meant a guest read
"booked" for a stay that was one abandoned payment from being released. Payment is what books the
room, and the mapping in `Roova_Orders::map_status()` is the only place that decides it.

The cost of that is real and accepted: between an order being placed and paid, its rooms are back on
sale, so two guests can pay for the last one. That is why `flag_overbooking()` exists — see *Race
protection*. Bank transfer (`on-hold`) is no exception; money not yet received is a room not yet sold.

Availability queries exclude anything past `expires_at` **in SQL**, so correctness never depends on the
cleanup cron firing on time — the cron is tidy-up only. Since a `pending` row holds nothing, its expiry
(`roova_pending_order_minutes`, the Customizer's "Unpaid order expiry") is *only* tidy-up: it is when
the row stops being listed as live on the Bookings screen.

### Unpaid orders cancel silently

WooCommerce's "Hold stock" cron (60 min on the live site) and the gateway's cancel link move an
abandoned order from Pending payment to Cancelled. The guest had usually re-booked and paid by then,
and a "your order has been cancelled" email made them think the paid stay was cancelled.
`Roova_Orders` (1.14.1) handles it in two steps:

- `mark_cancelled_unpaid()` runs at priority 1 on `woocommerce_order_status_pending_to_cancelled`
  and `failed_to_cancelled`. It stamps `_roova_cancelled_unpaid` on an order with no
  `date_paid`, through `save_meta_data()`. It is meta, not a static, because WooCommerce can defer
  transactional emails to a later request.
- `guard_customer_emails()` runs on `woocommerce_email_classes` at 999. It puts
  `silence_unpaid_cancel_email()` on `woocommerce_email_enabled_{id}` for **every** email where
  `is_customer_email()` is true, not just `customer_cancelled_order`. Core WooCommerce 11.3 sends the
  customer nothing on pending → cancelled. The email the live site's guests got came from a plugin,
  most likely YayMail, whose REST API needs a browser nonce, so it couldn't be checked. Admin emails
  are untouched. `roova_silence_unpaid_cancel_email` lets a single email through.

Verified locally with a stand-in plugin email on pending → cancelled: it was blocked for an unpaid
order and still sent for a paid one, and the admin notice went out both times.

### Race protection

Commits at checkout run inside a **MySQL named lock** (`Roova_Holds::lock()` / `GET_LOCK`), not a
transaction. This is load-bearing: WooCommerce runs its own transaction during checkout, and an inner
`COMMIT` would end theirs early. Don't reintroduce `START TRANSACTION` / `FOR UPDATE` here.

Four layers guard against double-booking, in order: hold at add-to-cart → re-validation on every
cart/checkout view → locked check at `woocommerce_checkout_order_processed` (and the Store API
equivalent, which rethrows as `RouteException`) → order status mapping. A conflict at that check fails
the order and throws so checkout errors out.

That third layer **checks the stay; it does not book it**. `commit_order()` attaches the holds to the
order and leaves them `pending`, which holds no dates — see *Availability*. The room is only taken when
the order is paid, so the last layer, the status mapping, is the one that books it. A *paid* order that
ends up overbooked is never silently dropped: it stays booked and `flag_overbooking()` adds a loud order
note for the front desk to resolve.

### Five traps this code has already fallen into

**A CSS rule matching a descendant, not a child, will find WooCommerce's price markup.** A formatted
price is a nest of `<span>`s; `.some-list span { display: block }` puts the currency symbol on a line
of its own. Scope label rules with `>`.

**Overriding a WooCommerce product method with the wrong signature is a site-wide fatal.** Check the
parent in `includes/abstracts/abstract-wc-product.php` before overriding — `get_price_html()` takes a
legacy `$deprecated = ''` argument, and dropping it takes the whole site down at theme load.

**`overflow: hidden` to round a corner turns that element into a scroll container.** The search form
carries three panels — destination, calendar, guests — absolutely positioned *below* their field and
so outside the form's box. Clipping the form does not merely hide them: focusing the panel's own
search box makes the browser scroll the nearest scrollable ancestor to reveal it, and the fields
slide up out of sight. The bar goes blank the instant a guest clicks "Where are you going?". That
shipped on the results page at 1.10.0 and was fixed in 1.10.2 — corners belong to the elements that
own them (`.roova-search__field:first-child` on the left, `.roova-search__submit` on the right), which
is how `theme.css` has always drawn the homepage's bar. The same goes for any new wrapper put around
a search form.

**Two rules of equal specificity are decided by source order, and the override block here comes
first.** `.roova-nav--over .roova-menu a` (the cream links over the hero) and `.roova-nav .roova-menu a`
(the slate links for a cream header) are both one-class-one-class-one-element, and the base block sits
*below* the override block in `theme.css` — so the base won and the homepage's Primary menu was drawn
in `--roova-soft` on the hero photograph, where "Hotels" and "Destinations" fell on the dark half of
the picture and were invisible. Nothing was missing from the markup, which is why it reads as "the
menu isn't on the homepage". The fix is to win on specificity rather than on position
(`.roova-nav.roova-nav--over …`, the class doubled on the element that carries both), so moving either
block cannot bring it back. When overriding a base rule, count the selector: matching it is losing it.

**A cart item key is not unique to a visitor.** WooCommerce hashes the product plus its cart item
data, so two guests booking the same room for the same dates get the *identical* key. Every lookup or
delete that uses `cart_item_key` must also match `session_id`, or one guest reads, resizes or deletes
another's hold. The commit path avoids the problem entirely by carrying the booking row's own ID
(`hold_id`) from the cart through to `_roova_hold_id` on the order line.

### Hold lifecycle

Holds are keyed by `cart_item_key` + `session_id`. `Roova_Cart::sync_hold()` creates or resizes the
hold after WooCommerce settles the line's quantity (the resize path is what a repeat add used to take,
and still does with `roova_single_item_cart` filtered off — see *One booking per cart*). Cart removal,
restore and empty all have listeners in
`Roova_Holds`. Order status then drives the row: paid → `confirmed` with no expiry; cancelled /
refunded / failed → `cancelled`, freeing the dates; unpaid orders carry an expiry so abandoned
checkouts release their rooms.

### One booking per cart

The cart carries a single line. `Roova_Cart::add_cart_item_data()` calls `clear_for_new_booking()`
before it attaches the stay, so every add empties the cart first — whatever is being added, room or
not. Quantity is untouched: several units of *one* room type is a normal stay (the "Rooms" number in
the search bar), several room types is not.

Three things make that work:

- **The clearing hangs off `woocommerce_add_cart_item_data`, not the validation filter.**
  `woocommerce_add_to_cart_validation` also fires for "order again" and for the Store API's own
  pre-flight, neither of which is an item going into the cart; `add_cart_item_data` fires only on a
  real add, on both the classic and Store API paths.
- **Lines are removed one at a time rather than through `empty_cart()`.** Only
  `woocommerce_cart_item_removed` releases the hold behind a line, and `empty_cart()` destroys the
  cart session that the incoming line is about to be written into. The undo store is dropped with
  them, so a replaced booking cannot be restored alongside the new one.
- **Availability on the way in must ignore the visitor's own holds**, because all of them are seconds
  from release — that is `exclude_session_holds` on `Roova_Availability::get_overlapping_rows()`.
  Without it, re-booking the last unit of a room you are already holding fails as "fully booked".

`enforce_single_item()` on `woocommerce_cart_loaded_from_session` (priority 10, before WooCommerce
totals at 20) is the backstop for carts that never went through that path — a session saved before the
rule existed, an "order again", a programmatic add — and keeps the newest line. `roova_single_item_cart`
turns the whole thing off.

**"Book now" then goes straight to checkout**, through `redirect_after_add()` on
`woocommerce_add_to_cart_redirect` — with one booking in the cart and nothing to add to it, the cart
page has nothing left to decide. WooCommerce applies that filter only when the line really went in and
`wc_notice_count( 'error' )` is zero, so a stay refused at validation or a hold that failed at the last
moment leaves the guest on the hotel page reading why, with their previous booking still in the cart.
`roova_checkout_after_add` turns the jump off. This is why the add-to-cart notice suppression on
checkout matters — it now fires on essentially every booking.

**The header has no cart link at all**, and `.roova-nav__cart` is gone from `theme.css` with it. There
is nothing to come back to the cart page for: the cart holds one booking and booking it lands the guest
on checkout. The one count that still means something — how many rooms are held — is the checkout
banner's sub-line, from `roova_checkout_banner_sub()`.

### Search criteria

`roova_get_criteria()` in `inc/helpers.php` is the one place dates/guests come from: GET parameters →
WooCommerce session → defaults, then clamped by `roova_normalise_criteria()`. Templates, the search
page, the hotel page and add-to-cart all read it, which is why a stay survives navigation. Don't read
`$_GET['checkin']` directly anywhere else.

The one exception is the **first box on a hotel page**. The booking box's compact
`roova_search_form()` (with `hotel_id`) replaces the destination field with a read-only
**Hotel name** field holding that hotel's title (asked for directly). The form reloads this
hotel whatever is typed there, so an editable destination promised a search it never ran. The
field has no `data-roova-field`, so `theme.js` opens no suggestion panel, and **no `name`**. That
is load-bearing: posted as `roova_dest`, the hotel's name would be saved as the guest's destination
and narrow their next search to this one hotel. The dates and guests still come from the criteria.

### Search results

The "Find a room" page, `template-search.php`. It prints its own document — the seventh page that
does — because the design gives it its own header: a navy band carrying the wordmark, the **Primary
menu**, the account button and the search bar the results answer to.
`roova_is_search_page()` matches the page **template**, not the stored page ID, so a page the client
rebuilt by hand and assigned the template still counts — the same rule `roova_is_auth_page()` follows.

**The bar carries the Primary menu**, drawn from the same `primary` location `header.php` uses, with
the same `.roova-menu` class and the same `[data-roova-nav-toggle]` hamburger. A page that prints its
own document is still a page of this site, and the results page is the one a search engine is most
likely to land a stranger on — a header with no way out of it is a dead end. Three things follow:

- **`theme.js`'s toggle resolves its scope with
  `button.closest( '.roova-nav__inner, .roova-sp__bar-inner, .roova-cp__bar-inner' )`.** One handler,
  three bars — `header.php`, this page and the contact page (whose bar hotel pages also wear); a fourth page with its own header means
  adding its inner to that selector, not copying the handler.
- **Every colour in the menu is restated for navy** in `search.css`, the job `.roova-nav--over` does
  over the hero — `theme.css` paints `.roova-menu` for a cream header, and its hamburger bars are
  `--roova-deep`, invisible here.
- **The nav and the toggle are both gated on `has_nav_menu( 'primary' )`**, so a site with no menu
  assigned gets neither an empty `<nav>` nor a button that opens nothing.
- The collapsed panel is absolutely positioned against `.roova-sp__bar-inner`'s *padding box*, so its
  `left`/`right` are that bar's own side padding and have to come down to 20px with it at 760px.

**The bar's "Destination or hotel name" box always opens empty** (asked for directly: no default
value). `roova_search_page_header()` passes `blank_destination => true` to `roova_search_form()`.
The homepage's bar still prefills from the criteria.

**The list is every hotel unless this request's URL says otherwise** (asked for directly: "all
hotels unless destination or hotel name submitted by user"). `template-search.php` reads
`roova_search_page_criteria()`, not `roova_get_criteria()`. That takes the dates and party from the
criteria as usual, but `destination` and `hotel_id` **only from `$_GET['roova_dest']` /
`$_GET['roova_hotel']`**, never from the session. Otherwise a search from last week would narrow the
list when the guest next opens the page from the menu. What counts as submitted is anything in the
URL: the search bar, a destination page's "See all availability"
(`roova_destination_search_url()` — since 1.12.0 the mosaic tile itself opens the destination page
instead, see *Destination page*), a shared link. Two consequences:

- **The sort form must re-send the page's criteria, not the session's.** `roova_search_sort_form()`
  takes them as its second argument and hands them to `roova_criteria_fields()`, so re-sorting a
  filtered list keeps its filter and re-sorting the full list does not pick one up.
- **Links *to* this page must not carry a remembered destination** unless they mean it. The
  homepage's "View all N →" builds its URL with `destination` blanked, or it would put the stale
  `roova_dest` back into the URL and the filter would apply after all. The `<h1>` ("Hotels in
  Ampang" / "Results for …" / "All our hotels") is what tells the guest what the list is.

One hotel is one `roova_search_result_card()`, in `inc/template-tags.php`. Everything on it is the
hotel's own — the name, its destination, one popular landmark, five amenities, three facilities and
three more landmarks, its badges, its score and its cheapest room for these dates. The one fixed
line is **Front desk [24 hours]**: every hotel roova lists is staffed around the clock, so it is a
promise the site makes rather than a field to fill in.

- **The featured landmark is random, but seeded from the hotel ID.** `roova_hotel_feature_landmark()`
  hashes `roova-landmark-{id}` and indexes with that, so the same hotel shows the same landmark on
  every refresh, in every cache, and beside every copy of the card. A card that reshuffled on each
  load would read as a page that cannot make up its mind. Only landmarks that carry a distance are
  candidates — the whole point of the line is "how far is it from something you have heard of" — and
  a hotel with none simply prints its destination.
- **The three landmarks under the amenities skip the featured one**, and print no distances: the
  distance already has its place, and the same name twice on one card says nothing the second time.
- **Sorting is a query argument, not a script.** `roova_search_sort()` whitelists
  `recommended | price-low | price-high | rating`; `roova_sort_search_results()` applies it. The
  select posts the page back to itself and `theme.js` hides the submit button once it has wired the
  change event, so sorting works with JavaScript blocked and a sorted list can be linked to.
- **A hotel with nothing free stays last whatever the sort.** A price list that opens with a room
  nobody can book is not a price list.
- **The sort form re-sends the criteria *and* the action's own query string.** A GET form submits
  its own fields and nothing else — the browser throws the action's query away — so on a site with
  plain permalinks the form would land on the home page without `roova_query_fields()`. The search
  bar itself now carries the same fields, for the same reason.
- `roova_search_result_card()` reads the guest score through `roova_hotel_rating()`, the 0–5 figure
  every other surface prints. The handoff draws a ten-point score; two numbers for one thing on one
  site is worse than a number that does not match a mockup.

### Filter by map

The map above the results on `template-search.php` (1.18.0, from the `roova-search-map-handoff/`
handoff, reference only). The PHP is at the foot of `inc/search.php`, the script is
`assets/js/search-map.js`, and the styles are `.roova-sp__map*` and
`.roova-zone-label` in `search.css`.

- **Leaflet 1.9.4, not Google Maps** (asked for directly, over the Google Maps every other map uses).
  It comes from unpkg with SRI hashes: `roova_leaflet_assets()`, patched on by
  `roova_script_integrity()` and the new `roova_style_integrity()`. **It is enqueued from inside
  `roova_search_map_section()`**, not on `wp_enqueue_scripts`, because only the template knows
  whether any area can be drawn. WordPress prints a mid-page enqueue in the footer.
- **CARTO tiles need a key now.** `light_all` without one serves an "API KEY REQUIRED" watermark on
  every tile, whatever the Referer (checked 2026-12-18). `roova_search_map_tiles()` uses CARTO with
  the Customizer's `carto_key` (Maps section, `?key=`). With no key it uses
  `tile.openstreetmap.org`, and `.roova-sp__map--grey` puts a grayscale filter on the tile pane.
  **The keyed CARTO URL has not been tested**, because there is no key yet. Filter:
  `roova_search_map_tiles`.
- **Areas only, since 1.18.1** (asked for directly: "remove prices from map, remove number of
  hotels, keep only area and make it clickable"). There are no price pins, no "update results as
  I move the map" checkbox and no empty state, and an area's label is its name alone. Clicking
  the circle *or* its label selects the area, fits the map to it and hides every other card;
  clicking it again, "Show all" or "Reset map" undoes it. The results header's count
  ("2 of 3 hotels") still follows the filter, because it describes the list.
- **An area is the hotel's first `pa_destination` term** (asked for directly). There is no boundary
  data, so each area is a circle. `roova_search_map_areas()` is pure and tested: the centre is the
  average of the placed hotels and the radius is max(450 m, farthest + 400 m). An area with no
  placed hotel gets no circle, and a list with no circle at all gets no map.
- **The label is a `<button>` passed to `bindTooltip()` as an element.** Leaflet makes tooltips
  `pointer-events: none`, so `.leaflet-tooltip.roova-zone-label` turns that back on, and the
  button calls `L.DomEvent.disableClickPropagation()` so the circle under it does not toggle the
  area a second time. Being a button also makes an area reachable from the keyboard, which a
  circle path is not. `aria-pressed` and the tooltip's `.is-active` mark the selection.
- **The script only hides server-drawn cards** (`.roova-result[data-roova-hotel]`, with a
  `.roova-result[hidden]` rule, which is the `hidden` trap). The sort stays a query argument.
- **Leaflet adds no layer to a map with no view.** So `fitAll()` runs before any layer is added,
  and every bound is computed from the data (`LatLng.toBounds( radius * 2 )`), never from drawn
  layers.
- The section is printed `hidden` and unhidden by the script, so a failed CDN leaves no grey box.
  `isolation: isolate` keeps Leaflet's z-indexes (up to 1000) under the search bar's drop-down panels.
- Verified in headless Edge at 1440 and 496: no pins and no checkbox, name-only labels, a label
  click and a circle click each narrowing the list and the chip, a second click and Reset
  restoring it, nothing scrolling sideways.

### Taxonomies

`pa_destination`, `pa_amenity`, `pa_facilities`, `pa_badge`, `pa_landmark` and `pa_landmark-category` are real WooCommerce global attributes, created
programmatically by `roova_ensure_attributes()` so the client can add terms in the UI without code.
Term meta carries the amenity icon (`roova_icon`, or `roova_icon_image` for a custom upload), the
destination tile image / colour plus its map coordinates (`roova_lat` / `roova_lng`), and a landmark's
picture, distance and Maps link (below). Icons come from
the inline SVG library in `inc/icons.php` —
`roova_icon_library()` is filterable; icons are rendered inline so they inherit `currentColor`.

`roova_amenity_icon()` resolves in three steps: the icon chosen on the term (`roova_icon_image`, then
`roova_icon`), then an **exact** case-insensitive match of the term name against an icon slug or label
(`roova_icon_slug_for_name()`), then a neutral tick. The name match is exact on purpose — a fuzzy one
would put confident, wrong pictures next to amenities.

Facilities are deliberately icon-less: they are the flat "what this hotel has" checklist rendered with
a tick above "Select your room", so a new term needs no admin work beyond adding it.

Badges are the pills in the corner of a hotel's photo in the search results, and a hotel may wear
several. An attribute rather than a fixed list in code, so the client can add "Best sale" or retire
"New" without a developer. Five ship with a fresh install — `roova_default_badges()` — and they are
seeded **only** for a Badge attribute `roova_ensure_attributes()` has just created: a site that
deleted a badge on purpose should not get it back on the next release.

The first badge on a card is drawn in gold and the rest in navy, so a hotel carrying three still has
one thing the eye lands on. Which one is first comes from the term order on Products → Attributes →
Badge, and `roova_get_badges()` sorts by that `order_{taxonomy}` meta **itself** — modern
`wc_get_product_terms()` is a thin wrapper around `wp_get_post_terms()` and does nothing with an
attribute's ordering, so leaving it to WooCommerce would gild whichever badge happened to sort first.
That sort is `roova_sort_terms_by_attribute_order()`, shared with the landmark categories —
`get_terms()` ignores the ordering just as thoroughly (`orderby => menu_order` included), so anything
that shows the client's own order has to sort for itself.

Landmarks (`roova_landmark_taxonomy()`, added at 1.11.9) are the places a hotel is near, kept as terms
so a landmark is described once and not retyped on every hotel that is beside it. A term carries its
own name and description (WordPress's own fields) plus five of the theme's, written on the term
screen in `inc/admin/amenity-icons.php` and read back through `roova_landmark_details()`:

- **Destination** (`roova_destination`) — which town it is in, a dropdown of the site's own
  `pa_destination` terms. The landmark stores the destination term's **ID**, the rule the category
  follows, and `roova_landmark_destination()` returns null for one since deleted rather than leaving
  a landmark pointing at a town nobody can see. The picker is
  `roova_landmark_destination_terms()`, **not `roova_get_destinations()`** — that one is the front
  end's list and hides a destination with no hotels, and a landmark is often the first thing written
  about a town. It has a column on the landmark list table too.
- **Category** (`roova_category`) — what kind of place it is. **Its own attribute**,
  `pa_landmark-category` (`roova_landmark_category_taxonomy()`), not a list in code: the client adds
  "Night market" under Products → Attributes → Landmark category without a developer, the rule the
  badges follow. Three ship seeded — cafe, shopping mall, restaurant, from
  `roova_default_landmark_categories()` — and, like the badges, **only for an attribute
  `roova_ensure_attributes()` has just created**. The landmark stores the category term's **ID**, and
  `roova_landmark_category()` returns null for one that has since been deleted rather than leaving a
  landmark pointing at a name nobody can see. The slug is the one WooCommerce itself derives from the
  label ("Landmark category" → `landmark-category`), so an attribute a client made by hand first is
  adopted instead of duplicated.
- **Title image** (`roova_image_id`, the same meta key a destination's tile uses) — a photo of the
  landmark itself.
- **Distance** — a number (`roova_distance`) and its unit (`roova_distance_unit`, km or m from
  `roova_landmark_units()`), kept apart so the figure stays a figure. `roova_landmark_distance_label()`
  is the one place they are put together, printing the number as typed minus trailing zeroes
  ("20.60" → "20.6 km") and **nothing at all** for a field holding a word or a negative — the save
  handler clears those rather than storing them, because "-2 km" on a hotel page is worse than silence.
- **Location** — a pasted Google Maps share link (`roova_map_link`), gated through the same
  `roova_maps_link()` the hotel's own pasted link goes through, so only `google.*` / `goo.gl` URLs
  survive. `roova_landmark_map_url()` is the one door: that link, and otherwise the landmark's **name
  as a Maps search** — never coordinates, the rule *Where "open in Google Maps" goes* sets out. This
  was asked for as a link field, and it stays one.
- **Pin** — `roova_lat` / `roova_lng`, the same two meta keys a destination term uses, so a pin is a
  pin whatever carries it. Added at 1.12.0 for the destination page's map, where they are the
  marker's position; the *link* above is still where "View on map" goes. `roova_landmark_details()`
  returns them **both or neither** — a landmark carrying one coordinate is one nobody can place, and
  it is left off the map rather than dropped on the equator, the rule `roova_map_places()` already
  follows for a town. The save handler clears a field holding anything but a number, as the
  destination's own coordinates do.
  The term screen's map picker writes them: `roova_landmark_map_picker()` calls
  `roova_admin_map_picker()`, the hotel's own picker generalised at 1.12.0 — `admin-map.js` now
  reads the field ids off the element (`data-field-lat` and friends) instead of hardcoding
  `_roova_address` and the rest, and a role named **empty** means "this screen has no such field",
  which is how the landmark screen keeps no address, zoom or place ID. The shared renderer lives in
  `inc/admin/metabox-hotel-details.php` beside its first caller, where `.roova-mappick` is
  documented.

**The destination page is what reads these terms** — see *Destination page*. A hotel's own landmarks
are still the two Popular / Nearby textareas on the Hotel Details tab (`roova_parse_landmarks()`), so
the two lists live side by side: the terms describe a *town's* landmarks, the textareas a *hotel's*.

Amenities, facilities and badges are also editable from the Hotel Details tab (`roova_attribute_picker()`), as
type-to-search multi-selects handed to WooCommerce's own select2 via the `wc-enhanced-select` class —
which is why `roova-admin-product` depends on that handle. Their selection must be written back
through `roova_set_product_attribute_terms()`, which puts them
on the **product's attribute list** — a plain `wp_set_object_terms()` is undone seconds later, because
WooCommerce's data store deletes the term relationships of any attribute taxonomy the product object
does not carry when it saves. Adding an
attribute to `roova_required_attributes()` only creates it on sites whose stored
`roova_attributes_created` differs from `ROOVA_VERSION` — bump the version or the new attribute never
appears on an existing install.

### Where "open in Google Maps" goes

`roova_hotel_map_url()` (`inc/helpers.php`) is the single answer, used by the map card
(`roova_hotel_map()`) and the "View on map" link in `single-hotel.php`'s header. In order: the
**Google Maps link** the client pasted on the Hotel Details tab (`_roova_map_link`) → the place the
address picker found (`_roova_map_place_id`, as `query_place_id` beside the name-and-address query)
→ name and address as a plain search → the coordinates, only when there is nothing else.

- **Never the coordinates when anything better exists** (asked for directly: "don't open by lat and
  long, open it by specific place or using google map share link"). A `query=3.15,101.71` link opens
  a dropped pin on a blank patch of map — no name, no photos, no reviews, no opening hours. The
  hotel's own listing is what a guest is after.
- **`roova_maps_link()` is the gate on the pasted link.** It keeps `http`/`https` URLs on Google's
  own hosts — `google.<tld>`, `goo.gl`, so `maps.app.goo.gl/…` short links and long
  `google.com/maps/place/…` ones both pass — and returns `''` for anything else. It is applied on
  save *and* through `roova_hotel_map_url()`, because this URL is printed on every page of the
  hotel.
- **The whole map is the link** (asked for directly), and **"Get directions" under it is gone**, with
  `.roova-map__link` deleted from `theme.css` with it. The anchor `.roova-map__open` is laid *over*
  `.roova-map__canvas` inside `.roova-map__frame`, not wrapped around it: the Maps script swallows
  clicks on its own tiles, and a map inside an `<a>` cannot be dragged without navigating. The cost
  is that the card no longer pans or zooms, which is the trade — it is a picture of where the hotel
  is, and one tap gets the real thing. The canvas is `aria-hidden`; the anchor carries the label.
- **The contact page goes to the same place but opens differently.** `roova_contact_place_url()` is
  its `roova_hotel_map_url()` (pasted `contact_map_link` → the office by name and address → the
  coordinates, last), and its "Get directions" button is gone with `roova_contact_directions_url()`.
  But **only the red pin opens Maps there, never the map** — asked for directly, after the whole-map
  overlay shipped. The name is dropped from the query when the address already contains it: "Roova,
  Roova Travel Sdn Bhd, Level 9…" is a worse search than either half.

### The hotel address picker

Hotel Details → Location opens with a Google map (`roova_hotel_map_picker()` in
`inc/admin/metabox-hotel-details.php`, `assets/js/admin-map.js`, styles at the foot of `admin.css`).
Searching a place, dragging the pin or clicking the map writes `_roova_address`, `_roova_lat` and
`_roova_lng`; zooming writes `_roova_map_zoom`. Asked for directly — "dynamic from Google map, not
normal static address".

**It is shared with the Landmark term screen since 1.12.0.** `roova_hotel_map_picker()` and
`roova_landmark_map_picker()` both call `roova_admin_map_picker( $args )`, and `admin-map.js` reads
which inputs to write off the element (`data-field-address`, `-lat`, `-lng`, `-zoom`, `-place`)
instead of hardcoding the hotel's ids. An **absent** role attribute means "use the hotel's id", an
**empty** one means "this screen has no such field" — that distinction is what lets the landmark
screen keep only a pin. The shared renderer lives in `inc/admin/metabox-hotel-details.php` beside its
first caller, where `.roova-mappick` is documented, and the screens it is enqueued on are the
`$map_screens` list in `inc/products/register.php`.

- **The fields are still the stored values**, and still editable. The picker only fills them in, and
  the existing save handler is untouched. An admin can tidy the formatted address Google returns,
  which is the point of not replacing the field with a read-only one.
- **Geocoding does the searching, not a Places widget.** `google.maps.Geocoder` needs no API beyond
  Geocoding, and none of the Places autocomplete widgets Google keeps deprecating (the classic
  `Autocomplete` was deprecated in 2025 for `PlaceAutocompleteElement`). Type-ahead is attached *as
  well* when the key has Places enabled and the library still carries the classic widget — picking a
  suggestion does what the Search button does, so nothing depends on it. Enter is intercepted, or it
  would save a half-filled product.
- **No key, no map.** With `maps_api_key` empty the panel prints a note linking to
  `customize.php?autofocus[section]=roova_maps` and the fields stay as they were; `admin-map.js` is
  not enqueued at all. Same rule the hotel page's own map follows.
- **A map built inside the hidden Hotel Details panel lays out at zero size**, so the script
  triggers a `resize` and re-centres the first time the tab is opened.
- `google.maps.Marker` is deprecated in favour of `AdvancedMarkerElement`, which needs a Map ID
  configured in the Google console. A theme cannot assume the client has one, so this stays on
  `Marker`, as `theme.js`'s front-end map does.
- Verified against a stand-in for the Maps API (the real script otherwise replaces `window.google`
  and the test silently exercises Google instead of this code): search → address + both
  coordinates, drag → reverse-geocoded address + coordinates, map click → coordinates, zoom → zoom
  field. The no-key note and the enqueue were checked on the real product screen.

### Hotel contact

The **reception phone** (`_roova_phone`, Hotel Details tab) is drawn by `roova_hotel_contact()` as its
own Contact card in the hotel page sidebar, under the map. The field had been stored and editable for
a long time and shown nowhere — the card is what made it mean anything.

- **No number, no card.** An empty field leaves the section off rather than printing an empty panel,
  which is why the admin description says so: a client should not have to guess what clearing it does.
- **`roova_tel_href()` keeps the digits and a leading `+` and nothing else.** A client writes the
  number to be *read* — spaces, brackets, dashes — and every one of those either does nothing in a
  dialler or stops the `tel:` link working. The number is still displayed exactly as typed; only the
  href is reduced. It returns an empty string when there are no digits at all, so a field holding
  something like "ask at the desk" is printed as plain text instead of becoming a dead link.
- **The number is gold, and that is what fixes its size and weight.** Gold on the white card measures
  3.39:1 — under AA for normal text, over the 3:1 that large text is held to. So it is set the way the
  booking box a card above sets its price: `--roova-font-body` at 1.45rem/700, which is past the
  18.66px-bold line where that threshold applies. It is also the only way to get a real bold: the
  display face is loaded at 300/400/500 only, so the 1.28rem/600 Newsreader this started as was being
  faux-bolded by the browser. Re-colour the number and the arithmetic has to be redone.

### Other hotels

`roova_other_hotels()` (in `inc/template-tags.php`) closes `single-hotel.php`, full width below
`.roova-layout`: an "Other hotels" heading and up to four hotels, drawn with the homepage's own
`roova_hotel_card()` in the same `.roova-hotels-grid`. The cards therefore link to the hotel page
through `roova_criteria_url()`, so the guest's dates and party follow the click, and they keep
the heart and the "from" price.

- **Random on every load** (`orderby => rand` through `roova_get_hotel_ids()`), with the current
  hotel left out through `post__not_in`. This is deliberately not seeded the way the results card's
  landmark is: that landmark is a fact about one hotel and has to stay put, but this row is a
  suggestion, and a new pick on every visit is the point. A page cache freezes it for the cache's
  lifetime, which is harmless.
- **A site with no other hotel draws nothing**, not an empty heading. `roova_other_hotels_count`
  (default 4) sets the size, and 0 turns it off.
- No `data-roova-reveal`: it sits below a long page, and a script that failed to load would leave
  it at `opacity: 0`.

### Destination page

One town: `inc/destination.php` owns it, `template-destination.php` renders it, and
`assets/css/destination.css` + `assets/js/destination.js` load only there — with `search.css`
alongside them, see below. Added at 1.12.0.

**Every destination link on the site lands here.** `roova_destination_url()` — the homepage mosaic
tile, the coverage map's pins and rows, the popular searches under the hero, the breadcrumb and
location line on a hotel page — now builds the destination page's URL, carrying the criteria as
before. The old behaviour is `roova_destination_search_url()`, which is what the page's own
"See all availability" opens and what `roova_destination_url()` falls back to when there is no
destination page. Changing the one function moved every link at once, which is the point of there
being one.

- **A page template on a guaranteed `/destination/` page**, not a term archive: the Destination
  attribute is registered `has_archives => false`, and turning that on would rewrite the stored
  attribute, need a permalink flush on every install and hand WooCommerce the base query.
  `roova_ensure_destination_page()` adopts, untrashes or creates the page on `after_switch_theme`
  and again once per release behind `roova_destination_version`, the shape the checkout, auth,
  account and contact pages all take. `roova_is_destination_page()` matches the **template**, the
  rule `roova_is_search_page()` and `roova_is_contact_page()` follow.
- **Each town has a path of its own, `/destination/ampang/`** (1.13.0), so a search engine sees
  twenty pages rather than one page read twenty ways. `roova_destination_rewrite_rule()` maps
  `{page-uri}/{slug}/` to `pagename={page-uri}&roova_town={slug}`. It uses **`pagename`, not
  `page_id`**: `redirect_canonical()` "corrects" a page_id request back to the bare page and throws
  the town away. `roova_destination_url()` now prints the path, with the stay still riding along as
  query arguments and the destination blanked so it is not said twice.
  `roova_destination_canonical_url()` is the bare path, with no dates, party or pill.
  `roova_destination_pretty_urls()` is false with plain permalinks, and every URL then goes back to
  `?roova_dest=`. Rewrites are reset by **deleting** `rewrite_rules`, not by flushing: the reset runs
  once per release behind `roova_destination_version`, on `after_switch_theme`, and when the
  destination page is saved. When the page was created in the same request, `init` had no page to
  write a rule for, so a flush there would bake in a rule set without it.
- **Which town comes from the URL and nowhere else** (`roova_destination_page_term()`):
  `$_GET['roova_dest']` first, so every link printed before 1.13.0 still lands, then the
  `roova_town` path query var. Never the session — the reason `roova_search_page_criteria()` gives: a destination remembered from
  last week must not decide which town a page opens on today. A slug or the town's name both resolve.
  No town, or one since deleted, draws `roova_destination_chooser()` — the homepage's own mosaic —
  rather than an error, because the URL is printed all over the site.
- **The header is `roova_contact_page_header()`**, the same function the contact page and every hotel
  page already wear. Not a copy: a fourth navy bar would be a fourth thing to keep in step, and
  `.roova-cp__bar-inner` is already in `theme.js`'s toggle selector. The **footer is `footer.php`**
  (so `roova_site_footer()`, the same footer every public page wears). `footer.php` opens with `</main>`, so the template must not close it.
- **The hotels are `roova_search_result_card()`**, the results page's own card, and `search.css`
  is enqueued here for it. That is a deliberate exception to "one stylesheet per page": a third copy
  of those rules is a third thing to keep in step, and the whole point of reusing the card is that a
  hotel reads the same on both pages. `.roova-destination-page` is named on search.css's token block
  so the card's rules and the card's tokens travel together.
- **The landmarks are the Landmark terms put in this destination**
  (`roova_landmark_terms_for_destination()`, a `roova_destination` meta query) — the category,
  picture, name, description, distance and Maps link the client wrote on each one, each line dropped
  when its field is empty. Not the hotel's Popular/Nearby textareas, which stay what they were.
- **The category pills are links (`?roova_lmcat=`), not script**, the rule the search sort and the
  review list follow. They are built from the landmarks *on the page*, so a town with no cafés is
  never offered a Cafés pill that leads nowhere; fewer than two categories draws no pills at all,
  because one pill and "All" say the same thing twice. A slug matching nothing shows everything —
  an invented value in the address bar should not make the section look empty.
- **"On the map" carries the whole town** — every hotel in the destination and every landmark in it
  (asked for directly). It is **not** the filtered list the cards above it show:
  `template-destination.php` passes `$roova_all_landmarks`, so picking "Cafés" narrows what a guest
  is reading about and leaves the map alone. (This reverses the first cut, where the map followed the
  pill; `tests/test-destination.php` asserts both halves so it cannot quietly go back.) The hotels
  come first with an `R` marker and the landmarks are numbered after them. A place with no
  coordinates is left out of the pins rather than guessed at — `roova_map_places()`'s rule — so a
  landmark can be a card up there and no marker down here until someone drops its pin.
- **Real markers, not the keyless embed** (asked for directly). `destination.js` draws one Google
  map with a numbered SVG pin per place and the rows drive it. Every row is a real `<a>` to that
  place in Google Maps first, and the script only steals a row's click *once its marker exists* — so
  with no Maps key (the script is not even enqueued), with the script blocked, or for a row whose
  place has no pin, the list still works and still gets out to a map. Inside the map column the pins
  and the card in the corner are what navigate — see the pin rule below.
  `google.maps.Marker` stays, for the reason `theme.js` and `admin-map.js` keep it:
  `AdvancedMarkerElement` needs a Map ID a theme cannot assume.
- **A pin is the way out; a row is not** (asked for directly). Clicking a marker selects its row and
  **opens that hotel or landmark in Google Maps** in a new tab — `roova_hotel_map_url()` for a hotel,
  `roova_landmark_map_url()` for a landmark, the same URL its row already points at. Clicking a row
  only selects. `window.open( url, '_blank', 'noopener' )` inside the click listener rather than
  assigning `location`: it is a user gesture so no popup blocker touches it, and the destination page
  is not thrown away to look at a map. The map around the pins stays draggable and zoomable, the
  rule the contact page's own map follows.
  A picture on the card was tried at 1.12.0 and taken out again — the card is the badge, the name
  and the detail line, and nothing else.
- **The hero is the destination term's own tile image** (`roova_image_id`) — the picture already
  chosen for the homepage mosaic, so there are not two per town to keep in step — with the term's
  **description** as the lede. No image falls back to the term's colour, and neither to navy; no
  stock photograph is invented for a town nobody has photographed. The scrim is arithmetic rather
  than a sampled screenshot, and holds for **any** photograph: against pure white the wash composites
  to `rgb(49,64,72)`, where the cream `<h1>` measures 9.88:1, the `.86` lede 7.79:1, the `.82` hotel
  count 7.24:1 and the `.72` breadcrumb 6.00:1 — all over AA. Change the wash and redo that sum.
- **Nothing on the page carries `data-roova-reveal`**, the rule the contact page follows: a script
  that failed to load must not hide the hotels.
- Its ruled eyebrow is `.roova-dp__eyebrow`, not `theme.css`'s `.roova-eyebrow--ruled` — that one is
  for dark bands and paints itself cream, which on this white page is a gold rule in front of
  nothing. `contact.css` keeps a second one for the same reason.

### Hotel page "Discover" section

`roova_hotel_discover()` (in `inc/destination.php`, called from `single-hotel.php` **just before the
reviews section**, 1.12.1) prints "Around the hotel / Discover {town}": up to three of the hotel's
destination's Landmark terms, **shuffled on every load** (`roova_hotel_discover_count` sets the
number, 0 turns it off), drawn with the destination page's own `roova_destination_landmark_card()`,
then an "Explore more in {town}" button to `roova_destination_url()`. The destination is the hotel's
first; none, or a town with no landmarks, draws nothing. `destination.css` is enqueued on hotel pages
for it (`roova_enqueue_hotel_discover_assets()`, without search.css or the map script); its tokens
and the tokens are scoped to `.roova-discover`.

### Search engines

`inc/seo.php` (1.13.0). Yoast, or whichever SEO plugin is installed, still owns titles, descriptions,
social cards and the sitemap. This file fills only the four holes a plugin cannot see into, because
they come from how the theme is built. It came out of an audit of the live site, which runs Yoast.

- **A page per town.** To Yoast, all twenty towns were one page, "Destination", with one canonical
  URL. `roova_seo_destination_meta()` gives each town:
  - a title, through **`wpseo_replacements`** (`%%title%%` becomes "Budget Hotels in Ampang | Hotel Murah Ampang" since 1.17.4), so the
    client's own title template, separator and site name stay intact;
  - a description, canonical URL and og:url, through `wpseo_metadesc`, `wpseo_canonical` and their
    og/twitter twins;
  - its tile photo, through `wpseo_add_opengraph_images`.

  The description is the term's own when it is at least 50 characters, and otherwise a sentence
  built from the hotel count. Nothing claims prices or ratings. Without an SEO plugin,
  `document_title_parts`, `get_canonical_url` and a `wp_head` meta description do the same job.
  The category pills and dates all canonicalise to the bare town path.
- **Sitemap: towns in, rooms out.** In Yoast, the room IDs go through
  `wpseo_exclude_from_sitemap_by_post_ids` and the town URLs are appended to the *page* sitemap
  through `wpseo_sitemap_page_content`. In core sitemaps, `wp_sitemaps_posts_query_args` adds a
  `product_type NOT IN room` clause, and `Roova_Sitemaps_Destinations`
  (`inc/class-roova-sitemaps-destinations.php`) is registered on `wp_sitemaps_init`, the one
  moment `WP_Sitemaps_Provider` is certain to exist. Yoast caches its sitemaps, so
  `WPSEO_Sitemaps_Cache::clear()` runs once per release behind `roova_seo_version`.
- **Utility pages: noindex, follow, and out of both sitemaps** (1.13.2). The live sitemap was listing
  cart, checkout, my-account, sign-in, sign-up, shop, two MailPoet pages and the
  product_cat/tag/brand archives. Rather than touching Yoast's own settings, which the REST API cannot
  reach and a client can undo, `roova_seo_is_hidden_request()` drives `wpseo_robots` and `wp_robots`.
  The IDs come from `roova_seo_utility_page_ids()`, which reads WooCommerce's page IDs and
  `roova_auth_page_id()`. They go through `wpseo_exclude_from_sitemap_by_post_ids` and core
  `post__not_in`. Whole types go through `wpseo_sitemap_exclude_post_type` /
  `wpseo_sitemap_exclude_taxonomy` and `wp_sitemaps_post_types` / `wp_sitemaps_taxonomies`.
  **The shop counts as a utility page**, because it is the "Find a room" list again, titled "Shop".
  Yoast also prints it as the product sitemap's archive link, which
  `wpseo_sitemap_post_type_archive_link` drops. The lists are filterable: `roova_seo_utility_page_ids`,
  `roova_seo_hidden_taxonomies`, `roova_seo_hidden_post_types`.
- **A hotel says it is a hotel.** `roova_hotel_schema_data()` is pure: it takes plain data and
  returns a schema.org `Hotel` node. `roova_hotel_schema()` gathers that data from the product, and
  it is printed as **its own `<script type="application/ld+json">`** on `wp_head` rather than as a
  Yoast graph piece, so it works with any plugin or none. It links to Yoast's WebPage through
  `mainEntityOfPage`. **A field with nothing behind it is left out, never sent blank.**
  `aggregateRating` comes **only from real reviews on this site** (`roova_hotel_review_summary()`),
  never from the stand-in score on the Hotel Details tab: Google penalises ratings that are not
  backed by reviews on the page. The price range is the cheapest to the dearest room
  (`roova_seo_price_range()`). Check-in and check-out go through `roova_seo_time()`, because the live site stores "02:00 PM" and a fresh install "15:00"; both become 24-hour time, and anything else is dropped. Filters: `roova_hotel_schema`, `roova_print_hotel_schema`.

**The live hotels' SEO titles carry a hand-typed minimum price** (2026-12-11, asked for directly as
a dashboard edit, not theme code): each hotel's Yoast title field reads
`{Hotel}, {Area} from {cheapest room} RM %%sep%% %%sitename%%` (number first, asked for directly), written through the REST API. It is
plain text, so a room price change on the live site leaves the title wrong until someone edits it.
AVANI Sepang Goldcoast Resort (product 1520, 2026-12-14) got the same treatment and more, all through
the REST API: a description in the other hotels' layout, Yoast title/description/keyphrase, the name
out of all caps, slug `avani-sepang-goldcoast-resort` (the old `…-family-suite` 301s via
`_wp_old_slug`), alt text on all 62 images, and a new **Sepang** destination (term 219). Sepang is not
in `roova_destination_gazetteer()` and its term has no `roova_lat`/`roova_lng` yet, so it has no pin
on the coverage map until someone sets them on the term screen.

**The live homepage's Yoast title and description were rewritten from Search Console data**
(2026-12-16, asked for directly, REST API on page 1272). Title: `Hotel Murah & Budget Hotels in
Selangor & KL %%sep%% %%sitename%%`; description names ARK, New Wave and De Glory and the main towns.
The previous values were `Cheap hotels in Malaysia, 30 RM Only%%sep%% %%sitename%%` / "Find the best
cheap hotels in Malaysia…". Why: the site's clicks come from hotel-name queries, the Malay generic
terms (`hotel murah`, `hotel bajet`, `hotel murah selangor`) rank top 3, and the hotels are in
Selangor rather than central KL. The focus keyphrase was left at "Cheap hotels in Malaysia". The
same data showed town queries ("hotels near batu caves", "hotel lumut", "hotel seri kembangan")
stuck on pages 2–3, which is the destination pages' job.

The homepage hero's **default copy** was changed to match, in 1.17.4: eyebrow "Selangor · KL · Lumut
· Port Dickson · Cameron Highlands", H1 "Budget hotels & hotel murah in Selangor and KL", sub-line
naming ARK, New Wave and De Glory. It was changed as defaults (both `inc/customizer.php` and
`roova_hero()`) rather than as theme mods, because theme mods cannot be written through the REST API.
That only reaches the live site because it had never saved the hero fields in the Customizer; a
saved value would win over any default. The photo band's `band_eyebrow` still defaults to "Klang
Valley & Malacca", on purpose.

**Town pages target area searches** (1.17.4, asked for directly), because the Search Console export
showed guests searching by area ("budget hotel ampang", "hotel murah ampang", "hotels near batu
caves") far more than by hotel name. `roova_destination_seo_title()` returns "Budget Hotels in
{Town} | Hotel Murah {Town}", and the destination page's `<h1>` reads "Budget hotels in {Town}"
instead of the bare name. Yoast cannot hold a title or description per town, because every town is
the one Destination page. So the keywords also went into the **term descriptions** on the live site
(2026-12-17, wc/v3 terms batch): each opening "Hotels in X" became "Budget hotels and hotel murah
in X". Batu Caves reads "Budget hotels near Batu Caves (hotel murah Batu Caves)", and Sepang got a
new opening sentence. That description is both the meta description (first 155 characters) and the
hero lede. Serendah's slug is still the misspelled `serandah`. Renaming it would break every link
already printed, because `roova_destination_page_term()` has no redirect for an old slug.

Verified on the test site, both bare and with Yoast installed:
- town titles, descriptions, canonicals and og tags, including for old `?roova_dest=` links and
  `?roova_lmcat=` pills;
- both sitemaps carrying the towns and no rooms;
- a room's 301;
- the Hotel node.

### Ad pixels

Meta and TikTok tracking come from the **official plugins** (Facebook for WooCommerce, TikTok for
WooCommerce), not theme code. That was asked for directly; the theme-setting alternative was offered
and turned down. Google is already handled by Site Kit (`GT-WKGR3CG3` and its WooCommerce events
provider on the live site, along with Google for WooCommerce). The theme's only job is to make
sure the hooks those plugins listen on fire on its own templates:

- **`single-hotel.php` fires `woocommerce_after_single_product`** (1.13.3), with
  `$GLOBALS['product']` reset to the hotel first, because the "Other hotels" cards may have left
  another one in it. It is the hook both plugins hang **ViewContent** on, and the theme's own
  template never fired it, so retargeting hotel viewers was impossible. WooCommerce core attaches
  nothing to it. Do **not** add `woocommerce_before_single_product` too: core prints the notices
  there, and they would be printed twice.
- Purchase relies on `order-received.php` still firing `woocommerce_thankyou`, and InitiateCheckout
  relies on `form-checkout.php`'s `woocommerce_before/after_checkout_form`. Every self-printed page
  calls `wp_head()` / `wp_footer()`, which is where the base pixel goes. Keep all of these.
- Verified locally with a probe mu-plugin on that hook: it printed hotel id 26 on its own page.
  `roova/README.md` §23 is the client's setup guide.

A Git Bash gotcha cost time here: `wp option update permalink_structure '/%postname%/'` from Git
Bash stores a Windows path, because MSYS rewrites the argument. Set it with
`wp eval 'update_option("permalink_structure", "/%postname%/");'` instead. `MSYS_NO_PATHCONV=1`
breaks the script's own paths.

### Flash sale

The homepage band straight under the hero's search box (1.16.0, from the "Roova Home — Flash sale"
handoff, reference only). `inc/flash-sale.php` owns all of it: the pick, the section, the AJAX
refresh, the coupon block. `front-page.php` calls `roova_flash_sale_section()` right after
`roova_hero()`. Styles are `.roova-flash*` / `.roova-flash-card*` in `theme.css` (before the
guarantees row), and `assets/js/flash-sale.js` is the countdown, enqueued on the front page only.
Decisions asked for directly: **tonight** (not the searched date), **rooms named "Double"**,
**RM30 all-in** (no tax, no VIP, no coupon), **Customizer on/off + copy, price fixed in code**.

- **The timer reads 00 : MM : SS.** The hours box is static "00" (asked for directly); an offer never runs past one hour.
- **The hour is the clock's hour**: `roova_flash_slot()` is `floor( time() / 3600 )`, so every
  visitor counts down to the same top of the hour, and nothing needs a cron.
- **The set is picked once per hour and stored** in the `roova_flash_sale` option (slot, rooms,
  previous slot, previous rooms). `roova_flash_pick()` is pure and deterministic for a slot: hotels
  ordered by `md5( slot + hotel )`, last hour's hotels moved to the back, one room per hotel by the
  same kind of hash. Two requests racing at :00 therefore store the same set. Candidates are
  published rooms matching `roova_flash_is_double()` (`/\bdouble\b/iu`, `roova_flash_room_keywords`;
  "Doubletree" does not count) with a free unit **tonight**, at a published hotel that is not
  **left out** (1.16.2): a "Flash sale — Leave this hotel out" checkbox on the Hotel Details tab
  stores `_roova_flash_exclude = yes`, read by `roova_flash_hotel_excluded()` (filter
  `roova_flash_hotel_excluded`) inside `roova_flash_candidates()`. It takes effect at the next
  hour's pick, since the current hour's set is already stored. Ticked on the live site for AVANI
  Sepang Goldcoast Resort (1520), asked for directly — its rooms are not "Double" today, so this
  is a guarantee for when one is added.
- **The flag travels inside `roova_booking['flash']`** (`slot`, `price`). The flash form posts
  `roova_flash=1`, and `Roova_Cart::booking_from_request()` hands it to `roova_flash_booking()`,
  which ignores every date, guest and quantity field in the request: tonight, 1 night, 2 adults, 1
  room. It refuses a room not in this hour's set (or last hour's, within 60 s of the turn). The same
  room booked from its hotel page has no flag, so it is priced normally. That is the whole of "flash
  is not considered on the hotel page".
- **Pricing is in `Roova_Cart::set_prices()`**: a flash line gets the stored price and
  `set_tax_status( 'none' )`. `roova_vip_cart_reductions()` returns nothing for a cart holding a flash
  line, which also suppresses checkout's member-price quote. `woocommerce_coupon_is_valid` throws
  "Coupons cannot be used on a flash sale booking." Quantity is pinned to 1 at add
  (`woocommerce_add_to_cart_quantity`), on the cart page, and in `quantity_input`.
- **A flash line is payable until 15 minutes after its hour** (`roova_flash_checkout_grace`).
  `revalidate_cart()` removes it after that with a notice. The order line carries a visible
  **Rate: Flash sale** meta, and so does the cart's item data.
- **Page caches**: the countdown is computed from the browser clock, not from the server's
  printed time. If the page's `data-slot` is older than the current hour (a cached copy, or a tab
  left open), `flash-sale.js` POSTs `action=roova_flash_sale` to admin-ajax and swaps the cards in,
  retrying at most every 5 s. That endpoint has **no nonce** on purpose: a cached homepage carries a
  stale one, and it returns the same public markup. The Book now form has no nonce for the same
  reason. The server re-validates everything.
- **The homepage prints no store notices**, so the section prints `wc_print_notices()` itself and
  the form posts to `/#flash-sale`. A refused flash booking (sold out a second ago, hour turned)
  lands back on the section with its reason.
- Copy is `roova_flash_defaults()` → Customizer section `roova_flash` (registered in
  `inc/customizer.php` behind `function_exists()`) → `roova_flash_text()`, the footer's
  single-default pattern. `flash_show` switches it off; `roova_flash_price` / `roova_flash_count`
  are developer filters only. No rooms → no section.
- Verified on the test site: a flash add with tampered quantity/dates gave 1 × tonight × 2 adults at
  $30.00, tax 0, landing on checkout; the same room from its hotel page was $210 + tax; a forged
  flag on a non-flash room was refused with the notice in the section; a coupon was refused; the
  section lays out at 1440 and 500 with nothing scrolling sideways.

### Featured resort

`inc/avani.php` (1.17.0, from the `roova-home-handoff/` v2 handoff, reference only). It has two parts,
and both point at one hotel product.
- **`roova_avani_section()`** draws the `#avani` card on the homepage, between the hotels grid and the
  mosaic: the photo on the left with a location pill, and on the right the eyebrow, the name, the
  description, three icon highlights and a "View resort" pill button.
- **`roova_avani_popup()`** prints the bottom-left promo card on `wp_footer`. Every page calls
  `wp_footer()`, including the ones that print their own document.

The styles are `.roova-avani*` / `.roova-promo*` in `theme.css`, before the guarantees row. The
popup's script is `assets/js/avani-promo.js`, enqueued only where the popup prints.

- **Which hotel:** `roova_avani_hotel_id()`. It takes the Customizer's `avani_hotel` select when that
  is a published hotel. Otherwise it takes the first hotel with "avani" in its title, so the live site
  (product 1520) needs no setup. There is also a `roova_avani_hotel_id` filter. No hotel means no
  section and no popup. The name printed is the hotel's own title unless `avani_title` is filled in.
- **The popup opens only on a reload or a fresh arrival, not on clicks between pages** (asked for
  directly, 1.17.2). `avani-promo.js` reads the Navigation Timing type: `reload` shows it,
  `back_forward` never does, and `navigate` shows it unless `document.referrer` is this site's own
  origin. So a typed URL, a bookmark, a new browser or a link from another site all count as fresh. The
  decision is client-side on purpose, because a page cache serves the same HTML for every kind of
  visit. Closing it is not remembered either, which overrides the handoff's suggestion to remember a
  dismissal, so nothing is stored. Verified in headless Edge: fresh → shown, same-site referrer →
  hidden, reload of that same page → shown. **The whole card is one link** (1.17.3, asked for
  directly): `.roova-promo__link::after` is stretched over the popup, so the eyebrow and title open the
  resort too, and `.roova-promo__close` sits above it at `z-index: 2`. It is printed `hidden`, and the script
  unhides it after `data-delay` (1200 ms, `roova_avani_popup_delay`). × and Esc close it. With the
  script blocked it never appears. `.roova-promo[hidden]` restates `display: none`, which is the
  `.roova-btn[hidden]` trap.
- **The popup is left off** the featured hotel's own page (asked for directly), and off checkout
  (including order-received and order-pay), `is_account_page()` and the auth pages, where it would sit
  over a form. `roova_avani_popup_enabled()` decides this and is filterable.
- **Copy:** `roova_avani_defaults()` → Customizer section `roova_avani` → `roova_avani_text()`. This is
  the footer's and flash sale's single-default pattern. The highlights are one textarea of
  `icon | text` lines (`roova_avani_parse_highlights()`). The icon is taken only when it is a library
  key, so an unknown word stays part of the text, with `check-circle` standing in. `waves`, `sunset` and
  `car` were added to `roova_icon_library()` for the stock three. The photo is `avani_image`, falling
  back to the bundled `assets/images/avani-resort.jpg` (the handoff's, 1200×1200).
- Both links go through `roova_criteria_url()`, so the guest's dates travel with them, as they do from
  a hotel card.
- **The footer's Explore column has an "AVANI Resort" link** (1.17.1, asked for directly), after
  Destinations, through `roova_avani_url()`. It is in `roova_footer_fallback_links( 'footer' )`, so it
  shows only while no menu is assigned to Footer column 1. That is the live site's state (checked
  2026-12-15). A client who assigns a menu there adds the link themselves.
- Verified on the test site, pointed at a test hotel because it has no AVANI:
  - the section order;
  - the popup at 24/24px, 380 wide, at 1440 and 500 with nothing scrolling sideways;
  - shown after the delay, then closed by Esc and by ×;
  - absent on the featured hotel's page and present on another hotel's.

### Contact us

How a guest reaches roova itself, rather than one of its hotels. `inc/contact.php` owns the page,
`template-contact.php` renders it, and `assets/css/contact.css` + `assets/js/contact.js` load only
there. It prints its own document behind a navy bar carrying the wordmark, the **Primary menu**, the
hamburger and the account button — the same shape as the results page's, and its inner
(`.roova-cp__bar-inner`) is in `theme.js`'s toggle selector for that reason. The sections are the
hero, the three channel cards, the office panel with its map, the page's own editor content, and the
social row.

**Every word and number on it is a Customizer setting**, under **Contact page** and **Social links**
— that was the whole request. The theme was asked for Elementor and answered with its own Customizer
section: the fields are read through `roova_option()` like every other theme option, so the page
needs no plugin and a client edits it where they already edit the homepage. Elementor, if a site
installs it, still reaches the editor content in the middle of the page.

- **Three of the fields already existed.** `contact_phone`, `contact_email` and `contact_address`
  were the footer's, and the page reuses them rather than adding a second set — a site cannot end up
  printing one number in the footer and another on the contact page. `contact_address` was widened
  from one line to a textarea. `roova_contact_address_inline()` joins its lines with commas for
  one-line slots. The footer stopped printing the address at 1.15.0 (see *Site footer*); it now
  shares the phone, WhatsApp and email instead.
- **The page is guaranteed**, the same way the checkout, auth, account and Home pages are:
  `roova_ensure_contact_page()` adopts, untrashes or creates `/contact/` on `after_switch_theme` and
  again once per release behind `roova_contact_version`, and re-asserts `_wp_page_template` on the
  page it finds — a client who assigned a different template gets the contact page back, because the
  footer links to it. `roova_contact_page_id()` insists on `publish`, and `roova_contact_url()` falls
  back to the home page, for the reason the account page's own check does: `get_permalink()` is just
  as happy to build a URL for a trashed page.
- **`roova_is_contact_page()` matches the template, not the stored ID** — the rule
  `roova_is_search_page()` and `roova_is_auth_page()` follow, so a page the client rebuilt by hand
  and assigned the template still counts.
- **A field left empty removes its card, never prints an empty one.** `roova_contact_channels()`
  returns only the channels that have a number or address behind them, and the row draws nothing at
  all when none do; the same holds for the hours, the socials and the map. A fresh install with
  nothing filled in is a page with a heading and no fabricated detail — the rule
  `roova_hotel_contact()` follows, applied to the whole page.
- **The opening hours ship empty, while the title and the intro ship with copy.** That looks
  inconsistent and is not: copy is something a client rewrites, and opening hours are a fact a guest
  turns up on. A plausible stock set ("Monday — Saturday | 9:00 am — 6:00 pm") had a fresh install
  promising the desk was staffed at nine on Saturday before anyone had said so — the same reason
  there are no default cashback offers and sign-up dropped "get a discount when you register". The
  field's description says what leaving it empty does, and carries the format example the default
  used to demonstrate.
- **A channel card is a link when its value can be one, and a plain `<div>` when it cannot.** The
  phone goes through `roova_tel_href()` (which returns nothing for a field holding words, so the
  number is then printed as text rather than made a dead link), WhatsApp through
  `https://wa.me/` + the digits only, and the email through `mailto:` **only if `is_email()` agrees**
  — a typo'd address should not become a link that opens a mail client on nothing.
- **The map is a `google.com/maps?output=embed` iframe, deliberately not the Maps JavaScript API the
  hotel pages use.** That API needs a billable key; this page needs one pin. It is built from
  `contact_lat`/`contact_lng` when **both** are numeric and from the address otherwise, so a client
  who types an address gets a map without touching coordinates and one who wants the pin exactly
  right can place it. Zoom is clamped to 1–21, the range Google accepts.
- **The office is found on a map, not typed.** `Roova_Customize_Map_Control`
  (`inc/customize-map-control.php`, `assets/js/customize-map.js`) puts the Hotel Details picker in
  the Customizer's Contact page section: search a place or drag the pin and it writes
  `contact_address`, `contact_lat`, `contact_lng` and `contact_map_zoom` **through `wp.customize`**,
  so the controls beside it update, the preview refreshes and nothing is saved until Publish. Its
  own setting is `contact_place_id`, Google's ID for the place, which `roova_contact_place_url()`
  carries as `query_place_id`. Google's one-line address is split at the commas, because the
  address setting is a textarea of one line per line. No Maps key, no map: the control prints a note
  saying where the key goes, and the script is not enqueued. Enter is intercepted — in the
  Customizer it means save.
- **The red pin opens Google Maps; the map around it does not** (asked for directly), and the "Get
  directions" button under the address is gone. That needs a *real* marker to click, so the page
  draws **two different maps**: with a Maps key and numeric `contact_lat`/`contact_lng` it prints
  `.roova-cp__map-canvas[data-roova-map][data-url]` and `theme.js`'s own map initialiser draws it,
  attaching a click on the marker that opens `data-url`. The map stays draggable and zoomable. With
  no key or no pin it falls back to the keyless `output=embed` iframe, whose marker is inside the
  frame where no click of ours can reach it — that one carries a small `.roova-cp__map-open` link in
  the corner instead, which is the only thing on it that navigates. A hotel page sets no `data-url`,
  so its marker stays inert and its whole-card link keeps working.
- **The map card sits top *right*, not the design's bottom left**, clear of that credit. It is
  `pointer-events: none` over the link, so a click on the card opens Maps like any other. Its text
  is the first two address lines rather than a field of its own — the design's "6 min walk from
  Jelatek LRT" is a fact about one particular office, not something a theme can know.
- **Nothing on this page carries `data-roova-reveal`.** `theme.css` paints anything that does at
  `opacity: 0` until `theme.js` adds `.is-revealed`, and on a page whose entire job is to carry a
  phone number, an address and a map, a script that failed to load would hide exactly what the
  visitor came for. The homepage can afford to lose an animation; this page cannot afford to lose its
  content.
- **"Copy address" is rendered `hidden` and unhidden by `contact.js`**, because copying cannot be
  done without a script and a dead button is worse than none. That needs `.roova-btn[hidden]` in
  `theme.css`: an author `display` beats the UA stylesheet's `[hidden] { display: none }` whatever
  the specificity, so `.roova-btn`'s `inline-flex` drew the button anyway and every script-blocked
  visitor got exactly the dead button this avoids. Fixed at 1.12.0 — anything here given a
  `display` has to say what `hidden` means for it, as `.roova-panel`, `.roova-modal` and the account
  panels already do. It tries
  `navigator.clipboard.writeText()` and falls back to a selected textarea plus `document.execCommand`
  — and the fallback has to be chained onto the promise's **rejection**, not just the API's absence:
  `writeText` exists and refuses in an unfocused document, which left the button doing nothing at
  all. (Which is also why proving it works in the test harness needs
  `Emulation.setFocusEmulationEnabled` and `Browser.grantPermissions`.)
- **The brand glyphs are their own function.** `roova_social_icon()` exists beside `roova_icon()`
  because the library's icons are hardcoded `fill="none" stroke="currentColor"` line art and a
  brand mark is a filled path — rendering Instagram through the normal library gives an invisible
  icon. `roova_social_networks()` is the one list of the six networks, and `inc/customizer.php` loops
  it to register the fields, so adding a seventh is one array entry (guarded with `function_exists()`
  there, because the customizer file loads before `inc/contact.php`).
- The section headings and the channel notes are ordinary translatable strings, not settings — the
  client asked for the title, the copy, the numbers, the map and the socials to be editable, and
  inventing settings for the rest would have handed them a wall of fields.

### About us

Who Roova Holidays is and the group behind it (ARK DE GLORY Hotels Group). Added at 1.14.0 from
the `Roova About Us` design handoff, which is reference only and not in the repo.
- `inc/about.php` owns the page.
- `template-about.php` renders it.
- `assets/css/about.css` is its only asset. There is no script: the one animation, `roova-ap-rise`
  on the hero copy and the lockup, is CSS, and it is switched off under `prefers-reduced-motion`.
- Every class is `.roova-ap__*`.

The sections, top to bottom:
1. The hero is split navy | cream. The cream half carries the logo lockup between two gold rings
   and a teal glow.
2. "Who we are", beside the parent-group card.
3. "Why book direct", a numbered two-column list.
4. A navy band: the promise, then the vision.
5. Nine service cards.
6. The page's editor content.
7. The "Ready when you are" panel.

- **The page is guaranteed:**
  - `roova_ensure_about_page()` adopts, untrashes or creates `/about/` on `after_switch_theme`.
  - It runs again once per release behind `roova_about_version`.
  - The page ID is stored in `roova_about_page_id`.
  - `roova_about_page_id()` insists on `publish`.
  - `roova_is_about_page()` matches the **template**.
  - This is the contact page's shape. The page is not put in any menu; the client adds it.
- **Every word on the page is a Customizer setting** under *About page*. This was asked for
  directly: "Customizer: all text". The stock copy is the handoff's, and it lives in **one** place:
  - `roova_about_defaults()` holds it.
  - `inc/customizer.php` loops over that function to register the settings.
  - `roova_about_text()` falls back to the same function.

  So the `get_theme_mod()` double-default trap cannot open here. `roova_about_text()` trims, and a
  stored empty string wins over the default, so a cleared field removes its line. Section headings
  printed as eyebrows ("Who we are", "Our parent group" and so on) are translatable strings, not
  settings.
- **The two lists are textareas, one item per line**, the format `contact_hours` and the popular
  searches already use. Both go through `roova_about_rows()`.
  - `about_why` is `Title | text`. `roova_about_why()` numbers the items itself (`01`…), so
    deleting a line renumbers the rest.
  - `about_services` is `icon | Title | text`, with the icon optional. In
    `roova_about_services()`:
    - a first part is only taken as an icon when it is a key of `roova_icon_library()` **and**
      something follows it;
    - an unknown word is kept as the title, so a typo never eats a heading;
    - an icon-less card gets `check-circle`, the neutral fallback the amenity icons use;
    - an empty icon slot (`| Title | text`) is dropped.

  A pipe inside the text survives. `tests/test-about.php` covers all of it.
- **"Who we are" splits into paragraphs at blank lines** (`roova_about_paragraphs()`), and the
  Customizer description says so.
- **The logo is `about_logo`, with the bundled `assets/images/about-logo.png` as fallback** (1.17.5,
  asked for directly). That file is the blue-green R/arrow/bed mark the client supplied, trimmed,
  with its white background made transparent, at 400×400. It is drawn at 168px. It is its own
  file on purpose: the footer still falls back to `roova-mark.png`. It is not `the_custom_logo()`, for the reason
  `auth_logo` is not: the header's logo is the reversed-out one, and it would vanish on cream.
- **The closing panel also has a "Join us" button to the careers page** (asked for directly), drawn only while that page is published.
- **"Contact us" in the closing panel is drawn only while the contact page is published.**
  `roova_contact_url()` falls back to the home page, and a button labelled Contact that opens the
  homepage is worse than none. "Find a hotel" is `roova_search_url()`.
- **The hero copy lines up with the 1120px column below it.** Its left padding is
  `max(40px, calc(50vw - 520px))`, rather than a `max-width` pushed right. The navy half still
  bleeds to the window's edge.
- Nothing carries `data-roova-reveal`, the contact page's rule.
- Its eyebrow is `.roova-ap__eyebrow`, not `.roova-eyebrow--ruled`, for the destination page's
  reason. There is a `--dark` variant for the navy band.
- Verified on the test site at 1440 and in the narrowest headless window (496px; Edge will not go
  smaller):
  - all 9 services and 5 reasons render;
  - the hero h1 shares its left edge with the sections below at 1440, 1100 and 496;
  - nothing scrolls sideways; the 560px ring is clipped by `.roova-ap__brand`.

### Join us (careers)

`inc/careers.php` (1.19.0, from the `roova-join-us-handoff/` handoff, reference only) renders the
page through `template-careers.php`, with `assets/css/careers.css` and `assets/js/careers.js`
loaded only there. `inc/admin/careers-admin.php` holds the dashboard screens. Decisions asked for
directly: **applications stored by the theme, no form plugin**; **one plain-text description per
job, no duties/requirements lists**; **a real URL per job**; **no general "send your CV"
application** (the handoff's `general` pseudo-job is gone, and the empty state says "Try another
team or location" only).

- **Two post types under a "Careers" menu.** `roova_job` is public: title, a single
  `roova_job_team` category (non-public taxonomy, chosen from a select in the *Job details* box,
  because `meta_box_cb` is off), `_roova_job_description` (plain textarea), `_roova_job_location`
  (a `pa_destination` term ID) and `_roova_job_shift` (`day | night | office`). Every job is
  full-time, which is `roova_careers_type_label()`, not a field. `roova_application` is not
  public and has `create_posts => do_not_allow`, so only the form makes one. Its edit screen is
  read-only (details box, plus Reply / Delete in place of the publish box).
- **A job's URL is the page's path plus its slug** (`/join-us/front-desk-executive/`). The CPT's
  rewrite slug is `get_page_uri()` of the Join us page, and `roova_careers_template()` routes
  `is_singular( 'roova_job' )` to `template-careers.php`, which draws the page with that job's
  popup open. The rules are reset by deleting `rewrite_rules` in `roova_careers_setup()`, once per
  release behind `roova_careers_version`, and when the page is saved. The share links, the
  popup's URL (`history.replaceState`) and Yoast's job sitemap all use that URL.
- **Link previews.** With Yoast, a job's empty meta description is filled with its summary
  (`wpseo_metadesc` / og / twitter), and the hero photo is added as the og:image. Without an SEO
  plugin, `roova_careers_meta_tags()` prints description, og:* and twitter:card itself. The
  summary is the description's first paragraph, cut at a word near 180 characters
  (`roova_careers_summary()`).
- **The page works with the script blocked**, the theme's usual rule. Team chips are links
  (`?roova_team=`) and the location is a GET form (`?roova_loc=`), filtered on the server by
  `roova_careers_filter()`. Job titles and Apply are links to the job's own URL, and the popup
  form posts there. The script does the same in place: it hides rows, recounts the chips (counts
  are within the selected location), opens the popup, and posts the form to admin-ajax
  (`roova_job_apply`). The share toggle, Copy link and More options (`navigator.share`) are
  printed `hidden` and unhidden by the script.
- **One popup for every job.** `roova_careers_popup()` prints every job's details panel (only one
  shown) and one form whose `job_id` and `action` the script swaps. Escape closes an open share
  menu first, then the popup. Tab is trapped inside, focus goes to the close button and back to
  the opener, and the overlay click closes it. `.roova-cr-locked` on `<body>` stops the page
  scrolling, and is printed server-side when the popup is drawn open.
- **No nonce on the form, on purpose.** The page is cached (LiteSpeed on the live site), and a
  cached nonce would turn real applicants away. The form is anonymous, so a forged post can do
  nothing a real one cannot. A hidden honeypot field (`website`, answered with a fake success)
  and a limit of 5 successful applications per IP per hour (`roova_careers_rate_limit`,
  transient keyed on a salted hash of the IP) keep bots out instead.
- **Validation lives in one place.** `roova_careers_validate()` is pure. `roova_careers_messages()`
  is handed to the script, which repeats the rules word for word. Errors show only after the
  first submit. The server then also checks the file's content with
  `wp_check_filetype_and_ext()` (pdf/doc/docx, 5 MB, `roova_careers_max_cv_bytes`).
- **The script-blocked path:** success redirects to `?roova_applied={token}`, a 15-minute
  transient naming the first name, role and email, so a reload cannot repost. That response and
  any error re-render send no-cache headers and `litespeed_control_set_nocache`, because they
  carry someone's name and email. Errors and typed values go through `roova_careers_state()`, the
  `roova_auth_state()` shape.
- **CVs are not in the media library.** They go to `uploads/roova-applications/` with a
  deny-all `.htaccess`, an empty `index.php` and a random 20-character filename prefix (so nginx,
  which ignores .htaccess, still cannot be guessed at). They are downloaded only through
  `admin-post.php?action=roova_application_cv`, which checks a nonce and `edit_post`.
  `before_delete_post` deletes the file with its application.
- **Applications are deleted after 12 months** by the daily `roova_careers_cleanup` cron
  (`roova_careers_retention_months`, 0 keeps everything), because the consent text promises it.
  A client who edits that text should have the period changed to match.
- **Emails:** the team gets each application at the Customizer's `careers_email` (falling back to
  the admin email) with the CV attached and `Reply-To` set to the applicant. The applicant gets a
  plain "we received it" email. Locally each application takes about 3 s, which is the two
  `wp_mail()` calls.
- **Copy** is `roova_careers_defaults()` → Customizer section *Join us page* →
  `roova_careers_text()`, the About page's single-default pattern. Benefits are
  `icon | Title | text` lines read by `roova_about_services()`, and steps are `Title | text` lines
  read by `roova_about_why()`, so the parsers are reused rather than copied (which is why
  `inc/careers.php` loads after `inc/about.php`). `careers_reply_days` feeds the note, the success
  line and the email. The hero's hotel count (`roova_get_hotel_ids()`) and areas count (destinations with a hotel, `roova_get_destinations()`, 21 on the live site on 2026-12-22, asked for directly) are live and each hidden at 0.
  The photo is `careers_image`, falling back to the bundled `checkout.jpg`. All the stock text is
  the handoff's placeholder copy and needs HR's sign-off.
- Icons added to `roova_icon_library()`: `trending-up`, `graduation-cap`, `utensils`, `award`,
  `sun-moon`, `share-2`, `share`, `arrow-down`, `send`, `upload`, `link`. `whatsapp` and
  `telegram` were added to `roova_social_icon()` (not to `roova_social_networks()`, so they
  are not social account fields). The AVANI promo popup is kept off the careers page.
- **Open roles sit on a full-width sand band** (`.roova-cr__band`, `--roova-sand`, asked for directly), so `template-careers.php` splits the column into `--top` (benefits), the band (roles) and `--bottom` (steps, editor content). The band has no `overflow`, so the last row's share menu can hang past its bottom edge.
- The footer's Company fallback column gained a "Careers" link (asked for directly) while the page is published. The live site has no menu in that column (checked 2026-12-22), so it shows there.
- Verified on the test site:
  - the page and a job URL, with the popup open server-side and the og tags printed;
  - filters both ways, with chip counts per location;
  - share menu, Esc and focus handling;
  - client errors, then an AJAX application landing in the thank-you panel;
  - the no-JS post: errors kept with typed values, success redirect with no-cache headers;
  - a fake PDF refused by the content check;
  - the rate limit tripping;
  - both emails (the team's with the attachment);
  - the admin list, filter, view and CV download (400 when logged out);
  - layout at 1440 and 496 with nothing scrolling sideways.

### Site footer

`roova_site_footer()` in `inc/footer.php` draws it (1.15.0, from the `design_handoff_roova_footer`
handoff). `footer.php` calls it. So do `template-search.php` and `template-contact.php`, in place of
the slim `.roova-sp__foot` / `.roova-cp__foot` footers they used to print, whose CSS is gone (asked
for directly: "every public page"). Checkout, the auth pages, the account pages and the confirmation
keep their own footers. The styles are `.roova-footer*` under *Footer* in `theme.css`, which every
one of those pages loads.

The layout:
- Navy, in its own 1280px column.
- The brand: the logo in a cream tile, the name, the gold line under it, the description and the
  round social icons.
- Three link columns.
- Guest support.
- A bottom bar with the copyright and the legal links.

- **Every word is a Customizer setting** under *Footer*. `roova_footer_defaults()` holds the stock
  copy, `inc/customizer.php` loops over it to register the settings, and `roova_footer_text()` falls
  back to it. That is the About page's rule, so the double-default trap cannot open. A stored empty
  string hides its line. `footer_tagline` and `footer_heading_1..3` kept their keys, so a site that
  saved them keeps its own text. The new defaults are the handoff's: Explore / Company / Your account.
  `footer_note` ("Made in Malaysia") is gone, because the design has no place for it.
- **The logo is `footer_logo`**, falling back to the bundled `assets/images/roova-mark.png`, which
  is byte-for-byte the handoff's `roova-logo.png`. It is loaded eagerly; lazy loading left the tile
  blank in a headless screenshot.
- **A column is its menu location when one is assigned, and the theme's own pages when not**
  (asked for directly). The fallbacks are `roova_footer_fallback_links()`:
  - A link whose page is not published, or whose feature is off, is left out rather than sent home.
    Company draws nothing at all with neither page.
  - Sign in and Create account are for signed-out visitors only, and Create account also needs
    `roova_registration_open()`.
  - The handoff's **Landmarks** link is not drawn, because there is no landmarks page to link to.
  - The account links are `?tab=` URLs (`roova_account_tab_url()`), not the handoff's `#vip` hash.
    The account page already routes by query argument.
  - The list is filterable: `roova_footer_fallback_links`.
- **Guest support is `roova_contact_channels()`**, the Contact page's own phone, WhatsApp and email.
  Each shows its value except WhatsApp, which reads `footer_whatsapp_label` ("WhatsApp us"). A
  channel whose value cannot be a link is left out. The column drops entirely with no channels and no
  status line. The socials are `roova_contact_socials()` with `roova_social_icon()`'s glyphs, which
  are the handoff's paths.
- **The legal links are three label + URL settings** (asked for directly; a menu location was offered
  and turned down). A link with no URL is not drawn, which is the state a fresh install ships in.
  "Cookie settings" is whatever URL the client pastes, typically a consent manager's `#` anchor.
- **The widget area `roova-footer` still prints**, between the grid and the bottom bar. The live
  site has nothing in it. A fresh WordPress install puts Archives and Categories there, which is why
  the test site shows them.
- `.roova-footer__links > li` is `display: flex`. Without it, the li's 16px body strut spaces the
  links 37px apart against the design's 30px.
- Responsive: 5 columns, then 3 at ≤960px (the brand takes a row), then 2 at ≤600px (Guest support
  takes a row, side padding 22px). Verified on the home, results, contact and destination pages at
  1440 and 496: nothing scrolls sideways.

### Templates

`single-hotel.php` is routed by `template_include` (not a WooCommerce template override).
`template-search.php` is a page template that prints its own document; the "Find a room" page is
created on activation and its ID stored in the `roova_search_page_id` option. See *Search results*. `woocommerce.php` wraps cart/checkout/account pages —
its 1180px column is the `.roova-woocommerce` rule, because WooCommerce's own wrapper hooks (and so
`.roova-wc-page`) do not fire on every one of those pages.
Reusable markup lives in `inc/template-tags.php` as `roova_*` functions, not in template partials.

`checkout.php` is the one page that is not: it prints its own `<html>` document, because the design
strips the header down to a wordmark and a padlock. See *Checkout*.

`template-signin.php` and `template-signup.php` are page templates that print their own documents too,
for the same reason. See *Accounts*.

`account.php` is the fourth: not a page template but a file `template_include` routes the My account
*dashboard* to, printing its own document as well. See *My account*.

`view-order.php` is the fifth, routed the same way from WooCommerce's **view-order** endpoint — the
one endpoint under My account the theme draws itself. See *View order*. Every other endpoint
(edit-address, payment-methods, lost-password, customer-logout) still goes through `woocommerce.php`.

`order-received.php` is the sixth, routed from the confirmation at `template_include` **priority 110**
— above `roova_checkout_template()`'s 100, because `is_checkout()` is true there too and checkout
would otherwise claim it first. See *Order received*.

`template-search.php` is the seventh — a page template again, like the two auth pages. See
*Search results*.

`template-contact.php` is the eighth, a page template too, and the only one of them that renders the
page's **own editor content** (in `.roova-prose`) between the sections it draws — a contact page is
the one a client is most likely to want to add a paragraph to. See *Contact us*.

`template-destination.php` is the ninth, and the only half-exception: it prints its own `<head>` and
its own navy header (the contact page's, through `roova_contact_page_header()`), then hands the
bottom of the page to `get_footer()` — this is a browsing page, and `footer.php`'s three menu columns
are the way on to the rest of the site. Because `footer.php` opens with `</main>`, the template must
not close it. It renders the page's editor content too, under its sections. See *Destination page*.

`template-about.php` is the tenth, and it is built the same way as the destination page: its own
`<head>`, `roova_contact_page_header()`, then `get_footer()`. It does not close `<main>`, and it
renders the page's editor content above its closing panel. See *About us*.

`template-careers.php` is the eleventh, built the same way. It is also what a single `roova_job`
URL renders, through `roova_careers_template()`, so the page's editor content is drawn only when
`is_page()`. See *Join us*.

`header.php` and `footer.php` are shared by every other page. `header.php` prints the site name
through `roova_wordmark()`, which picks out a domain suffix in gold ("roova**.my**"). `footer.php`
is `</main>` + `roova_site_footer()` + the room modal + `wp_footer()`; see *Site footer*.

**A hotel page wears the contact page's navy bar instead** (asked for directly, as "exactly like
the contact page"). `header.php` checks `roova_is_hotel_page()` (in `inc/helpers.php`, also what
`roova_body_classes()` reads) and prints `roova_contact_page_header()`. That is the same function,
not a copy, so the two bars cannot drift apart. Because of that, the bar's CSS (the `.roova-cp__bar*`,
logo, tagline, menu, toggle and account-button rules, plus their 900px and 720px pieces) moved from
`contact.css` into `theme.css` under *Navy header*: theme.css is the one stylesheet both pages load.
Keep the class names as they are; `theme.js`'s toggle selector already lists `.roova-cp__bar-inner`.
The rest of the hotel page (breadcrumb, footer) still comes from `header.php` / `footer.php`.

Everywhere else the header has two states, decided by `$roova_over_hero` (front page, not paged):

- **Over the hero** (`.roova-nav--over`) — lifted out of the flow with `position: absolute` and laid
  on the photograph, so the hero runs to the very top of the window. Everything in it turns cream —
  the menu links at `.9` rather than the `.78` the navy bars use, because those sit on a solid
  `--roova-deep` and this sits on a photograph the client replaces. Against the lightest pixel behind
  the menu on the bundled hero that measures 4.58:1, over AA for 14px text; `.8` gave 4.00 and failed
  it. Change the hero photo and re-check, the same rule the checkout banner and the auth scrims
  follow: hide `.roova-nav__menu`, screenshot the band, sample the strip the menu occupies. The menu
  pair also carries `.roova-nav` twice — see the specificity trap above.
- **Everywhere else** — in flow, transparent over the cream page, with a hairline underneath.

It is **never sticky and never has its own background**, and the hero is **full bleed with square
corners**. That is a deliberate departure from the handoff (which draws a sticky translucent cream bar
above a 28px-rounded hero panel inset by 20px) — asked for directly, so don't "restore" it. The panel
carries the header's height in its `min-height` (700px, against the spec's 620px) so the composition
keeps its proportions.

The right of the header is `roova_account_control()`: one `.roova-btn--nav`, reading **"Sign in"** for a
visitor and **"Manage account"** for a member, so the corner keeps its shape when someone signs in. It
replaced a "Manage booking" button that sent both to the same place — which for a signed-out guest was
a login form with no context. There is still no cart link; see *One booking per cart*.

### Accounts

`inc/auth.php` owns the two pages, `template-signin.php` / `template-signup.php` render them, and
`assets/css/auth.css` + `assets/js/auth.js` load only there. WordPress and WooCommerce both ship login
forms and neither can be laid out to the handoff without fighting its markup, so the theme owns the
pages — but **not the authentication**: that is still `wp_signon()` and `wc_create_new_customer()`.

- **Both pages print their own document**, like `checkout.php`: the design's whole header is the
  wordmark, and nothing on the page should lead anywhere but into the account or the other form.
- **The pages are created on activation** (`roova_create_auth_pages()`, options `roova_signin_page_id` /
  `roova_signup_page_id`), and re-checked on `admin_init` once per release behind `roova_auth_version` —
  the same shape as the checkout page's setup, and for the same reason: `after_switch_theme` never
  fires for a theme updated in place. A page that already exists is adopted, never rewritten.
- **`roova_is_auth_page()` matches the template, not the option**, so a page the client rebuilt by
  hand and assigned the template still counts.
- **Errors and typed values live in `roova_auth_state()`**, a static filled by the handler on
  `template_redirect` (priority 5) and read by the template moments later in the same request. Nothing
  survives a redirect, and nothing should — passwords are never carried back into the form.
- **The nonces on these forms pin the logged-out user to 0**, through `roova_auth_nonce_field()` and
  `roova_auth_verify_nonce()`, and every auth form uses them instead of `wp_nonce_field()` /
  `wp_verify_nonce()` directly. A logged-out nonce is built against "user 0" — but WooCommerce
  swaps that for its **session customer id** (`nonce_user_logged_out`), so a cart session starting
  or ending between a form being drawn and posted changes who the nonce belongs to and the form
  comes back as *"That form had expired."* Adding a room in another tab is enough; on WooCommerce
  before 5.3-ish, which applied the swap to every action rather than its own, simply touching the
  cart was. Pinning at both ends makes the nonce depend on the action and the clock alone, which is
  what WordPress does for anonymous forms anyway. It is not a weakening: a forged or missing nonce
  is still refused.
- **Every rule is checked twice**, in `inc/auth.php` and again in `auth.js`, deliberately word for
  word: a guest must never read one message in the browser and a different one after the round trip.
  The forms work with the script blocked. `novalidate` is on both, so the browser's own bubbles never
  compete with the theme's messages.
- **A signed-out visitor at My account is redirected to sign in** and back afterwards, so the site only
  ever shows one login form. WooCommerce *endpoints* are exempt — lost-password and reset-password have
  to work while signed out. `roova_redirect_account_to_signin` turns it off.
- **`redirect_to` goes through `wp_validate_redirect()`**, or the sign-in page is an open redirect.
- **`roova_registration_open()` reads the theme's own Customizer switch and nothing else**, default on.
  It used to read WooCommerce's "Allow customers to create an account" — **the wrong gate**: that option
  decides whether WooCommerce prints a registration form on *its* account page, and
  `wc_create_new_customer()`, which is what this page calls, never consults it (check
  `wc-user-functions.php` — it validates email, username and password, nothing else). Borrowing it shipped
  the sign-up page closed on every store still at WooCommerce's default, for a reason that had nothing to
  do with the page, and led to a worse second mistake: writing to that store setting on activation to work
  around it. Both are gone — the theme does not touch anyone else's settings, and the page is open unless
  this site says otherwise. When it *is* closed, `roova_registration_closed_reason()` tells an admin which
  of the two things did it, the setting or the `roova_registration_open` filter.
- A field with anything beside its value — the eye toggle, the confirm tick — has to be laid out as a
  flex row (`.roova-field--password`, `.roova-field--match`), or that element wraps under the input and
  the box grows a line taller than every other field on the page.
- **The logo is `auth_logo`, deliberately not `the_custom_logo()`.** The header's logo is chosen to sit
  on the hero photograph, so it is usually the reversed-out light version of a mark — invisible against
  the white form column here. `roova_auth_wordmark()` reads its own setting, falls back to the bundled
  full-colour `assets/images/logo.png`, and only then to the site name as text. Sized by height (72px,
  56px on mobile) because the lockup's own aspect decides how wide it lands.
- **A photo per page**, `auth_signin_image` / `auth_signup_image`, falling back to the bundled
  `auth-signin.jpg` (Petronas Towers) and `auth-signup.jpg` (Batu Caves). Two settings, not one: the
  pages are seen one after the other, and the same picture twice reads as a page that failed to change.
  Both bundled files are **smaller than the panel** (452×678 and 510×601 against the handoff's
  ~700×900), so they scale up and soften — the client's own photography is the fix, not upscaling.
- **Both scrims are measured, not styled by eye.** The handoff's wash (`.86 → .34 → .12`) assumes a
  photograph already dark where the words sit; the towers put lit city blocks straight behind the
  figures and the 12px stat labels measured 4.29:1 — under AA. The panel wash is deeper here
  (`.93 → .46 → .14`), and the ≤1024px band, which squeezes the whole gradient into 180px, gets a
  flatter one again (`.92 → .8 → .62`). Worst-pixel readings with the bundled photos: sign in
  5.98 / 11.68 / 5.14, sign up 7.94 / 11.00 / 5.46, bands 9.65 and 10.64. Same rule as the checkout
  banner — **change either photo and re-check**: hide `.roova-auth__panel-inner`, screenshot, and sample
  the lightest pixel under each text box (`.testenv/ratio.js` does the arithmetic).

One copy departure from the handoff, a Customizer default: sign-up's panel line drops "get a discount
when you register", a claim only the client can make good on. The handoff's "we've sent a
verification link" screen used to be the other one — it was cut for being a banner about something
that had not happened. It is now the truth; see *Email confirmation*.

### Email confirmation

`inc/verification.php`. Signing up creates the account and **does not sign anyone in**: the address
gets a link, and opening it is what proves the inbox is theirs. Until then
`roova_block_unverified_login()` refuses the sign-in outright — on `wp_authenticate_user`, so the
password is still checked but no cookie is ever set, and wp-login.php is covered as well as the
theme's own form. Opening the link marks the address confirmed **and signs them in**, which is the
whole point of confirming it.

The sign-up form's "Confirm email address" field is gone with it: re-typing an address catches a
slip of the fingers, and a link that only arrives at the real inbox catches everything.

- **Only accounts made through this flow are ever held back.** `roova_user_is_verified()` treats an
  account with no pending flag as confirmed, so switching this on cannot lock out a site's existing
  members — they have already proved the address by using it. Turning the feature on for older
  accounts is a filter (`roova_account_email_verified`), never a default.
- **Only the token's hash is stored**, with an expiry, and it is spent on use — a password reset's
  shape, because here the inbox is the credential. `hash_equals`, not `===`.
- **A spent link opened by a confirmed member reads as success, not an error.** That is someone who
  clicked twice or opened it on a second device, and telling them something failed would be a lie.
- **Resending is a POST, never a link.** A GET that sends email is a thing a prefetch triggers. The
  form is a sibling of the sign-in form, never nested inside it — the trap the checkout summary
  avoids for the same reason.
- **Resending answers identically whether or not there was anything to send**, or the form becomes a
  way to find out which addresses have accounts.
- **The store's own welcome email is held back while confirmation is on.** Two emails a second
  apart, one of them saying an account is ready when it is not, is worse than either; the
  confirmation email is the welcome.
- `roova_require_email_verification` turns the whole thing off, and sign-up goes back to signing the
  new member straight in.

### My account

WooCommerce's My account page keeps the URL, the login gate and the endpoint router. What the theme
replaces is the **dashboard view**: `roova_account_template()` sends it to `account.php`, which prints
its own document, for the reason checkout and the auth pages do — the design's whole header is a
wordmark, the member's tier and a way out.

**The page itself is guaranteed.** `roova_ensure_account_page()` adopts, untrashes or creates the My
account page on `after_switch_theme` and again once per release, exactly as the checkout page's own
check does — and for a stronger reason: this page is the header's "Manage account" button, where
signing in returns to, and where the email confirmation link finally lands. Without it all three
are a 404, because **`wc_get_page_permalink()` builds a URL for a trashed page just as happily as
for a live one** (`?page_id=8`). `roova_account_url()` therefore checks the page is *published*
rather than merely pointed at, and falls back to the home page; `roova_auth_page_id()` does the
same for the two auth pages, so a trashed sign-in page cannot end up baked into a confirmation
email as a dead link.

**Only the dashboard.** `roova_is_account_dashboard()` is false for every WooCommerce *endpoint*, so
edit-address, payment-methods, lost-password and customer-logout keep WooCommerce's own screens
inside `header.php`/`footer.php` — that is what keeps the parts that have to work while signed out
working. view-order is the one exception, and it is a *separate* takeover with its own predicate
(`roova_is_view_order()`); the dashboard's assets and form handlers still stay off there. See
*View order*. `roova_use_account_template` turns the dashboard takeover off.

The six panels are all rendered server-side and shown one at a time by `assets/js/account.js`. Each
tab is a real link to its own `?tab=` URL as well as a button, so every tab is reachable with the
script blocked, and a save can redirect back to the tab it came from. `inc/account.php` holds the
routing, the data and the form handlers; `inc/account-tabs.php` holds the markup.

**The forms reuse `roova_auth_field()` and the auth state.** The field shell is the same one the
sign-in and sign-up pages are built from, down to the borderless input inside its label, so the
account page pushes its errors and typed values into `roova_auth_state()` rather than inventing a
second store. Success is always a redirect (`roova_account_redirect()`) — a reload must never repost
a password change or a review.

- **Profile** prefills from the user record and writes back to the same keys checkout prefills itself
  from (`billing_first_name`, `billing_last_name`, `billing_phone`) — see *Checkout*. A password
  change calls `wp_set_password()`, **which destroys every session including this one**, so the
  handler signs the member straight back in; without that, saving a password throws them out of the
  page they were standing on.
- **Bookings** are one row per *booking line* (`roova_account_stays()`), read from the line's own
  `_roova_booking` meta rather than the bookings table: the meta is what the order was placed on and
  it outlives a cleaned-up booking row. Sorted by check-in date, newest first. The design draws three
  status chips; there is a fourth, **Payment due**, because an unpaid order is not an upcoming stay
  and telling a guest their room is booked when it is one failed payment from being released is the
  one thing this page must not do. Every card's button opens the order page
  (`roova_account_stay_action()`) — a card is the summary, that page is the detail. An unpaid one is
  the exception and says "Pay now", because nothing matters more than paying for it. A completed
  stay used to say "Book again" and go straight to the hotel, which was the one route that skipped
  the order page; re-booking now lives *on* it. See *View order*.
- **The state is `roova_account_stay_status()`, and every surface reads it**: this tab, the order
  page, the confirmation, who may review, VIP and cashback. Cancelled/refunded/failed → cancelled;
  unpaid → payment; **an order set to "Completed" in the dashboard → completed, whatever the
  dates**; otherwise the calendar decides (check-out on or before today → completed). The Completed
  rule was added because a booking closed off by hand before its check-out date (an early departure)
  kept reading "Upcoming" on the site. The site now follows the front desk. The cost is that an
  admin who uses Completed to mean "confirmed" tells the guest the stay already happened, opens the
  review form early and counts it toward VIP and cashback (earned on the check-out date); the client
  README says not to. The booking row stays `confirmed` (`Roova_Orders::map_status()`), so the room
  is not released for the unused nights. `tests/test-stay-status.php` covers all of it.
- **VIP** counts *completed* stays only. The hero's "stays booked" figure is the looser count —
  everything that is neither cancelled nor unpaid.
- **Cashback rewards** is the sixth tab, last in the strip, and the hero grew a second stat beside
  "Stays booked" for its available balance. See *Cashback rewards*.

### View order

One booking, written out in full: `inc/order.php` routes WooCommerce's **view-order** endpoint to
`view-order.php`, which prints its own document for the reason checkout and the account dashboard do.
This is where "View voucher" on the Bookings tab lands.

WooCommerce keeps the URL, the login gate and the ownership check — `roova_view_order()` re-runs only
the last of those (`get_user_id()` against the current user) and returns null for anything else, at
which point the endpoint falls straight back to WooCommerce's own screen inside the site header. A
guessed order ID and a signed-out visitor both get WooCommerce's gate, not this page.
`roova_use_view_order_template` turns the takeover off.

- **Everything is read off the order, not the bookings table.** The stay comes from each line's
  `_roova_booking` meta — the same meta the Bookings tab reads, and for the same reason: it is what
  the order was placed on and it outlives a cleaned-up booking row. `roova_order_status()` hands the
  order to `roova_account_stay_status()`, so a stay cannot read "Completed" here and "Payment due"
  on the card that linked to it.
- **The buttons change with the status** (`roova_order_actions()`). The handoff draws one set — order
  again, download the voucher, write a review — and that is a *completed* stay. Unpaid leads with
  "Pay now"; upcoming offers the hotel, because a stay that has not happened cannot be reviewed and
  there is nothing yet to re-book; cancelled is a record, not an invitation. "Write a review" is only
  drawn where `roova_can_review()` says the guest may actually write one.
- **"Order again" goes to the hotel page, not the cart.** The dates on a finished booking are in the
  past and the checkout has no date picker, so a one-click re-add would have someone paying for dates
  they never chose. The link carries the party size and lands on `#room-{id}`; picking dates there
  and pressing "Book now" reaches checkout through `Roova_Cart::redirect_after_add()`, the door every
  other booking comes through.
- **"Download voucher" is a print.** The voucher *is* the page, so the button calls `window.print()`
  and the `@media print` block at the foot of `order.css` strips the back link, the buttons and every
  background — keeping the wordmark as a letterhead, because a guest hands this across a desk. It
  also has to cancel `print.css`'s site-wide `a[href]::after`, which would otherwise append a URL to
  that wordmark.
- **"Total paid" is a claim, so it is only made about an order that was paid and stayed that way.**
  Cancelled, failed and refunded orders read "Order total" and carry WooCommerce's own status name
  instead of "Paid in full" — the sort of line a guest quotes back at the front desk.
- **Taxes follow the same rule the checkout summary follows** — WooCommerce → Settings → Tax →
  "Display tax totals", with the percentage read back off the rate (`roova_order_tax_label()`) — so
  the two pages cannot disagree about what a stay was charged. Discounts, fees and shipping print
  only when the order carries them.
- `roova_payment_icon()` accepts a bare gateway ID as well as a gateway object, because an order
  remembers only which gateway took it and that plugin may since have been uninstalled.

### Order received

Where "Book now" finally lands. `inc/received.php` routes it to `order-received.php`, which prints
its own document — it used to be drawn inside `checkout.php`, under the reception photograph, beneath
a banner reading "Booking confirmed" while the panel below it said the same thing again.
`roova_use_order_received_template` turns the takeover off, which is why `checkout.php`'s received
branch and `woocommerce/checkout/thankyou.php` are both still here.

Everything on it is read off the order: the number, date and total from the order; the stay from each
line's `_roova_booking` meta; the customer from the billing fields; the payment from the gateway; the
hotel's address and reception number from the hotel product. The status chip is decided by
`roova_account_stay_status()` — the same function the Bookings tab and the order page use.

Four things here are load-bearing:

- **The order key is not the gate.** `roova_received_visitor_may_view()` re-runs the two checks
  WooCommerce puts in front of its own confirmation, because this page carries a guest's name, phone
  number and email and the key *travels* — browser history, a forwarded email, a pasted link. A
  non-guest order opens only to that customer signed in (honouring
  `woocommerce_order_received_verify_known_shoppers`); a guest order may need its address confirmed
  first, which is `Users::should_user_verify_order_email()`'s decision, called where that class
  exists and re-derived from public API — grace period dropped, so stricter, never looser — where it
  does not. Failing the gate denies nobody anything: the takeover simply stops and WooCommerce draws
  its own login or email-confirmation form. Getting this wrong is the one mistake on this page that
  is not cosmetic, so `tests/test-received.php` covers it directly.
- **`woocommerce_order_details_table` is unhooked from `woocommerce_thankyou`.** It prints the line
  items, the totals *and* the customer details, all three of which the template draws itself — left
  alone, the whole booking appears twice. Only that one callback is removed: the hook still fires for
  plugins, and `woocommerce_thankyou_{gateway}` (where bank transfer prints its account details) is
  untouched and lands in `.roova-rec__gateway`.
- **The template does not run `[woocommerce_checkout]`, so WooCommerce's housekeeping must be done
  by hand** — `roova_received_housekeeping()` empties the cart and clears `order_awaiting_payment`,
  exactly as `WC_Shortcode_Checkout::order_received()` would. This is not tidiness: a paid booking
  left sitting in the cart still has a hold behind it, and `Roova_Holds` releases a hold when its
  cart line is removed, so that line must not be in a position to release a hold now attached to a
  paid order.
- **The cashback step is a forecast, and nothing is written.** `roova_received_cashback_forecast()`
  runs the real rule against the real stay through `roova_cashback_best_reward()` — the nights booked
  against the offer's minimum, the hotel, the window the offer runs in — and is fenced to the
  signed-in member who placed the order, on a stay that can still complete. **No matching offer means
  no step**; nothing generic replaces it, because "you may earn cashback" is not a fact about a
  booking. The ledger entry is still only written when the stay completes, frozen at that moment, by
  `roova_cashback_sync()` — so editing an offer before checkout changes what gets paid, and editing it
  after does not.

"What happens next" is `roova_received_next_steps()`: the hotel by name, the two emails (which second
one is promised depends on where the money is), then the forecast. A step with no data behind it drops
out and the template renumbers, so a booking at a deleted hotel never prints "confirms directly" with
a blank in front of it. Three honest headings up top rather than one — a failed payment is not dressed
as a confirmation, and an order still waiting for the money says its rooms are *held*, not booked.

"Download voucher" is a print, the same as the order page's, and it shares `assets/js/order.js`
rather than copying it. `received.css` carries its own token header for the reason `order.css` does,
and `roova_enqueue_checkout_assets()` returns early here so checkout.css is not loaded with nothing
to style.

### Reviews

A review is a **WooCommerce product review** — a comment on the hotel product with a `rating` meta —
and nothing here reimplements one. WooCommerce recounts `_wc_average_rating` on approval, its
moderation settings apply, and the client moderates from the Comments screen. The theme adds the
three sub-scores (`roova_score_cleanliness` / `_location` / `_service` comment meta) and the rule
about who may write: `roova_can_review()` allows a hotel only to a member with a **completed stay
there** and no review of it yet.

There are two places to write one — the hotel page's own section and the Reviews tab in My account —
and both post through `roova_submit_review()`, so that rule lives in one function rather than two.

- **The rating field is named `rating`, not `roova_rating`.** That is the exact key WooCommerce's own
  `preprocess_comment` check and its rating-meta handler read; renaming it makes WooCommerce refuse
  the comment.
- **`verified` is set by hand**, and truthfully: WooCommerce's own check looks for a purchase of
  *this* product, which never happens — a guest buys a room, and the review is on its hotel.
- **`roova_submit_review()` asks WooCommerce to recount afterwards** (`WC_Comments::clear_transients()`).
  WooCommerce recounts a product's score when the comment is *inserted*, which is before the rating
  meta is written — so without that call a hotel's first review leaves it on a score of zero, and its
  score box and card star disappear the moment it is published.
- **Overall is (cleanliness + location + service) / 3**, and every surface says the same number.
  `roova_review_overall()` computes it per review; `roova_hotel_review_summary()['score']` is the mean
  of those, **not** WooCommerce's `get_average_rating()`. That one aggregates whole stars, so a single
  5/4/5 review is a 5 to WooCommerce and a 4.7 on its own card — two numbers on one page. WooCommerce's
  average stays the fallback for a review carrying no sub-scores, and `count` is still its own.
- **The hotel page's score comes from real reviews as soon as there is one.** `roova_review_box()`
  prefers `roova_hotel_review_summary()` and falls back to the Hotel Details numbers only when the
  count is zero, so the metabox fields are a stand-in rather than a second source of truth.
  `roova_hotel_rating()` (used on the saved-stays cards) halves a fallback score typed on a ten-point
  scale, so the star beside it never promises "★ 8.9".
- An unapproved review is still shown to **its own author**, marked *Waiting to be published* — a
  review that vanished on submit reads as one that failed to save. This holds on the hotel page as
  well as the account tab (`roova_hotel_pending_review()`), and it is not decoration: WordPress's
  `comment_previously_approved` is **on by default**, so a guest's *first* review anywhere on the
  site is held, and without the pending card the page answers a submission with "you have already
  reviewed this hotel" and an empty list. A pending review is kept out of the count, the averages
  and everybody else's page — it is not public yet.

#### The hotel page section

`roova_hotel_reviews_section()` draws it at the foot of `single-hotel.php`'s main column: the score and
its breakdown, then the form, then the list. It draws **nothing at all** when a hotel has no reviews
*and* this visitor cannot write one — an empty "no reviews yet" panel on every page of a new site is
noise, not information.

- **The form is gated on a completed stay, and says why when it isn't there.**
  `roova_hotel_review_gate()` returns `ok | closed | signed-out | no-stay | reviewed`, because "sign
  in" and "reviews are for stays you have completed" are different sentences. An upcoming booking, one
  still waiting for payment and a cancelled one are all `no-stay` — see `roova_account_stay_status()`.
- **All three sub-scores are required**, and the star rating stored on the comment is their average
  rounded. WooCommerce aggregates whole stars, so the number it keeps has to mean the same thing as
  the figure the cards print.
- **Sorting happens in PHP, not SQL.** The list is ordered by the same overall the cards show, and that
  is an average of comment meta no single `orderby` reproduces. The cost is that only the most recent
  `roova_hotel_reviews_max` reviews (300, filterable) are considered.
- **Sort and "show more" are links, not script** (`roova_review_sort` / `roova_reviews_shown` on the
  URL), so the list works with JavaScript blocked and a longer page of it can be linked to.
  `roova_reviews_shown` is clamped at 200 — an invented number in the address bar should not turn the
  page into a full table scan.
- **The section draws for a pending review too**, even on a hotel with nothing else on it — that is
  the one case where returning early would leave the author staring at a page with no trace of what
  they just wrote. The "already reviewed" note is dropped while the pending card is up; the card
  says it better.
- **A success ends in a redirect** to `?roova_reviewed=1#reviews`; errors and typed values go into
  `roova_auth_state()`, the same static the auth and account forms use. A reload must never repost a
  review.
- The star picker is the account page's, **duplicated into `theme.css`** — `.roova-rate__*` and the
  `.roova-review__stars-on/off` colours live in `account.css` and that stylesheet never loads here.
  Without the second copy every rating paints five identical stars.
- `theme.js` keeps the overall figure above the form up to date as the stars are picked. It is a
  preview only — the server computes the same number from the posted values.

#### The "Review us" email

A guest is emailed once after check-out with a button to the hotel page's review form. Two
files: `inc/review-us.php` decides who and when, and `inc/emails/class-roova-email-review-us.php`
(`Roova_Email_Review_Us`, id `roova_review_us`) is a real `WC_Email`. The client therefore edits it
under **WooCommerce → Settings → Emails → Review us**: on/off (on by default), **Days after
check-out** (`delay_days`, 1–60, default 1), subject/heading/closing text with a `{hotel_name}`
placeholder, and the store's own email template around it. The class file is required inside the
`woocommerce_email_classes` filter, the one moment `WC_Email` is guaranteed to exist.

- **Not WooCommerce's own review-request email** (10.8+, behind the `customer_review_request`
  feature flag, off by default). That one waits for the order to be marked **Completed**, which
  nothing in this theme ever does, and asks about the products bought, which are rooms. Reviews
  here belong to the hotel. For the same reason **the template is `emails/roova-review-us.php`, not
  `customer-review-request.php`**: WooCommerce ships a template by that name, and a theme file with
  the same name would silently replace theirs.
- **The dates come from the bookings table, not the order.** A daily WP-Cron job
  (`roova_review_us_daily`, scheduled on `init` for 9:00 site time and cleared on `switch_theme`)
  asks `roova_review_us_candidates()` for `confirmed` rows whose `check_out` falls in a window
  ending *delay* days ago. Only a paid order has `confirmed` rows; see *Availability*.
- **The window reaches back 7 days (`roova_review_us_catch_up_days`) and no further.** Seven, so a
  morning WP-Cron missed is caught up the next day. No further, so switching the email on does not
  mail every guest the site has ever had. The overlap between one day's window and the next is
  harmless, because each order records which hotels it was sent for in `_roova_review_us_sent` and
  is never sent twice. Each send also adds an order note for the front desk.
- **Sent only when `roova_can_review()` would let the guest write one**: a completed stay, no review
  of that hotel yet, reviews open. So **guest-checkout orders are skipped**
  (`roova_review_us_maybe_send()` returns `no-account`). The review rule checks the stay against the
  member's own bookings, and a link to a form that then refuses them is worse than no email.
- **The link is `roova_review_us_url()`: the hotel permalink + `?roova_review=1#reviews`.** The flag
  is load-bearing. `roova_hotel_reviews_section()` draws nothing for a hotel with no reviews and a
  visitor who cannot write one, which is exactly a signed-out guest opening the email on their
  phone, so `#reviews` would scroll to nothing. With the flag (`roova_review_us_landing()`) the
  section always draws, and its signed-out note reads "Sign in to the account you booked with to
  write your review." The Sign in link returns to `#reviews`, where the form is then waiting.
- **The button is drawn in the template**, not through WooCommerce's `emails/email-button.php`,
  which only exists from 10.8. It uses the same colour rule: the store's email base colour, with
  black or white text chosen by `wc_hex_is_light()`.

Verified live: of five stays, the member who checked out yesterday was sent it, and the guest
checkout, the stay checking out today, the one 30 days ago and the member who had already reviewed
were not. A second run the same day sent nothing. The link lands with `#reviews` at the top of the
viewport signed out (sign-in note, even on a hotel with no reviews) and signed in (the form).

### Saved stays

One user meta key (`roova_liked_hotels`) holds the list, newest first, because that is exactly how
the Likes tab reads it back. The heart is `roova_like_button()`: a button for a member, a **link to
the sign-in page** for a visitor, so it works with the script blocked and never silently drops a save.

**The heart is a sibling of the card's media link, never a child of it** — a browser drops
interactive markup nested inside an `<a>` the same way it drops a nested `<form>`, so the element
would be in the HTML and missing from the DOM. It is laid over the corner in CSS instead
(`.roova-hotel-card` therefore carries `position: relative`).

The toggle lives in **theme.js, not account.js**, because the same button is on hotel cards all over
the site; it dispatches a `roova:like` event that the account page listens for to drop a card out of
the grid and update the count pill.

### RoovaVIP

Tiers and their benefits are one option (`roova_vip_tiers`), edited under **WooCommerce → Settings →
RoovaVIP** (`inc/admin/vip-settings.php`) — a plain settings tab rather than a `WC_Settings_Page`
subclass, because the screen is one repeatable list inside another and there is nothing to inherit.
A tier carries two kinds of benefit. The **written** ones stay display-only — promises the hotel keeps
at the desk, which is why each is text the client types rather than logic the theme runs. Two are the
exception and really do come off a total: **free nights** (`free_nights`, whole nights, capped at 365)
and a **checkout discount** (`discount`, 0–100, two decimals). Both are applied by
`roova_vip_apply_cart_discount()` on `woocommerce_cart_calculate_fees`, each as its own line in the
order summary.

- **Negative fees, not coupons.** A coupon needs a code, appears in the coupon row with a "remove"
  link beside it, and would have to exist in the database for every tier. A fee is recalculated on
  every cart recalculation, so it follows the rooms, the quantity and any coupon already applied.
- **They are taxable, in the rooms' own tax class**, read off the first cart line. That is what makes
  the tax rows fall with them — a stay discounted by 10% is taxed on what is actually charged — and
  what makes the grand total drop by exactly the discount. Verified live: $630 subtotal → −$63.00,
  Tourism Tax $28.35, SST $56.70, total $652.05, which is 630 × 1.15 × 0.9.
- **The base is the sum of `line_total`, not `get_subtotal()`.** `line_total` is what a room costs
  *after* a coupon and is settled before fees are calculated; taking the percentage off the pre-coupon
  subtotal would let a coupon and a tier together discount more than the stay is worth.
- **Both are measured against that same base — they are not stacked.** WooCommerce sorts fee lines by
  amount (`WC_Cart_Fees::sort_fees_callback()` is `$a->amount > $b->amount ? -1 : 1`), so which of the
  two prints first is not ours to choose, and a line that only adds up underneath the other one would
  read as an arithmetic error half the time. Ten percent off is ten percent of the subtotal above it,
  whichever line it lands under. The pair is still held to the price of the stay: the free nights are
  taken at full value and the percentage takes whatever is left, so an extravagant tier lands on a
  total of zero rather than below one.
- **A free night is one room for one night** at the quoted nightly rate, capped at the length of the
  booking — `roova_vip_free_nights_credit()`. It is *not* multiplied by the number of rooms: "two
  nights free" is two nights off the stay, not two off every room in it. Where several booking lines
  exist (only possible with `roova_single_item_cart` filtered off) the dearest room is the one
  credited, because that is the night a guest would choose.
- **The count is trimmed with the amount, never after it.** If a cap bites, `nights` comes down with
  the money, so a guest is never told two nights are free while one came off.
- **The figures live inside the fees' names** (`roova_vip_discount_label()` → "VIP Gold discount
  (10%)", `roova_vip_free_nights_label()` → "VIP Gold: 2 free nights"), because those lines are read in
  a dozen places the theme does not draw — WooCommerce's order screen, the customer email, a refund —
  and the name is the only part that travels. `checkout.php` and `inc/order.php` both add their
  discount class to any fee whose total is negative, so both read as discounts rather than charges.

`roova_vip_discount_percent()` and `roova_vip_free_nights()` are the one door to each figure; both
return nothing for a signed-out visitor, and `roova_vip_discount_enabled` switches the money off while
leaving the tiers and the rail alone. The VIP tab draws both as its **first two benefits**, generated
by `roova_vip_tier_benefits()` rather than typed, so what a member reads there cannot drift from what
their checkout takes off.

- **Bronze ships at 2%; every other tier at 0% and every tier at 0 nights**, Gold included. The 2% is
  the client's own figure — asked for directly, as what signing up earns — and it is what the checkout
  quotes a signed-out guest (see *Checkout*). Everything else is money out of their till that nobody
  has agreed to, and any default but zero would start paying it the moment the theme was activated.
  Side effect worth knowing: a member who climbs from Bronze to Silver drops from 2% to 0% unless the
  client raises Silver. And a site whose tiers were already saved keeps its stored Bronze (0%), so the
  discount and the checkout quote stay off there until someone sets it in the settings tab.
- **The arithmetic lives in `roova_vip_cart_reductions()`**, which returns the lines without adding
  them. `roova_vip_apply_cart_discount()` turns them into fees for a member; `roova_vip_signup_total()`
  reads them for the entry tier (`roova_vip_signup_tier()`, the floor) to quote a guest. Keep both on
  that one function, or the quoted price and the charged price can drift.
- **`roova_vip_tiers()` distinguishes "no option" from "an empty array".** The defaults are returned
  only when the option is absent; an admin who deletes every row means it, and gets the VIP tab
  switched off rather than the defaults handed back on the next page load.
- **Only Gold ships with benefits** — the only tier the handoff writes them for. The other four are
  deliberately empty rather than invented, and a tier with no benefits leaves that section off the
  page rather than printing an empty grid.
- **The lowest tier is the floor.** `roova_vip_current_index()` returns 0 rather than -1 when no
  threshold is met, so every member is at least Bronze — a site whose first tier sits above zero
  bookings still has somewhere to put a new member instead of an empty card.
- **An admin can pin a member to a tier** from Users → the profile screen
  (`inc/admin/vip-user-profile.php`), stored in the `roova_vip_tier` user meta. It is the tier's
  **name**, not its index: positions shift the moment a tier is added or deleted, and a pin that
  silently became a different tier is worse than one that stops applying — a name matching no tier
  is ignored and the member goes back to being counted. `roova_vip_index_for_user()` is what every
  caller should read; `roova_vip_current_index()` is only the earned half of it.
- **The pin sets the status, never the progress.** `roova_vip_next_tier()` takes the *index* the
  member actually stands at and counts on from there, and returns null when the remainder would be
  zero or less — a member pinned below what they have earned must not read "0 more bookings to
  reach VIP Silver".
- **The field is gated on `edit_users`, not `edit_user`.** The latter is true for a member editing
  their own profile, which would let a customer promote themselves; the save handler checks the
  same thing again, and its own nonce.
- **New rows are numbered from a counter in `admin-vip.js`, not from the row count**, or deleting the
  middle tier of three would make the next "Add tier" reuse an index still on the page and one row
  would overwrite the other on save.
- **The Save button is enabled by hand** when a row is added or removed: WooCommerce's settings script
  binds its "something changed" handler directly to the inputs present at page load, so a field added
  afterwards never reaches it.

### Cashback rewards

Two halves. The **offers** are one option (`roova_cashback_rewards`), edited under
**WooCommerce → Settings → Cashback rewards** (`inc/admin/cashback-settings.php`) — the same plain
settings tab shape as RoovaVIP's, for the same reason. Each offer is a rule: a hotel (`0` for all),
a minimum number of nights, a flat amount, an expiry date, and days-until-cleared. The **ledger** is
one user meta key (`roova_cashback_ledger`), keyed by stay, and it is the source of truth for every
figure the tab shows. `inc/cashback.php` holds both.

Cashback is **display only** — a number the theme keeps and shows, the way a VIP tier's *written*
benefits are shown. It is not the VIP checkout discount, which really does come off a total.
Nothing here touches an order total. `roova_cashback_record()` is the door a site uses to write a
redemption once it has honoured one, and the ledger already understands `redeem` entries so the
handoff's fourth Activity row has a shape without anything in the theme inventing a redemption flow.

- **The ledger exists so that editing an offer cannot rewrite history.** The amount and the clearing
  date are frozen into the entry the moment the stay completes. Halving an offer next week changes
  nothing already earned, and deleting it claws nothing back. That is the whole reason the balances
  are not simply recomputed from the rules on each page load.
- **Nothing needs a cron.** An entry stores the date it clears and `roova_cashback_entry_cleared()`
  reads that off the calendar — the same principle as availability excluding expired holds in SQL,
  so a balance is never wrong because a scheduled task did not fire.
- **Earning is idempotent and lazy.** `roova_cashback_sync()` runs from
  `roova_cashback_ledger()`, walks the member's completed stays and writes only the ones the ledger
  is missing, guarded by a static so it runs once per member per request. It also *removes* an
  earning whose stay stopped being completed — an order refunded after checkout — but leaves alone
  one whose order has been deleted outright, because there is nothing left to judge it by.
- **Every rule carries a `created` date it is given automatically**, and a stay must check out on or
  after it. Without that, adding an offer today would silently pay out for stays that finished last
  year. It is a hidden field on the settings form, posted back alongside the equally hidden `id`, so
  **a save must never re-issue either** — a re-dated offer reaches back over stays it had already
  declined, and a re-issued id breaks the link from a ledger entry to its rule.
- **Nights are a minimum and rewards do not stack.** `roova_cashback_rewards()` comes back sorted
  most valuable first precisely so `roova_cashback_best_reward()` can stop at its first match.
- **There are no default offers**, unlike VIP. The handoff's four name a specific hotel and two of
  them describe rules this model cannot express, so shipping them would invent promises on the
  client's behalf. A fresh install reads three honest zeroes.
- **An admin can add or deduct cashback by hand** on Users → Edit user
  (`inc/admin/cashback-user-profile.php`, 1.19.1, asked for directly). The screen shows the balances
  and the ledger, and has a form: Add credit / Deduct, amount, note, "Available from" date. A
  deduction above the available balance is refused. The entries go through
  `roova_cashback_record()` with keys starting `manual-`. Only those can be removed (with
  `roova_cashback_remove()`), because a stay's earning would be written again by the next sync. The
  sync leaves manual keys alone, since they are not stay keys. The form is **checked on
  `user_profile_update_errors` and written on `profile_update`**, so a profile save refused for
  another reason writes no cashback. Gated on `edit_users`, like the VIP pin. The Users list gets a
  Cashback column. `roova_cashback_balances()['stays']` now counts only entries with an `order_id`,
  so a manual credit does not read as a stay. Verified on the test site: credit, future-dated credit
  (pending), over-balance deduction refused, deduction, removal, column.
- The tab shows **even with no offers configured**, because a member who earned from an offer that
  has since ended still needs somewhere to read their balance.
- The validity line repeats the handoff's own gotcha: the icon is `flex: none` and the date sits in
  its own `<span>`, or the anonymous flex item shrinks and the date breaks mid-phrase.
- `wc_price()` is a nest of spans, so every figure is scoped with `>` (`.amount`) rather than a
  descendant rule — the trap CLAUDE.md already documents.

### Checkout

**Taxes are real WooCommerce tax rates, not theme maths.** `roova_ensure_tax_rates()` seeds Tourism
Tax 5% and SST 10% into the tax table and switches tax calculation on — but *only* on a store whose
tax table is empty, because a store with rates has had someone think about them. After that they are
the client's: WooCommerce → Settings → Tax → Standard rates, and the summary, order, emails and
confirmation all follow. Each rate needs its own **priority** — WooCommerce charges one rate per
priority, so two sharing one means only the first is applied. Rates are seeded with a blank country
and `woocommerce_tax_based_on = base`: a stay is taxed where the hotel is, and this checkout collects
no address to tax against.

The summary renders one row per tax from `WC_Cart::get_tax_totals()`, honouring
`woocommerce_tax_total_display`, and falls back to the handoff's "Taxes & fees — Included" when tax is
off or prices already include it. `roova_checkout_tax_label()` reads the percentage back off the rate
so "SST (10%)" cannot drift from what is actually charged.

`roova_ensure_checkout_page()` makes sure there is a Checkout page under Pages at all: without one
`is_checkout()` is never true, the template never runs, and the cart has nowhere to go. It adopts
whatever is already there — an existing published page keeps its content, so a store on the block
checkout keeps the block — untrashes and republishes a page that was removed, and only creates one
(with the `[woocommerce_checkout]` shortcode) when there is nothing to adopt. It runs on
`after_switch_theme` and again on `admin_init`, gated on `roova_setup_version` matching
`ROOVA_VERSION` (the gate `roova_ensure_tax_rates()` shares), so an update uploaded over a live site
gets the check exactly once per release and never fights an admin who deleted the page on purpose.

The site's checkout page holds the **Cart & Checkout blocks**, which render client-side and cannot be
templated in PHP. Rather than rewrite the client's page content, `roova_checkout_template()` routes
every `is_checkout()` view — checkout, order-pay and order-received alike — to `checkout.php`, which
prints its own document and runs `[woocommerce_checkout]`. That means the classic checkout, and so the
overrides in `roova/woocommerce/checkout/`. `roova_use_checkout_template` turns the whole thing off.

**Order-received is the exception, and only since 1.8.0**: `inc/received.php` claims it back at
priority 110 and draws it in its own document, with no banner. Checkout and order-pay still come
through here, and so does the confirmation whenever that takeover is off or its gate refuses the
visitor — which is what keeps `checkout.php`'s received branch and `thankyou.php` alive. See
*Order received*.

Everything on the page is read from WooCommerce at render time: the summary from the cart, the payment
cards from `$available_gateways`, the totals from the cart's own totals. Nothing is transcribed from
the handoff.

Two hooks are moved in `inc/checkout.php`, at include time (WooCommerce registers them on
`plugins_loaded`, before the theme is read): `woocommerce_checkout_payment` off the sidebar so payment
can sit under "Payment options", and `woocommerce_checkout_coupon_form` out of
`woocommerce_before_checkout_form` so the coupon row can sit in the summary.

Fields are cut to `billing_first_name`, `billing_last_name`, `billing_phone`, `billing_email` and
`order_comments`, and the store's base country is stood in for the missing one in
`roova_checkout_posted_data()` — an order with no country breaks taxes, gateways and the admin screen.
`roova_cart_needs_shipping()` tells WooCommerce a cart of rooms never ships, but only when *every*
line is a booking.

**Every field key is one WooCommerce already knows, and that is what fills the form in for a member.**
`WC_Checkout::get_value()` prefills a field by looking for a matching getter on the customer object
(`get_billing_first_name()` and so on). The name used to be a single custom `billing_full_name`, split
back into a pair on post; no such getter existed, so it rendered empty no matter how much the store
knew about the guest. Adding a custom key here costs that prefill — take the pair, not a combined box.

**`roova_checkout_member_price()` quotes a signed-out guest the member price under the total** —
"If you sign up, the total will be $710.01" plus a **Sign up** link back to checkout. It is the
**only** sign-up prompt on the page: the old "Sign up, become a member and get rewards" card under
Payment options (`roova_checkout_signup_cta()`, its `checkout_signup_text` Customizer setting and the
`.roova-checkout__signup` CSS) was removed — asked for directly, don't put it back. The button is a
**link, not a submit**, and sits in the summary, a sibling of `form.checkout`; it hides for a member and
wherever `roova_registration_open()` is false, so it never offers a door that is locked. The figure is
`roova_vip_signup_total()`: the entry tier's reductions from `roova_vip_cart_reductions()`, plus the
tax that falls with them, taken off the grand total. The tax is the rooms' *effective* rate
(`get_cart_contents_tax() / get_cart_contents_total()`), because WooCommerce splits a negative fee's
tax across the items in proportion — so it holds for mixed or non-taxable rooms too. Verified live:
guest quoted $710.01 on a $724.50 stay; a new member booking the same stay is charged $710.01, with a
"Bronze discount (2%)" line. It returns null — and the notice is not drawn — for a member, with no
programme, with `roova_vip_discount_enabled` off, or when the entry tier gives nothing: a lower price is
only quoted when the checkout will honour it. It is drawn **inside `.roova-summary__totals`**, so it
rides the same refresh fragment and follows a coupon. The figure is navy, not gold (3.39:1 on white).

Four things here are load-bearing and easy to undo by accident:

- **The summary is a sibling of `form.checkout`, not a child.** It contains the coupon form, and a
  browser silently drops a `<form>` nested inside another one — the element is in the HTML and never
  in the DOM. Nothing in the summary is posted, so nothing is lost.
- **The totals are their own refresh fragment.** WooCommerce replaces
  `.woocommerce-checkout-review-order-table` and `.woocommerce-checkout-payment` after every update;
  the totals sit below the coupon row, which must stay out of every fragment or it loses the submit
  handler WooCommerce bound to it once. So `review-order.php` renders **only** the line items — one
  root element — and `roova_checkout_totals()` is registered through
  `woocommerce_update_order_review_fragments`.
- **The button says "Book now", not "Place order"** — `roova_order_button_text()` on
  `woocommerce_order_button_text`, the same words every room is booked with. A gateway carrying its
  own `order_button_text` ("Proceed to PayPal") still wins, because that text comes from the gateway.
- **The total in the Place order button is part of its label string, not markup inside it.**
  WooCommerce rewrites the button with `.text()` on every payment-method change, reading the gateway's
  `data-order_button_text` or the button's own `data-value` — so `roova_place_order_label()` puts the
  total in both, and the arrow is a CSS pseudo-element, where `.text()` cannot reach it.
- **WooCommerce's own stylesheet paints `#payment`** as a grey panel with a lilac description box and
  a speech-bubble arrow. The resets in `checkout.css` carry the ID because Woo's selectors do.

**"… has been added to your cart." is suppressed on checkout, and only there.** The summary beside the
form already lists every room, so the notice adds nothing and pushes the form down. Notices are stored
as rendered HTML with the product name interpolated, so matching on the wording would break in every
language but English — instead `roova_tag_add_to_cart_notice()` marks it at the source through
`wc_add_to_cart_message_html` (a filter that fires for that notice and nothing else) with an empty
`.roova-cart-added` span, and `roova_hide_add_to_cart_notice_on_checkout()` drops the marked ones on
`template_redirect`. Only `success` notices are touched, so an "Only 2 rooms of this type are left"
error still reaches the guest, and anything checkout queues while rendering is added after this runs.

**The rooms in the summary have no delete button**, and there is no remove/undo AJAX pair behind one
any more (`roova_ajax_remove_cart_item()` / `roova_ajax_restore_cart_item()`, the `.roova-summary__remove`
button, its undo slot and their CSS and JS are all gone). Asked for directly — don't put it back. The
cart carries a single booking (*One booking per cart*), so the only thing that button could do was
empty the checkout and bounce the guest to the cart page, and it sat one mis-tap away from the line
total. Changing the stay means going back to the hotel page, which re-books through the one door every
booking comes through.

Radio cards keep WooCommerce's `payment_method_{id}` class names on both the input and the
`div.payment_box`, so its script still slides the chosen gateway's description open. The card icon
comes from `roova_payment_icon()` — matched on gateway ID only, neutral card otherwise, the same rule
the amenity icons follow — and the note and badge are empty until a site fills them in through
`roova_payment_note()` / `roova_payment_badge()`. The design's four Malaysian methods are what the
handoff drew, not what the theme ships.

`assets/js/checkout.js` is **jQuery**, unlike the rest of the front end, because WooCommerce's checkout
events are jQuery custom events that never reach a native listener. It validates on
`checkout_place_order` and returns false to refuse the submit; it never submits the order itself.

`Roova_Holds::session_expiry()` backs the "Rate held for 9:42" countdown — it is the real expiry of
this visitor's earliest hold, not decoration.

The empty-cart panel in `checkout.php` is a fallback: WooCommerce redirects an empty checkout to the
cart page unless `woocommerce_checkout_redirect_empty_cart` is filtered off.

**The banner scrim and crop are measured, not styled by eye.** The photo behind the heading is a
Customizer setting, so no install can be assumed to have a dark corner to write on — and the reception
photo the theme ships is at its brightest exactly there. `object-position` sits at 60% (the handoff
says 38%) and the scrim carries a second wash from the left, together clearing WCAG AA against the
worst pixel behind each line — counting the translucent cream the eyebrow and sub-line are painted in,
which caps their contrast well below the heading's. Changing the photo, the crop or either wash means
re-checking: hide `.roova-checkout__banner-inner`, screenshot the band, and sample the pixels under
each text box.

### The homepage

`front-page.php` is a composition of template tags, in the order the design handoff fixes:
`roova_hero()` → `roova_flash_sale_section()` → `roova_guarantees_row()` → `roova_image_band()` → hotels grid →
`roova_avani_section()` → destinations mosaic → `roova_coverage_map()`. Every section's copy is a Customizer setting.
The second `roova_image_band()` above the map was removed at 1.17.0 (the v2 home handoff), and its
`band2_image` Customizer control with it; `band-2.jpg` is no longer used on the homepage.

**`roova_ensure_home_page()` (`inc/setup.php`) gives the front page a page post**, so it shows up
under Pages next to Checkout, My account, Sign in, Sign up, Find a room, Contact and About instead of being the one
themed page with nothing to click on in the dashboard. `front-page.php` renders the front page
regardless of Settings → Reading — WordPress falls back to it whether the setting is "your latest
posts" or a static page — so this changes nothing a visitor sees; the Home page's own content is
never read. The function still points Settings → Reading at it (`show_on_front` / `page_on_front`),
because that is what makes the page real to WordPress and to plugins that ask it who the front page
is. A site that already has a static front page configured is adopted as-is, the same way an
existing Checkout or Sign in page is — this never overwrites a deliberate choice. Runs on
`after_switch_theme` and again on `admin_init` once per release, gated on its own
`roova_home_version` option, the same shape as the checkout page's and the two auth pages' own
checks, and for the same reason: `after_switch_theme` never fires for a theme updated in place.

Two things bite here:

- **`get_theme_mod()` ignores the Customizer's registered default** — it falls back to whatever the
  caller passes. So a default is written twice: once in `inc/customizer.php`, once at the call site.
  They have to match, or the live site shows nothing where the Customizer shows text.
- The mosaic's spans come from `roova_destination_span_class()`, a 7-tile repeating rhythm
  (2×2 anchor, four 1×1, two 2×1) so any number of destinations tiles cleanly.

The hero and both bands ship with stand-in photography in `assets/images/` (`hero.jpg`, `band-1.jpg`,
`band-2.jpg` — 2400px JPEGs, ~1.1MB the three of them), and the checkout banner with `checkout.jpg`
(1200px, 98KB — a reception desk, the photo the checkout handoff asks for). The account pages add
`auth-signin.jpg` and `auth-signup.jpg` (452px and 510px, 126KB the pair) plus `logo.png`, the
full-colour wordmark lockup they print instead of the site name (834×353, 184KB — see *Accounts*).
`roova_background_image()` prints the
Customizer attachment when there is one and the bundled file otherwise, so an install looks like the
design before anyone touches the media library. Behind both is a navy gradient, for the case where a
caller passes no fallback; a band with no image, no fallback and no statement renders nothing at all
rather than a bare stripe.

### Coverage map

`roova_coverage_map()` prints the town list server-side and leaves an empty canvas; `theme.js` draws
real Natural Earth geometry into it with **d3-geo + topojson** (pinned URLs with SRI hashes in
`roova_map_libraries()`, enqueued only when `roova_show_coverage_map()` is true, and taken as
dependencies of `roova-theme` so `d3` exists before the script runs). If the CDN fails the list is
still there and still links — the drawing is the enhancement, not the content.

Pin coordinates come from destination term meta (`roova_lat` / `roova_lng`) and fall back to
`roova_destination_gazetteer()`. A destination with neither is left off the map rather than guessed —
same principle as the amenity icons. Unlike the prototype, clicking a pin or a row navigates to that
destination's hotels; the two pills switch the framing.

### Front-end JS

`assets/js/theme.js`, vanilla, no jQuery, wired entirely through `data-roova-*` attributes.
(`assets/js/checkout.js` is the one exception, and only because WooCommerce's checkout events are
jQuery's — see *Checkout*. It loads only on checkout pages, alongside `assets/css/checkout.css`.)
`assets/js/auth.js` is vanilla too, and loads only on the two account pages — see *Accounts*;
`assets/js/account.js` likewise, on the My account dashboard, alongside `assets/css/account.css`,
and `assets/js/order.js` on the single-order page with `assets/css/order.css` — that one does a single
thing, print the voucher, and the page is otherwise all links, so a blocked script costs one button.
`assets/js/contact.js` is the same shape on the contact page (`assets/css/contact.css`): one button,
copying the address, and it is printed `hidden` and unhidden by the script — see *Contact us*.
`assets/js/destination.js` draws the destination page's map and nothing else; it is enqueued only
where there is a Maps key to draw one with, takes `roova-theme` as a dependency for `roovaData`
alone, and only takes a row's click once that row's marker exists — see *Destination page*.
The saved-stays heart is the exception to that split: it lives in `theme.js`, because the same button
is on hotel cards site-wide, and account.js only listens for the `roova:like` event it fires.
Dates are handled as `Y-m-d` strings and only converted to `Date` at local midnight so a stay never
shifts a day across time zones. Server data arrives via the localized `roovaData` object built in
`roova_script_data()`. Admin JS does use jQuery (WordPress admin convention).

Scroll reveal (`[data-roova-reveal]`, `[data-roova-stagger]`) is deliberately paranoid: an
IntersectionObserver plus a scroll/resize sweep plus a 3s timeout that reveals everything. Anchor
jumps and scroll restoration can otherwise leave a section stuck at `opacity: 0`, which is far worse
than a section that never animated.

## Design system

The look comes from the handoffs in `design_handoff_roova_home/`, `design_handoff_roova_checkout/` and
`design_handoff_roova_auth/` (spec plus HTML prototypes — reference only, never shipped). Its tokens are the `:root` block at the top of `assets/css/theme.css`: cream
`#fbf8f3`, navy `#0d3a52`, gold `#b4823c`, sand `#f6f1e8`, ink `#16302f`, **Newsreader** for display
and **DM Sans** for UI, `cubic-bezier(.22,.8,.28,1)` as the standard easing. Six of those colours are
Customizer settings re-emitted as custom properties by `roova_inline_brand_css()`, so change the
default in *both* places or an existing site keeps the old palette.

`--roova-page` is what the page is actually painted with, and it is deliberately **not**
`--roova-cream`: cream stays warm because it is also the text colour on every dark panel. It defaults
to cream, and `roova_body_classes()` adds `.roova-page-white` on the homepage and hotel pages, which
flips it to white on `<body>`. Anything that has to disappear into the page — the map's country
strokes, the pin haloes — reads `--roova-page`, never `--roova-cream`.

Prefer a token over a literal; the handful of literals left are the multi-stop scrims and the
`rgba(13,58,82,…)` hairlines.

Each page that prints its own document also carries its own stylesheet with its own token header (the navy header bar is the exception: it lives in `theme.css`, because hotel pages wear it too) —
`checkout.css`, `auth.css`, `account.css`, `order.css`, `received.css`, `search.css`,
`contact.css`, `destination.css`, `about.css`, `careers.css`. The repetition is the convention here, not an
oversight: the field shell in `account.css` is a deliberate second copy of `auth.css`'s, because the
two are never loaded together and each page has to stand up alone.

`destination.css` is the one page that loads a *second* page's stylesheet as well, and that is the
exception the convention allows for: the destination page draws its hotels with the results page's
own `roova_search_result_card()`, so `search.css` comes with the card rather than a third copy of
its rules being kept in step by hand. See *Destination page*.

## Conventions

- Prefix everything `roova_` / `Roova_`; product meta keys are `_roova_*`; text domain is `roova`.
- Every DB query goes through `$wpdb->prepare()`; every output is escaped; forms and AJAX carry nonces.
- Theme options are Customizer settings read through `roova_option( 'key', $default )`.

## When changing things

- **Strings:** rerun `bin/makepot.py` after adding or editing any translatable string.
- **The bookings table:** bump `Roova_Schema::DB_VERSION`, which triggers `dbDelta` on the next
  `admin_init`. Note `order_item_id` is nullable on purpose — the UNIQUE index has to allow the many
  rows that are still holds and have no order.
- **Releases:** `ROOVA_VERSION` in `functions.php` and `Version:` in `style.css` must match. Bumping it
  also re-runs the once-per-release setup on the next `admin_init` (`roova_setup_version` for the
  checkout page and tax rates, `roova_auth_version` for the two account pages,
  `roova_home_version` for the front page, `roova_contact_version` for the contact page,
  `roova_destination_version` for the destination page and its rewrite rules, `roova_about_version`
  for the About page, `roova_careers_version` for the Join us page, its categories and its job
  URLs' rewrite rules, `roova_seo_version`
  for Yoast's sitemap cache).
  **Bump it for any CSS or JS change that ships to a live site.** Every asset is enqueued with
  `?ver=ROOVA_VERSION`, so an unchanged version means an unchanged URL: browsers, host caches and
  caching plugins keep serving the old file while the new PHP prints markup it does not style. The
  checkout member-price notice went out that way at 1.7.0 and rendered as bare text and a plain
  link; 1.7.1 was the fix.
- **Documentation:** `roova/README.md` ships to the client (setup, how conflict prevention works);
  the root `README.md` is for developers. Keep client-facing behaviour changes in the theme README.

## Other agent configs

`~/.codex/config.toml` and `~/.gemini/settings.json` exist on this machine. If you want their MCP
servers, commands or instructions available in Claude Code, reply `/import` to see what's importable.
