# Roova — hotel group theme for WooCommerce

Roova turns a WooCommerce store into a multi-property hotel booking site. Hotels and rooms are
WooCommerce products, stays are priced per night, availability is date based, and every payment runs
through the normal WooCommerce cart, checkout and orders.

* **Requires:** WordPress 6.4+, WooCommerce 8.0+, PHP 7.4+
* **Text domain:** `roova`

---

## 1. Install

1. **Appearance → Themes → Add New → Upload Theme**, choose `roova.zip`, install and activate.
2. Install and activate **WooCommerce** if it is not active yet (the theme shows a notice with a link).
3. On activation the theme creates:
   * the bookings database table,
   * the **Destination**, **Amenity**, **Facilities**, **Badge**, **Landmark** and **Landmark category** product attributes,
   * a **Find a room** page using the *Hotel search results* template,
   * a **Checkout** page, if WooCommerce has not already made one,
   * two tax rates — **Tourism Tax** 5% and **SST** 10% — but only on a store that has no tax rates
     of its own. See section 11.
4. **Settings → Reading →** set your homepage to a static page so the hotel homepage template is used.
5. **Appearance → Customize → Roova hotel theme →** brand colours, hero text, Google Maps key, hold times.

## 2. Set up the homepage

The homepage runs in a fixed order: hero and search → four booking promises → a photo band →
your hotels → the destination mosaic → a second photo band → the map of where you are.

Everything on it is edited from **Appearance → Customize → Roova hotel theme**:

| Section | Where |
|---|---|
| Hero photo, eyebrow, headline, sub-heading | **Homepage hero** |
| The pills under the search bar | **Homepage hero → Popular searches** — one per line, `Malacca old town \| malacca` points a pill at a destination |
| The four promises under the hero | **Booking promises** — clear a title to drop that promise |
| Both full-width photo bands, and the words on the first one | **Homepage sections** |
| Section headings, and switching the hotels, destinations or map sections off | **Homepage sections** |
| The "Support" link beside the account control | **Header** |
| The logo on the account pages, a photo each for their panels, the headlines and the two figures | **Sign in and sign up** |
| Footer: logo, brand name and line under it, short description, column headings, Guest support heading, WhatsApp link text, status line, copyright line, the three legal links | **Footer** |

Photography does the heavy lifting here. The theme ships with three stand-in photos — the hero and
both full-width bands — so a fresh install already looks like the design; choosing your own image in
the Customizer replaces the one underneath it. Hotel cards and destination tiles have no stand-in:
they use the hotel's product image and the destination term's tile image.

> The four promises ship with wording taken from the client's reference — best rate, no booking
> fees, instant confirmation, 24/7 support. **Check each one is true for your hotels before you go
> live**, and reword or remove any that is not.

## 3. Add your destinations

**Products → Attributes → Destination → Configure terms.**

Add one term per city or area (Ampang, Subang Jaya, Kajang, Serendah…). Each term can have a tile
image and a colour, used by the destinations mosaic on the homepage. Destinations power the search
box, the homepage mosaic, the coverage map and search filtering — adding a new one never needs code.

Each term also takes a **latitude and longitude**, which is where it is pinned on the homepage map.
The theme already knows the Klang Valley and Malacca towns (Ampang, Kajang, Kota Damansara, Malacca,
Rawang, Subang, Taman Melawati and a few more), so you only need to fill these in for somewhere else.
A destination with no coordinates is simply left off the map — never guessed at.

Put a hotel in a destination from **Product data → Hotel Details → Destination** (start typing to
search). That one choice does three jobs: it is the hotel's location line, it decides which searches
the hotel appears in, and it becomes a link — in the breadcrumb and under the hotel name — that opens
that destination's own page, keeping the dates and guests the guest already chose.

A hotel can sit in more than one destination if that is useful; the first one is shown as its
location.

### The destination page

Every destination name on the site — the homepage mosaic, the pins and rows on the coverage map, the
popular searches under the hero, the breadcrumb on a hotel page — opens **the town's own page**. It
is created for you at `/destination/` and shows one destination at a time, chosen by the link that
was followed.

It has three parts, and everything on all three is your own content:

1. **A header with the destination's photograph**, its name and its description. The photograph is
   the **tile image** you already chose for the homepage mosaic — one picture per town, not two to
   keep in step — and the words under the name are the term's own **Description**. With no photo the
   band falls back to the destination's colour, and with neither it is plain navy.
2. **"Where we put our guests in …"** — every hotel in that destination, on the same card the search
   results page uses, priced and checked for availability against the guest's own dates. **See all
   availability** opens the full results page filtered to the town.
3. **"What guests go out for"** — the landmarks you have put in that destination (see *Landmarks*
   below), with buttons along the top to narrow them to one category.
4. **"On the map"** — every hotel and every landmark in that destination on one map, with a list
   beside it. This one always shows the whole town: narrowing the landmark cards above to *Cafés*
   does not empty the map underneath. Clicking a row in the list moves the map to that place and
   names it in the card in the corner; **clicking a marker on the map opens that hotel or landmark
   in Google Maps**, in a new tab, so the page a guest was reading stays where it was. The map
   itself can still be dragged and zoomed.
   A place needs its **pin** filled in to get a marker; one without is still shown on its card
   above, it just has no marker here.

A destination with no hotels shows the sections it can fill and leaves the rest off; a destination
with no landmarks simply has no landmarks section. Opening `/destination/` with no town chosen shows
the whole mosaic instead, so the link is never a dead end.

**Each town has its own address**, such as `/destination/ampang/`, so Google treats it as a page of
its own. The page title is **"Hotels in Ampang"**, and it is listed in your sitemap. The text Google
shows under that title is the destination's **Description**, so write two or three sentences there
about the town. Until you do, a plain sentence is used instead, saying how many hotels are in the
town. Older links such as `/destination/?roova_dest=ampang` still work, and they tell Google the
clean address is the real one.

If you change the Destination page's slug, save it once and every town follows it to the new address.

## 4. Add your amenities

**Products → Attributes → Amenity → Configure terms.**

Every amenity can be given an **icon**: pick one from the bundled set (Wi-Fi, parking, pool, breakfast,
air conditioning, kettle, mirror, slippers, private bathroom, and around forty more), or upload your
own SVG/PNG.

You usually do not have to pick one. If the term's name matches a bundled icon exactly — *Mirror*,
*Slippers*, *Smoking area*, *kettle*, *Private bathroom*, *Shower*, *Non-smoking*, *Air conditioning*
and so on — that icon is used automatically. Choosing an icon overrides the match, and anything with
no match shows a neutral tick.

Amenities are chosen on a hotel from **Product data → Hotel Details → Amenities**: start typing and
the list narrows, click a name to add it, click the × on a chip to remove it. (They can also be set
from the product's **Attributes** tab — both screens edit the same thing, so use whichever you
prefer.) For rooms, use the Attributes tab.

## 5. Add your facilities

**Products → Attributes → Facilities → Configure terms.**

Facilities are the plain checklist shown in the **Facilities** panel just above "Select your room"
(Free Wi-Fi, Free parking, Check-in [24-hour], Laundry, Daily housekeeping…). They need no icon —
every one is listed with a tick — so adding the term is all it takes. Choose them on a hotel from
**Product data → Hotel Details → Facilities**, the same search-as-you-type field as amenities.

Amenities and facilities overlap on purpose: amenities are the illustrated highlights, facilities are
the full list.

### Landmarks

**Products → Attributes → Landmark → Configure terms.**

A landmark is a place your guests have heard of — Petronas Twin Towers, USJ 21 LRT Station, a mall,
a beach. Keeping them here means each one is described once, instead of being retyped on every hotel
that sits beside it.

Each landmark carries:

| Field | What it is for |
|---|---|
| **Name** | What it is called — the words a guest reads |
| **Description** | A sentence about the place |
| **Destination** | The town it is in — picked from your own destinations |
| **Category** | What kind of place it is — *Cafe*, *Shopping mall*, *Restaurant*… |
| **Title image** | A photo of the landmark itself |
| **Distance** | How far away it is: a number, and whether that number is **km** or **m** |
| **Location (Google Maps link)** | Open the landmark in Google Maps, press **Share**, copy the link and paste it here |
| **Pin on the map** | Search for the place and drag the pin to it — this is where its marker goes on the destination page's map |
| **Pin (latitude, longitude)** | The two numbers the pin above writes. You can type or tidy them by hand |

**The destinations in that dropdown are your own**, the ones under *Products → Attributes →
Destination*. Every destination is offered, including one with no hotels in it yet — a landmark is
often the first thing written about a town. A landmark can be left on *— None —*, and one whose
destination is later deleted simply goes back to showing nothing rather than a town that no longer
exists. The destination is listed in its own column on the Landmark screen, beside the category and
the distance.

**The categories are yours to edit: Products → Attributes → Landmark category → Configure terms.**
*Cafe*, *Shopping mall* and *Restaurant* are created for you to start with — add *Night market*,
*Hospital*, *Beach* or anything else the same way you add a badge, and they appear in the **Category**
dropdown on every landmark. Drag them into the order you want them listed in. A landmark can be left
on *— None —*.

Notes worth knowing:

* **The distance is a number, not a sentence.** Type `20.6` and choose *km*, or `470` and choose *m*.
  Leave it empty if the distance is better left unsaid — an empty field simply shows nothing.
  Anything that is not a distance (a word, a negative number) is cleared when you save.
* **Only a Google Maps link is kept.** Anything else is dropped when you save, and the landmark is
  then searched for by name instead — so the link never opens somewhere unexpected.
* **The pin is optional, and it is separate from the link.** The link is where "View on map" takes a
  guest; the pin is where the marker sits on the destination page's map. A landmark with no pin is
  still listed with its picture, description and distance — it simply has no marker. Half a
  coordinate is cleared when you save rather than dropping the pin somewhere nobody meant.
  **The map needs a Google Maps API key** (*Appearance → Customize → Google Maps*); without one the
  section on the destination page is the list alone, and every row still opens in Google Maps.
* **Where a landmark shows up.** Landmarks are printed on **the destination page** of the town they
  are in — the "What guests go out for" cards and the map beneath them, filtered by category. The
  landmarks on hotel pages and results cards are a different list: they still come from the
  **Popular landmarks** and **Nearby landmarks** boxes on *Product data → Hotel Details* (section 7).

## 6. Badges and the search results page

**Products → Attributes → Badge → Configure terms.**

Badges are the small pills in the corner of a hotel's photo on the **Find a room** results page —
*Popular*, *Best sale*, *Best value*, *Top rated*, *New*. Those five are created for you; add,
rename or delete them like any other attribute.

Give a hotel its badges from **Product data → Hotel Details → Badges**. A hotel can wear more than
one: pick as many as apply. A card shows up to three, the first in gold and the rest in navy, so
there is always one the eye lands on first.

**Which badge comes first** is the order of the terms on *Products → Attributes → Badge → Configure
terms* — drag them into the order you want and the gold one follows.

### What a results card shows

Everything on a card comes from the hotel itself:

| On the card | Comes from |
|---|---|
| Name and star rating | The product title and **Hotel Details → Star rating** |
| Location | The hotel's first **Destination** |
| The distance beside it | One of the hotel's **Popular landmarks** — see below |
| The five pills | The hotel's **Amenities**, with their icons |
| The row under them | Three **Facilities**, then three **Popular landmarks** (no distances) |
| Score and review count | Guest reviews, or the **Hotel Details** figures until there are any |
| Price | The cheapest room that can take the guest's dates and party |
| Badges | **Hotel Details → Badges** |

**Front desk [24 hours]** is on every card and is not a setting — it is a promise the site makes for
every hotel it lists.

The landmark beside the location ("400 m to Plaza Damas") is picked from the hotel's **Popular
landmarks** box, and only from the lines that have a distance after the `|`. The same hotel always
shows the same one, so the card does not change under a guest between page loads. If you would
rather feature a different landmark, give it a distance and take the distance off the others — or
reorder the box so the ones you do not want to feature have no distance.

A hotel with no landmarks simply shows its destination, and one with no badges shows no pills.

### The bar at the top

The results page has its own navy header rather than the site's cream one, and it carries the same
**Primary** menu (see section 13), the wordmark, the Sign in / Manage account button and the search
bar the results answer to. The page a guest is looking at is underlined in gold.

The **Destination or hotel name** box always opens empty. The page lists **every hotel** unless the
guest typed a destination or hotel name and pressed Search, or clicked a destination tile. Then the
heading says what the list is filtered by ("Hotels in Ampang"). Opening the page from the menu later
shows every hotel again, whatever the guest searched for before. Their dates and party size are
still remembered.

### Sorting

Guests can reorder the list with the **Sort** control: *Recommended*, *Price · low to high*,
*Price · high to low* and *Guest rating*. Hotels with no rooms free for the chosen dates stay at the
bottom whichever order is chosen.

## 7. Add a hotel

**Products → Add New**, then set **Product data → Hotel**.

| What | Where |
|---|---|
| Photos | Product image + product gallery |
| Description | The main product description |
| Destination | **Hotel Details** tab → Destination (or the Attributes tab) |
| Amenities | **Hotel Details** tab → Amenities (or the Attributes tab) |
| Facilities | **Hotel Details** tab → Facilities (or the Attributes tab) |
| Badges | **Hotel Details** tab → Badges (or the Attributes tab) |
| Address, latitude, longitude, map zoom | **Hotel Details** tab → the map (see below) |
| Check-in / check-out times, star rating | **Hotel Details** tab |
| Reception phone | **Hotel Details** tab → Reception phone |
| Guest score and the Cleanliness / Location / Service bars | **Hotel Details** tab |
| Popular landmarks | **Hotel Details** tab — one per line, `Name \| 20.6 km` |
| Nearby landmarks | **Hotel Details** tab — one per line, `Name \| 470 m` |

Hotels are never added to the cart; they are the page guests browse. Their price display is "From …",
taken from the cheapest room.

### Setting a hotel's address on the map

Under **Hotel Details → Location** there is a Google map with a **Find on Google Maps** box above it.

1. Type the hotel's name or street address and press **Search** (suggestions appear as you type if
   your key has the Places API enabled).
2. The pin drops on the result, and the **Address**, **Latitude** and **Longitude** fields below fill
   in by themselves.
3. **Drag the pin** to the exact entrance if the result is a little off. The address and coordinates
   follow it. Clicking anywhere on the map moves the pin too.
4. Zooming the map sets **Map zoom**, which is how close the map on the hotel page starts.

Everything is still an ordinary field, so you can tidy the address by hand afterwards — write it the
way you want a guest to read it. Nothing is saved until you **Update** the product.

**Google Maps link** is optional and sits under the map. Open the hotel in Google Maps, press
**Share**, copy the link (it looks like `https://maps.app.goo.gl/67BUxgY2UywQvDKS9`) and paste it
here. Tapping the map on the hotel page then opens exactly that place. Leave it empty and the map
opens the place the search above found. Only Google Maps links are kept; anything else is ignored.

On the hotel page, **tapping anywhere on the map opens Google Maps** in a new tab, so there is no
separate "Get directions" link under it any more. The map in the sidebar is a picture of where the
hotel is; one tap gets the real thing, where a guest can get directions, see photos and read Google's
own reviews. Because the whole map is a link, it no longer pans or zooms in place.

This needs a Google Maps API key in **Appearance → Customize → Google Maps**, the same key the maps
on hotel pages use, with **Maps JavaScript API** and **Geocoding API** enabled for it. Without a key
the tab says so and you can type the address and coordinates in yourself, as before.

The **reception phone** is shown in its own **Contact** panel down the side of the hotel page, as a
number a guest can tap to call. Write it however you want it read — spaces, brackets and dashes
are all fine, they are stripped out of the number that is actually dialled. Leave the field empty and
the panel is left off that hotel's page entirely.

At the foot of every hotel page, **Other hotels** shows four of your other hotels as cards, picked
at random each time the page loads. The hotel being viewed is never one of them. Clicking a card
opens that hotel's page, and the guest's dates come along with them. There is nothing to set up.
If you have fewer than four other hotels, the row shows the ones you have. A site with only one
hotel leaves the row off.

## 8. Add rooms

**Products → Add New**, then set **Product data → Room (bookable)**.

* **General → Regular price** is the rate for **one room for one night**. Totals are rate × nights.
* **Room Details** tab:
  * **Hotel** — which hotel this room belongs to (required, or guests cannot find it).
  * **Units of this room type** — how many identical rooms exist. This is what prevents double
    bookings: the room stays bookable until every unit is taken on one of the requested nights.
  * **Minimum nights**, **max adults / children per room**, size, beds, view.
* Room photos come from the product image and gallery, shown in the "Room photos and details" modal.
* Rooms do not appear in the shop catalogue — they are booked from their hotel page.

### The order rooms are listed in

Under **Select your room** on a hotel page, rooms are listed in the order you set them in — the
drag order under **Products**, and then alphabetically for any that share it — with one rule on
top: **a quad room is always listed last**.

Any room whose name has *Quad* in it counts — *Quad room*, *Quad Room (4 pax)*, *Deluxe Quad
Suite*, *Quadruple room* — so renaming it does not quietly stop the rule working. A name that
merely contains those letters inside another word (*Squad bunk room*) is left where it is. If a
hotel has two quad rooms they both go to the bottom, keeping their order relative to each other.

Everything else stays exactly where you put it; only the quad moves.

## 9. How the booking system prevents conflicts

**One booking at a time.** The cart holds a single room type: booking a room empties the cart first, so
what a guest pays for is always the stay they just chose, and the dates their old cart was holding go
straight back on sale. Guests are told the previous room was replaced. They can still book several
rooms of the *same* type in one stay — that is the "Rooms" number in the search bar.

**"Book now" goes straight to checkout.** There is nothing to add to the booking, so the cart page is
skipped. If the room cannot be held after all — someone else took the last one in the same second —
the guest stays on the hotel page with the reason, and whatever they had in the cart is still there.

1. **Adding to cart places a hold.** The dates are reserved for 30 minutes (Customizer → Booking).
   Another guest cannot take the last unit while it sits in someone's cart.
2. **The cart is re-checked** every time it or the checkout is viewed, and expired holds are ignored
   immediately — nothing depends on a cron job running on time.
3. **Checkout re-checks under a lock.** Each room is checked inside a MySQL named lock, so two guests
   racing for the last unit are serialised: one order goes through, the other gets a clear error and no
   booking row.
4. **Payment is what books the room.** Placing an order does not take the dates on its own. Until the
   order is paid it shows as *Awaiting payment — dates not held* on the Bookings screen and the room
   stays on sale, so an abandoned checkout costs the hotel nothing. Paid or processing → confirmed and
   the dates are taken. Cancelled, refunded or failed → nothing was ever held. An order waiting on a
   bank transfer is treated the same way: money not yet received is a room not yet sold.
5. If a *paid* order ever ends up overbooked — two guests paid for the last room seconds apart, or an
   admin changed something by hand — the booking is kept and a loud order note tells staff to contact
   the guest. A paid stay is never silently dropped.

That fourth point is a trade: the hotel is never blocked by orders nobody paid for, and in exchange
there is a short window, between one guest placing an order and paying for it, in which somebody else
can pay for the same last room. Point 5 is what catches it. If you would rather unpaid orders held
their dates for a while, that is a one-line filter — see *Filters* at the end.

Availability maths: for a requested stay, every overlapping booking is added up **per night**, and the
busiest night decides. A room with 8 units is bookable while fewer than 8 units are taken on each of
those nights. Same-day turnarounds do not collide: a guest checking out on the 5th frees that night
for a guest checking in on the 5th.

## 10. The checkout page

The theme replaces WooCommerce's checkout with one built for room bookings. You do not have to set it
up — it takes over the checkout page whatever that page contains, including the block checkout that
WooCommerce installs by default.

You will find **Checkout** under **Pages**, alongside Cart, Shop and My account. The theme checks it is
there and puts it back if it goes missing, so there is nothing to create by hand. Editing that page
does not change what guests see: the checkout below is drawn by the theme, not by the page's content.
The page it points at is set under **WooCommerce → Settings → Advanced → Checkout page**.

What a guest sees:

* A stripped-back header — just your wordmark and "Secure booking". No menu, nothing to click away
  with.
* A photo banner reading "Checkout" and, under it, how many rooms are being held.
* **Guest information** — first name, last name, phone and email. Nothing else: a stay has no delivery
  address, so every address, company and country field is gone. **A signed-in member finds all four
  already filled in** from their account.
* **Order notes** (optional).
* **Payment options** — one card per payment method you have switched on in **WooCommerce → Settings →
  Payments**. Their titles and descriptions are your own; choosing a card opens its description. Add,
  rename or reorder a gateway there and the cards follow.
* **Booking terms** — a checkbox the guest has to tick. It links to the terms page set in
  **WooCommerce → Settings → Advanced → Terms and conditions**, or to the link in **Customizer →
  Roova → Checkout** if you have not set one.
* **Book now**, showing the live total ("Book now — RM724.50"), and the reassurance line
  underneath (Customizer). A payment method that insists on its own wording — PayPal's "Proceed to
  PayPal" — still gets it.
* On the right, the **order summary**: every room in the cart with its photo, hotel, dates, nights and
  guests, a coupon box, the totals, and a countdown showing how long the rooms stay held.
* Under the total, for a guest with no account, **what the stay would cost as a member** — *"If you
  sign up, the total will be $710.01"* — with a **Sign up** button beside it. The figure is the
  discount on your first RoovaVIP tier (Bronze, 2% as shipped), tax included, and it is exactly what
  a new member is then charged for the same stay. It updates when a coupon is applied. The button is
  a link, not a step — it never gets between the guest and the booking, and it brings them back to
  checkout afterwards with their rooms still held. Members never see it. It is only shown when that
  tier actually gives something: set Bronze's discount to 0 (or switch sign-up off) and it
  disappears, so it never promises a price the checkout will not honour.
* There is no way to delete a room from the summary. The cart holds one booking, so removing it would
  only empty the checkout — a guest who wants a different room goes back to the hotel page and books
  it, which replaces what was in the cart.

The banner photo, the eyebrow, the header reassurance and the line under the Book now button are
all in **Customizer → Roova hotel theme → Checkout**.

Guests are told about a problem next to the field it belongs to, and the order cannot be placed until
the name, phone, email and terms are all filled in.

WooCommerce's "*… has been added to your cart*" message is not shown on this page — the order summary
beside the form already lists every room. It still appears on hotel pages, where it is the
confirmation that the room went in, and anything that actually needs the guest's attention (a room
that has sold out, a payment problem) is still shown here.

### After they pay: the confirmation page

The page a guest lands on once the booking is made. Everything on it is read from the order itself,
so there is nothing to keep up to date:

* **The booking** — room, hotel, check-in and check-out, nights, guests, and the price broken down
  the same way the checkout summary breaks it down.
* **The order** — number, date, total and status, across the top.
* **Their details** — the name, phone number and email they gave you. Signed-in members get an
  *Edit* link through to their account.
* **Your hotel's contact details** — the address (linked to the map) and the reception number from
  the hotel's **Hotel Details** tab, plus the check-in and check-out times. Fill the phone number in
  and it appears here, tappable on a phone. Leave it blank and the row simply is not shown.
* **What happens next** — your hotel confirms directly (by name), the two emails they will get, and
  the cashback the stay will earn, if any. See section 19.

Two things worth knowing:

* **The cashback line only appears when it is true.** It is shown to a signed-in member whose stay
  actually matches one of your offers — the right hotel, and at least as many nights as the offer
  asks for. If no offer matches, or the guest checked out without an account, the line is left off
  rather than promising something vague. It shows the amount and the date it will clear.
* **A booking still waiting for payment says so.** Bank transfer and any unpaid order read "Booking
  received" and say the rooms are being held until the payment clears, not "Booking confirmed". A
  failed payment says that plainly and leads with a **Pay now** button.

**Download voucher** prints the page — see section 16, which works the same way.

## 11. Taxes

A fresh install starts with two rates, added on top of the room rate and shown as their own lines in
the order summary:

| Tax | Rate |
|---|---|
| Tourism Tax | 5% |
| SST | 10% |

**Change them at WooCommerce → Settings → Tax → Standard rates.** Edit a percentage, rename a tax, add
a third or delete one — the checkout summary, the confirmation page, the order and the emails all
follow. The percentage in the label ("SST (10%)") is read from the rate, so it is never out of step
with what is actually charged.

Two things worth knowing:

* Each tax needs its own **Priority**. WooCommerce charges one rate per priority, so two rates sharing
  a priority means only the first is applied. Tourism Tax is priority 1, SST is priority 2; a third
  tax needs priority 3.
* Both are charged on the room rate, not on each other. Tick **Compound** on a rate if it should be
  charged on top of the ones above it.

The theme only ever adds these rates to a store that has **no tax rates at all**. Once they exist they
are yours — theme updates never change them.

Under **Settings → Tax** you can also switch *Display tax totals* to "As a single total" for one
combined line, or turn tax off entirely under **Settings → General**, in which case the summary shows
"Taxes & fees — Included".

## 12. Managing bookings

**WooCommerce → Bookings**

* **All bookings** — filter by hotel, status, date range, guest name or order number. Confirm or
  cancel any booking by hand.
* **Availability** — a month grid per hotel showing how many rooms of each type are free every night.

Each order also has a **Bookings** panel on its edit screen.

### Order statuses and what guests see

A paid booking sits at **Processing**. You don't need to change it: once the check-out date
arrives, the website shows the stay as **Completed** on its own. That opens the review form for the
guest, counts the stay toward their VIP tier and cashback, and sends the "Review us" email.

Set an order to **Completed** by hand only when a stay is **over** before its check-out date, for
example a guest who leaves early. The website then shows it as completed straight away, with
everything above following, and the room stays booked for the original dates. Don't use
Completed to mean "confirmed": Processing already means the booking is paid and the room is
held, and marking an upcoming stay Completed tells the guest it has already happened.

**Cancelled**, **Refunded** and **Failed** always show as cancelled and free the room. An unpaid
order shows as **Payment due**.

### Unpaid orders don't email the guest when they are cancelled

When a guest leaves the payment page without paying, WooCommerce cancels that order on its own
after the **Hold stock** time (WooCommerce → Settings → Products → Inventory, 60 minutes on this
site). The guest has often booked again and paid in the meantime, so an email saying "your order
has been cancelled" makes them think the booking they paid for was cancelled.

The theme stops that email. If an order goes from **Pending payment** or **Failed** to
**Cancelled** and was never paid, the guest gets no email about it. This covers WooCommerce's own
emails and any added by a plugin such as YayMail. You still get the store's "Cancelled order"
notice, and a paid booking you cancel still emails the guest as normal.

## 13. Menus and pages

* Activating the theme creates a **Home** page and sets it as your site's front page under
  **Settings → Reading**. It shows up under **Pages** alongside Checkout, My account, Sign in,
  Sign up, Find a room, Destination, Contact and About, so every page the theme relies on is listed in one place — but what a
  visitor sees at your homepage is still drawn entirely by the theme; the Home page's own content
  is never shown. If you already had a static front page configured, the theme leaves it exactly
  as it was.
* Create a menu and assign it to **Primary**; a good set is Hotels, Destinations, Why book direct.
  It is drawn in the site header on every page, and in the navy bar at the top of the **Find a room**
  results page, the **Contact us** and **About us** pages, every hotel page and every **destination** page. On a narrow
  screen they all collapse behind the ☰ button. Assign no menu and none of those headers shows one.
* The **Destination** page is one page that draws whichever town was linked to — you never need a
  page per destination. Leave it where it is; if you delete it, the theme puts it back on the next
  release, and while it is missing every destination link falls back to the filtered results page.
* The footer has three link columns, each its own menu location — **Footer column 1 / 2 / 3**. A
  column with **no menu assigned** shows the theme's own pages instead: Explore (Find a hotel,
  Destinations), Company (About us, Contact us — each only while that page is published) and Your
  account (Sign in and Create account for a visitor, then My bookings, RoovaVIP and Cashback rewards).
  Assign a menu to replace a column with your own links. The headings are set in **Customize → Footer**.
* The footer's **Guest support** column uses the phone, WhatsApp and email from **Contact page**, and
  its round icons the links under **Social links** — an empty one is left out. **Terms of use**,
  **Privacy policy** and **Cookie settings** in the bottom bar are a text and a URL each under
  **Customize → Footer**; a link with no URL is hidden until you have the page to point it at.
* The top right of the header is the **account control**: one button, reading "Sign in" for a visitor
  and "Manage account" — linking to **My account** — once they are signed in. See the next section.

## 14. Sign in and sign up

Activating the theme creates two pages — **Sign in** (`/sign-in/`) and **Sign up** (`/sign-up/`) — and
gives them the matching page templates. They are ordinary pages, so you can rename them or move them
in a menu; keep the template assigned and everything keeps working.

* **Signing out** is WooCommerce's own logout link, on the My account page.
* **"Forgot password?"** goes to WooCommerce's lost-password form.
* Someone who is signed out and opens **My account** is sent to the sign-in page and back again
  afterwards, so the site only ever shows one login form — the designed one.
* Signing up creates a **customer** account with the name, email and phone already filled in, so
  checkout does not ask for them a second time.
* **New accounts confirm their email address before they can be used.** Signing up sends a link to
  the address; opening it confirms the account and signs the member straight in. Until then they
  cannot sign in at all — trying tells them so and offers to send the link again. The link works
  for 48 hours, and asking for a new one replaces the old.
  * There is no "confirm your email address" box on the form any more. Re-typing an address only
    catches a slip of the fingers; a link that has to arrive at the real inbox catches everything.
  * Members who already had an account before this were let in as they were — nobody is locked out
    by it.
  * Only one email is sent. WooCommerce's own "welcome" email is held back until confirmation is
    off, so nobody gets two messages a second apart.
  * If your host cannot send email, nobody can finish signing up. Test it: create an account and
    check the link arrives. An SMTP plugin is the usual fix.
  * If a form ever comes back saying **"That form had expired"**, the usual cause is a page cache
    serving an old copy of the sign-in or sign-up page. Exclude both pages from caching — they are
    forms, and there is nothing on them worth caching.
* Sign-up is **on out of the box** and does not depend on any WooCommerce setting. To close it, untick
  **Let guests create accounts** under **Sign in and sign up** in the Customizer: the sign-up page then
  shows a short note instead of the form, and sign-in keeps working for members who already have an
  account.
* The two pages print your **logo** where every other page prints the site name. It is its own
  Customizer setting because these pages are white: the version of a logo that sits on the homepage
  hero is usually the light one, and it would disappear here. Upload the full-colour version under
  **Sign in and sign up → Logo on these pages**, or leave it empty for the one the theme ships.
* Each page has its **own panel photo**, plus its headline and the two shared figures, under
  **Sign in and sign up** in the Customizer. Clear either figure and its column disappears — do not
  leave a number there that your hotels cannot back up.
* The two photos the theme ships with (the Petronas Towers on sign in, Batu Caves on sign up) are
  small — smaller than the panel they fill, so they look a little soft on a large screen. **Replace
  them with your own at 700 × 900 or larger** and the panel sharpens up. Portrait crops suit it best.
  If you change a photo, check the white text over it is still easy to read — a picture that is bright
  along its bottom edge is the one to watch.

## 15. My account

**My account** is WooCommerce's page, laid out to the Roova design. It has six tabs — Profile,
Bookings, Reviews, Likes, VIP and Cashback rewards — and everything on it is read from your site as
the page loads: orders for the bookings, guest reviews for the reviews, each member's saved list for
the likes, the tiers you set up for VIP, and each member's own cashback ledger. There is nothing to
fill in.

* **Profile** — first name, last name and phone, already filled in from the member's account, plus a
  password panel. The email address is shown but not editable: it is the sign-in ID. Saving writes
  the same fields checkout fills itself in from, so a member who corrects a name here does not have
  to correct it again at checkout.
* **Bookings** — one card per stay, newest first, with a status chip: **Upcoming**, **Completed**,
  **Cancelled**, or **Payment due** for an order that has not been paid for yet. **View voucher**
  opens the booking in full — see section 16. An order that still needs paying says **Pay now** and
  goes straight to payment instead.
* **Reviews** — see section 17.
* **Likes** — the stays a member has saved with the heart on any hotel card or hotel page. Tapping
  the heart again removes it.
* **VIP** — see section 18.
* **Cashback rewards** — see section 19.

The address book, lost password and the rest of My account are WooCommerce's own screens and are
unchanged.

The theme keeps the **My account page** itself in place: if it is missing, unpublished or in the
trash, it is restored (or created) the next time you open the dashboard. Deleting that page breaks
the account button, signing in, and the link in the confirmation email — so it is put back rather
than left broken. Its content is never rewritten, so anything you have added to it stays.

## 16. The booking voucher

**View voucher** on a booking card opens that order on a page of its own: the room and hotel, check-in
and check-out, nights and guests, what was charged (with any discount and each tax as its own line),
who booked it, how it was paid, and the note the guest left at checkout. Every figure is read from the
order itself, so it always matches what WooCommerce shows you in the admin.

The buttons under it change with the booking:

* **Order again** on a finished stay opens that hotel at that room, with the same number of guests, so
  the member picks new dates and books it in a couple of clicks. It does not put the old dates back in
  the cart — they are in the past.
* **Download voucher** prints the page. Every browser can save that as a PDF. The printed sheet drops
  the menu and the buttons and keeps your wordmark at the top, so it is something a guest can hand
  across a hotel desk.
* **Write a review** appears only when the member actually can — a stay they finished, at a hotel they
  have not reviewed yet — and opens that hotel's page.
* **Pay now** replaces the lot on an order that has not been paid for.

A member can only ever open their own bookings; anyone else gets WooCommerce's usual "Invalid order".

## 17. Guest reviews

A review is a normal **WooCommerce product review** on the hotel, so it appears under **Comments** in
the dashboard and is moderated there like any other. What the theme adds is who may write one, and
what a review carries:

* Only a guest who has **completed a stay at that hotel** can review it, and only **once per hotel**.
* A review carries three sub-scores — **Cleanliness, Location and Service** — and an **overall**,
  which is simply the average of the three.
* **A review is published only once you approve it.** Until then the member sees their own review
  marked *Waiting to be published* — on the hotel page and on their account — and nobody else sees
  it at all. It is not counted in the hotel score either.
* Reviews follow WooCommerce's own settings: switch reviews off under **WooCommerce → Settings →
  Products**, or close discussion on one hotel, and the form disappears for it.

> **If a review does not appear, check Comments.** WordPress holds a comment from anyone who has
> never had one approved before, so a guest's *first* review always waits for you under
> **Comments → Pending**. That is WordPress's **Settings → Discussion → "Comment author must have a
> previously approved comment"** setting — untick it to publish reviews straight away, or leave it
> on and approve them as they come in. **Settings → Discussion → "Comment must be manually
> approved"** holds every review, first or not.

### On the hotel page

Every hotel page ends with a **Guest reviews** section: the hotel's overall score and its three
averages, then the form, then what other guests wrote. Each review shows the guest's name, the month
they stayed, a *Verified stay* badge, its three sub-scores and its overall.

* **Write a review** is only there for a guest who has finished a stay at that hotel and has not
  reviewed it yet. Everyone else is told why instead: a signed-out visitor gets a **Sign in** link, a
  member with a booking that has not been completed is told the form opens after they check out, and
  someone who has already written one is thanked.
* Guests can re-order the list by **Most recent**, **Highest rated** or **Lowest rated**, and **Show
  more reviews** lengthens it. Both are ordinary links, so they keep working if a guest's browser
  blocks scripts, and a longer or re-sorted list can be linked to or bookmarked.
* A hotel with no reviews that the visitor cannot review either shows no section at all, so a
  brand-new site is not covered in empty panels.
* The score box in the sidebar, the stars on the hotel cards and the section all quote the **same
  number**. Until a hotel has its first approved review, that number comes from the Hotel Details
  tab, so a new hotel still shows something.

The **Reviews** tab in My account is the second way in — it lists a member's own reviews and offers a
gold "Rate your stay at ..." prompt for any stay still waiting for one, which is useful for a guest
who never reopens the hotel page.

### The "Review us" email

After a guest checks out, the site emails them once, asking them to review the hotel. The button in
the email opens the hotel page already scrolled down to **Write a review**. If they are not signed
in on that device, they see a **Sign in** link there first, and it brings them straight back to the
form.

Find it under **WooCommerce → Settings → Emails → Review us**. You can:

* switch it off or on (it is on when the theme is installed)
* choose **Days after check-out**. The default is 1, so a guest who leaves on Monday gets it on
  Tuesday morning. The email goes out around 9:00 am, site time.
* rewrite the subject, the heading and the closing line. Use `{hotel_name}` anywhere to insert
  the hotel's name. The default subject is "How was your stay at {hotel_name}?"
* change its colours and logo along with every other store email, under the **Email template**
  settings on the same screen.

Who gets it:

* **Only paid stays.** A cancelled, refunded or unpaid booking is never asked.
* **Only guests with an account.** A review is checked against the account's own bookings, so a
  guest who booked without signing up has nothing to check it against and is not emailed.
* **Only guests who have not reviewed that hotel yet**, and only while reviews are switched on.
* **Once per booking.** A note is added to the order when it is sent ("Review us" email sent to
  the guest for …), so the front desk can see it.
* **Recent stays only.** Switching the email on does not write to every guest you have ever had:
  it covers stays that ended within the last week or so.

The site's scheduled tasks need visitors to run, which is normal for WordPress. On a very quiet site
an email can arrive a little later than 9:00. A missed morning is caught up the next day.

## 18. RoovaVIP

Members climb tiers by **completing bookings** — a stay counts once the guest has checked out and the
order is paid. Nothing else counts: no spend thresholds, no expiry dates.

Set the tiers up under **WooCommerce → Settings → RoovaVIP**:

* **Add tier** gives you a name, the number of completed bookings it needs, a **checkout discount** and
  a number of **free nights**. The order you add them in does not matter — tiers are sorted by that
  number.
* **Add benefit** adds a row to a tier: an icon, the benefit, and a note under it. These are shown to
  the member on the VIP tab; nothing in that list changes what anyone is charged, so only promise what
  your front desks will honour.

### The checkout discount and the free nights

These two are the benefits the theme pays out itself, so they are worth being sure about before you
type a number into either. **Bronze ships with a 2% discount; everything else ships at 0**, Gold
included. Bronze is the tier signing up puts a member on, and its 2% is what the checkout quotes to a
guest without an account. The higher tiers start at nothing, because what you give away is your
decision, not the theme's — but a member who climbs from Bronze to a tier left at 0% will stop getting
the 2%, so give each tier at least Bronze's discount.

**Already set up your tiers before this update?** Your saved settings are kept as they are, so Bronze
stays at whatever you saved (0% unless you changed it). Set it to 2 under **WooCommerce → Settings →
RoovaVIP** to switch the discount — and the checkout's sign-up price — on.

* **Checkout discount** is a percentage off the booking total, taken automatically when a member on
  that tier reaches checkout.
* **Free nights** takes whole nights off the same total. One free night is worth **one room for one
  night** at the rate the guest was quoted: a 3-night stay in a $210 room is $630, and one free night
  makes it $420 before tax. Two free nights make it $210.
* **Never more nights than the stay has.** Two free nights against a one-night booking credit one, and
  the summary says *1 free night* — you will never see a guest told they got two when they got one.
* **A free night is one room-night, not one per room.** A member booking three rooms for three nights
  with one free night gets one night of one room, not three.
* **The member sees exactly what came off.** The order summary gains a line for each — *VIP Gold: 2
  free nights* and *VIP Gold discount (10%)* — with the amount beside it, and the same lines appear on
  their booking voucher, on the order in **WooCommerce → Orders**, and in the emails.
* **Both are measured against the same subtotal**, so each line adds up against the rooms above it
  rather than against the other line. A member with 1 free night and 10% on a $630 stay sees −$210 and
  −$63.
* **Tax follows them both.** A discounted stay is taxed on the reduced amount, so the total the guest
  pays really is that much less — not a discount on the rooms and full tax on top.
* **They can never come to more than the stay is worth.** Set a tier generously enough and a booking
  simply lands at zero; the free nights are honoured first and the percentage takes whatever is left.
* **They stack with a coupon, safely.** The percentage comes off what is left after the coupon.
* **Signed-out guests get nothing**, because there is no member to check a tier against. They are
  shown what they would pay as a new member instead, under the total, with a button to sign up.
* Setting a member's tier by hand (below) sets both with it.
* **Remove tier**, and the × beside a benefit, delete them. Delete every tier to switch RoovaVIP off
  entirely — the tab disappears from My account and the tier stops showing in the account header. Add
  one back and it returns.

**Bronze is where everyone starts.** The lowest tier is the floor, so a member who has never stayed
is Bronze rather than nothing at all — and if you raise your first tier above zero bookings, a new
member still lands on it.

### Setting a member's status by hand

**Users → All Users →** open a member. Under **RoovaVIP** there is a **Member status** dropdown:

* **Automatic** — the default. The status follows their completed bookings, and the option says
  which tier that currently is, so you can see what you would be overriding.
* **Any tier** — pins the member there. It stops moving with their bookings until you set it back
  to Automatic. Use it for a comped VIP, your own staff, or a guest whose stays predate the site.

The **VIP status** column on the Users list shows where every member stands, and marks the ones set
by hand. A pinned member keeps their real booking count on their VIP tab — the tier is yours to
give, the bookings are what actually happened.

Renaming a tier drops any pin that pointed at it and those members go back to Automatic, so rename
with that in mind.

The theme ships five tiers — Bronze, VIP Silver, VIP Gold, VIP Platinum and VIP Diamond — with
benefits written for Gold only. The other four are deliberately empty: their benefits are yours to
decide, and a tier with none simply leaves that section off the page rather than showing an empty
list.

## 19. Cashback rewards

Members earn cashback by **completing stays**. A stay counts once the guest has checked out and the
order is paid — the same rule RoovaVIP uses.

Set the offers up under **WooCommerce → Settings → Cashback rewards**. A site with no rewards runs no
cashback, and every member's balance reads zero; the tab is still there, so a member can always find
what they earned from an offer that has since ended.

**Add reward** gives you one row with five things to fill in:

* **Hotel** — one of your hotels, or **All Hotels** at the top of the list, which also covers hotels
  you add later.
* **Duration (nights)** — the shortest stay that qualifies. It is a **minimum**: a reward set to 7
  nights also pays out on a 9-night stay, so a longer stay never earns less than a shorter one.
* **Reward amount** — a flat amount in your store's currency, not a percentage.
* **Expiry date** — the last day a stay can *check out* and still qualify. Leave it blank and the
  reward runs until you delete it; the member's card reads "Always on".
* **Clears after (days)** — how long after checkout the money moves from **Pending** to
  **Available**. Set it to 0 and it lands immediately.

There are three optional extras: an **icon** for the card, a **card title** (the hotel's name is used
when you leave it blank) and a **card description** (the rule is described automatically when you
leave it blank).

Four things are worth knowing before you start adding rewards:

* **Rewards do not stack.** A stay that qualifies for more than one reward earns the most valuable
  of them, once.
* **A new reward never pays out for stays that are already over.** It applies to stays that check out
  between the day you add it and the day it expires, so adding one today cannot suddenly credit last
  year's guests. Each row shows the date it started running.
* **Editing or deleting a reward never changes what a member has already earned.** The amount and the
  clearing date are fixed at the moment the stay completes. Cutting an offer in half only affects
  stays from then on; deleting it does not claw anything back.
* **A refunded or cancelled stay gives its cashback back.** If an order is cancelled or refunded
  after the guest has checked out, the entry drops off the member's ledger and their balance falls.

What the member sees on the tab: three balances — **Available**, **Pending** and **Earned all
time** — the offers you are currently running, and an **Activity** list of everything they have
earned, each row marked *Pending* or *Cleared*. Their available balance also appears beside "Stays
booked" at the top of the account page.

**Cashback is a promise, not a discount.** Nothing here changes what a guest is charged at checkout —
the theme keeps the figure and shows it, and your front desk honours it, exactly as a RoovaVIP tier's
written benefits work. (A RoovaVIP tier's **checkout discount** and **free nights** are the exception
to that rule — those really do come off the total.) So only offer what you will actually pay out.

**Adding or deducting cashback by hand.** Open **Users → (the member) → Edit** and scroll to
**Cashback rewards**. It shows the member's balances and full history. To change it:

* **Add credit** — enter an amount and a note the member will see (for example "Goodwill credit").
  **Available from** is today by default. Pick a later date and the amount shows as *Pending* until
  then.
* **Deduct (redeemed)** — use this when the front desk has honoured some of the balance. A deduction
  can't be more than the available balance.
* Click **Update User** to save.
* An entry added by hand can be taken off again with its **Remove** box. Cashback from a stay can't
  be removed here, because it follows the booking.

The **Users** list also has a **Cashback** column showing each member's available balance.

## 20. The contact page

Activating the theme creates a **Contact** page (`/contact/`) and gives it the "Contact us" page
template. Everything on it is filled in from **Appearance → Customize**, in two panels.

**Contact page** holds:

| Field | What it does |
| --- | --- |
| Page title | The big heading. |
| Intro paragraph | The sentence under it. |
| Phone number | The **Call us** card, and the gold Call button in the heading. Also used in the footer. (With no phone number, whichever card comes first takes that button.) |
| WhatsApp number | The **WhatsApp** card. Include the country code; the link is built from the digits. Also the footer's "WhatsApp us" link. |
| Email address | The **Email us** card. Also used in the footer. |
| Note under each number | Optional small print — "Daily, 9am–9pm", "Replies within a day". |
| Office address | One line per line of the address. Shown on the page, and used to place the map. |
| Opening hours | One row per line, written `Days \| Time` — e.g. `Monday – Friday \| 9:00am – 6:00pm`. A line with no `\|` prints as a heading row on its own. |
| Photograph | The picture beside the heading. Leave it empty and the heading simply runs full width. |
| Find your office | A map with a search box. Type your company name or street, press **Search**, then drag the pin to the door. It fills in the address, the coordinates and the zoom below for you. Needs a Google Maps API key (**Customize → Google Maps**). |
| Map latitude / longitude | Optional. Fill in **both** to place the pin exactly; leave them empty and the map finds your address instead. Normally the search above fills these in. |
| Google Maps link | Optional. Open your office in Google Maps, press **Share** and paste the link (like `https://maps.app.goo.gl/67BUxgY2UywQvDKS9`). Tapping the map then opens exactly that place. Only Google Maps links are kept. |
| Map zoom | 1 (the whole world) to 21 (a single building). 16 is a city block. |

**Social links** holds one field per network — Instagram, Facebook, X, TikTok, YouTube, LinkedIn.
Paste the full address of your profile. The row at the foot of the page shows only the ones you fill
in, and disappears entirely if you fill in none.

Four things worth knowing:

* **Clicking the red pin opens Google Maps** in a new tab, at your office — so there is no "Get
  directions" button under the address any more. Google's own page has one, along with your photos,
  reviews and opening hours. Clicking anywhere else on the map does nothing: the map stays a map you
  can drag and zoom. With a **Google Maps link** pasted in it opens exactly that place; without one
  it searches for your company name and address.
  (The clickable pin needs a Google Maps API key and the map latitude and longitude — the **Find
  your office** search fills those in. Without them the page shows the simpler map, which carries a
  small "Open in Google Maps" button in its corner instead, because its pin cannot be clicked.)

* **An empty field removes its card rather than printing an empty one.** No WhatsApp number, no
  WhatsApp card. No address, no office panel. A page with nothing filled in shows its heading and
  nothing else — the theme never invents a number or an address for you.
* **The line beside the Call button is your first row of opening hours**, repeated — not a sentence
  of its own, so the two can never disagree about when the desk is open. If you want something else
  read there, make that the first row.
* **The middle of the page is the page's own content.** Anything you write in the WordPress editor on
  the Contact page — a paragraph, a form from a plugin, an Elementor section — is drawn between the
  office panel and the social links. The rest of the page comes from the fields above.

The phone number, WhatsApp number and email address are **shared with the footer**, so you only type
them once and the two can never disagree.

## 21. The About us page

Updating to 1.14.0 (or activating the theme) creates an **About** page (`/about/`) with the "About
us" page template. **Add it to a menu yourself** — the footer's Company column is the natural place
(**Appearance → Menus**). If you delete the page, the theme puts it back on the next release.

Every word on it is set under **Appearance → Customize → Roova theme → About page**, and it ships
filled in with the Roova Holidays / ARK DE GLORY copy, so it reads as finished before anyone edits it.

| Field | What it does |
| --- | --- |
| Headline, Introduction | The navy half of the top band. |
| Brand name, Group name, Under the group name | The lockup on the cream half: "Roova Holidays — Powered by — ARK DE GLORY — Hotels Group". |
| Logo beside the brand name | Optional. Leave empty to use the Roova mark that ships with the theme. |
| "Who we are" heading and text | The left column. A blank line in the text starts a new paragraph. |
| Group card heading and text | The cream card beside it. |
| Reasons to book direct | **One per line**, written `Title \| text`. They are numbered 01, 02… for you, so delete or reorder lines freely. |
| Our promise / Our vision / Under the vision | The navy band. The vision is the large statement. |
| Services | **One per line**, written `icon \| Title \| text` — e.g. `crown \| RoovaVIP membership \| Joining is free…`. The icon is optional; leave it off (`Title \| text`) or use a name the theme doesn't know and the card gets a plain tick. The field's description lists every icon name. |
| Closing panel heading and text | The "Ready when you are" panel at the bottom. |

Three things worth knowing:

* **Clear a field to remove it.** An empty heading or paragraph is left off the page, and an empty
  list removes its whole section.
* **The "Find a hotel" button** goes to the Find a room page; **"Contact us"** appears only while the
  Contact page is published.
* **Anything you write in the WordPress editor** on the About page is drawn above the closing panel
  — the place for a photo, a longer story or a section built in Elementor.

## 22. Search engines (SEO)

Your SEO plugin (for example Yoast) still controls the titles, descriptions and social cards of
ordinary pages. The theme adds four things it cannot work out by itself:

* **One page per town.** Each destination gets its own address, title, description, social image
  and sitemap entry. See *The destination page*.
* **Rooms are kept out of the sitemap.** A room has no page of its own (opening one takes the
  visitor to its hotel), so it is not listed. The redirect is a permanent (301) one, so Google drops
  the old room addresses and credits the hotel instead.
* **Booking steps are kept out of search.** These pages are marked "noindex, follow" and left out of
  the sitemap:
  * Cart, Checkout, My account, Sign in and Sign up;
  * the Shop page, which is the same hotel list as *Find a room*;
  * the product category, tag and brand archives;
  * MailPoet's subscription pages.

  Search engines still follow their links, so nothing behind them is lost. The theme decides this,
  so you do not need to change anything in Yoast's settings.
* **Hotel pages tell Google they are hotels.** Each hotel page carries schema.org *Hotel* data built
  from what you have already entered:
  * from Hotel Details: the address, map pin, reception phone, check-in and check-out times and the
    star rating;
  * the photos;
  * the price range of the hotel's rooms;
  * the amenities and facilities;
  * the guest score, but only when real reviews on this site stand behind it.

  A field you leave empty is left out rather than sent blank. You can check a hotel with Google's
  [Rich Results Test](https://search.google.com/test/rich-results).

After updating the theme, open the dashboard once. That clears Yoast's cached sitemap, so the towns
appear and the rooms disappear straight away.

## 23. Advertising pixels (Facebook, Instagram, TikTok)

A pixel tells the ad platform which visitors looked at a hotel and which of them booked. It lets you
show ads to people who left without booking, and it shows which ads earned their money. Google is
already covered by Site Kit. For the others, use each platform's official plugin:

1. **Facebook and Instagram:** in Plugins → Add New, install **Facebook for WooCommerce**. Open
   Marketing → Facebook and connect your Meta Business account. The plugin creates the pixel for you
   and also sends bookings straight from the server (the "Conversions API"), so a booking is still
   counted when the guest's browser blocks trackers.
2. **TikTok:** install **TikTok for WooCommerce**. Open Marketing → TikTok and connect your TikTok
   Business account.

The theme sends both plugins four events:

| Event | When it is sent |
|---|---|
| Page view | every page |
| View content | a guest opens a hotel page |
| Add to cart / start checkout | a guest presses *Book now* |
| Purchase | the confirmation page after a booking, with its total |

**Product catalogue sync is optional.** Both plugins offer to copy your products into the ad
platform's catalogue. You do not need it to run ads or to count bookings. If you turn it on, sync
hotels only: rooms have no page of their own, and an ad that points at a room opens its hotel.

If you use LiteSpeed Cache, purge the cache after connecting a plugin, so every page picks up the
pixel.

To check it works, install the **Meta Pixel Helper** or **TikTok Pixel Helper** extension in Chrome,
open a hotel page and look for the *ViewContent* event. You can also use *Test events* in the
platform's own Events Manager.

## 24. Flash sale

The homepage shows a **Flash sale** band straight under the search box. It works on its own:

- **Every hour, on the hour**, it shows four rooms from four different hotels, and the countdown
  runs to the top of the next hour. Then a new set appears. Hotels from the last hour are skipped
  while there are enough others.
- **Only double rooms are used:** any room with the word **Double** in its name ("Double Room",
  "Deluxe Double"). To put a room in the sale, make sure its name contains "Double". To keep one
  out, rename it.
- **A room is only picked if it has a free unit tonight.** If it sells out during the hour, its card
  says *Sold out*.
- **Book now** books **tonight, 1 night, 1 room, 2 adults** at **30** in your store currency, and
  goes straight to checkout. The guest cannot change any of these. The 30 is **all-in**: no tax is
  added, VIP discounts do not apply, and coupons are refused.
- **The photo and the hotel name** open the hotel page. Booking the same room there is charged at
  its normal price.
- A guest who pressed Book now has until 15 minutes after the hour ends to pay. After that the
  flash room is removed from their checkout.

Orders from the flash sale show **Rate: Flash sale** on the order line.

**Appearance → Customize → Roova hotel theme → Flash sale** switches the band on or off and edits its wording
(badge, note, headline, countdown label, button). The price is fixed at 30 and is not a setting.

## 25. Featured resort (AVANI)

The homepage has a large **AVANI Sepang Goldcoast Resort** card between "Our hotels" and "Explore our
destinations". A small card with the same photo also pops up in the **bottom-left corner** of the site
a moment after the site opens.

- The popup appears when a guest **opens the site** (typed address, bookmark, a link from Google or
  social media) or **reloads a page**. It does **not** appear when they click from one page of the
  site to another, or use the Back button.
- Closing it is not remembered, so it comes back on the next reload. Guests can close it with the ×
  or the Esc key.
- It does not appear on the resort's own page, on checkout, in My account, or on the sign-in and
  sign-up pages.
- Clicking anywhere on the popup (photo, text or "View resort") opens the resort. The section and
  the popup both open the resort's hotel page, carrying the guest's dates with them.
- The footer's **Explore** column has an **AVANI Resort** link to the same page. If you later assign
  your own menu to Footer column 1, add the link to that menu yourself.

**Appearance → Customize → Roova hotel theme → Featured resort** controls it:

- **Hotel**: which hotel is featured. Left on the default, it uses the first hotel with "AVANI" in its
  name.
- The section and the popup each have their own on/off switch.
- The photo, and every line of text. Highlights are written one per line as `icon | text`, for
  example `waves | Villas built on stilts over the sea`.

The stock description and highlights are placeholder copy written from the photo. Check them before
relying on them.

The second full-width photo band above the map has been removed from the homepage.

## 26. Filter by map (search results)

The "Find a room" page opens with a map of the destinations its hotels are in.
Each destination is a dashed circle labelled with its name. There are no price
pins and the map does not filter as it is moved: the area is the only filter.

- **Clicking a circle or its name** shows only that destination's hotels. Click
  it again, or press **Show all**, to undo it.
- **Reset map** puts the map and the list back to every hotel.

A destination's circle is drawn around the map pins on its hotels' Hotel
Details tabs, so a destination none of whose hotels has a pin gets no circle.
Its hotels are still listed, and still shown when another hotel in the same
destination puts a circle on the map. The circles are not real town boundaries.

**Map tiles.** The map uses CARTO's light grey tiles, which need a free key.
Request one at carto.com/basemaps/apikey (commercial use is free up to 1 million
tiles a month), then paste it into Appearance → Customize → Roova → Google
Maps → "CARTO basemap key". Without a key the map still works, drawn on
OpenStreetMap's own tiles in grey.

## 27. Join us (careers) page

The theme creates a **Join us** page at `/join-us/` and links it from the footer's
Company column as **Careers** (unless you assign your own menu to that column, in which case add
the page to it). Everything about it is run from the dashboard's **Careers** menu.

**Adding a job:** Careers → Add job. Give it a title, then fill in the *Job
details* box:

- **Category** — the team chip it is listed under (Front office, Housekeeping,
  Sales & marketing and Technology come ready; add more under Careers →
  Categories).
- **Description** — plain text. Leave a blank line between paragraphs. The first
  paragraph is also the short line under the job in the list and in the preview
  WhatsApp, Facebook and LinkedIn show when the job is shared.
- **Location** — one of your destinations (Products → Attributes → Destination).
- **Type** — always Full-time.
- **Time** — Day shift, Night shift or Office hours.

Publish it and it appears on the page straight away. To take a job down,
move it to Draft or the bin. Drag order is not available; the newest job is
listed first.

**Each job has its own link** (for example `/join-us/front-desk-executive/`).
Opening it shows the careers page with that job's application form open, so it
is the link to share. The share buttons on the page use it.

**Applications** arrive under Careers → Applications, newest first, with the
applicant's name, the job, email, phone and a **Download** link for the CV. Open
one to read the "Why Roova?" answer, reply by email, or delete it. Each one is
also emailed to the address set in Customize → Roova → Join us page → "Send
applications to" (the site's admin email if empty), with the CV attached, and
the applicant gets a short "we received your application" email.

- CVs must be PDF or Word, up to 5 MB, and are kept in a private folder that
  cannot be opened from the web, only downloaded by a logged-in editor.
- **Applications and their CVs are deleted automatically 12 months after they
  arrive**, which is what the consent checkbox promises. If you change that
  wording, tell your developer so the period can be changed to match.
- The same connection can send 5 applications an hour, which keeps spam out.

**The page's words** (headline, introduction, benefits, hiring steps, reply
time, consent text) and the team photo are under Appearance → Customize →
Roova → Join us page. All of the stock text is example copy from the design:
check it with HR before the page is promoted.

## 28. Developer notes

* Bookings live in `{prefix}roova_bookings`; `Roova_Availability` is the only thing that reads it for
  availability decisions.
* **Which booking statuses take a room off sale** is `roova_active_booking_statuses`, and it is
  `hold` (in a cart) and `confirmed` (paid). Adding `pending` back to it makes an unpaid order hold its
  dates again, for as long as the Customizer's "Unpaid order expiry" allows:
  `add_filter( 'roova_active_booking_statuses', fn( $s ) => array_merge( $s, array( 'pending' ) ) );`
* Useful filters: `roova_available_units`, `roova_hold_minutes`, `roova_pending_order_minutes`,
  `roova_max_nights`, `roova_hide_rooms_from_catalog`, `roova_redirect_rooms_to_hotel`,
  `roova_icon_library`, `roova_guarantees`, `roova_popular_searches`, `roova_map_places`,
  `roova_destination_gazetteer`, `roova_atlas_url`, `roova_atlas_views`.
* Search results filters: `roova_default_badges` seeds the badge list on a fresh install,
  `roova_result_badge_limit` changes how many badges a card prints (three), and
  `roova_hotel_feature_landmark` replaces the landmark chosen beside a hotel's location — it is picked
  at random but seeded from the hotel's ID, so a hotel always features the same one. Sorting is the
  `roova_sort` query argument (`recommended`, `price-low`, `price-high`, `rating`) and needs no
  JavaScript.
* Cashback offers live in the `roova_cashback_rewards` option; each member's ledger is the
  `roova_cashback_ledger` user meta, keyed by stay so earning is idempotent. Whether an amount has
  cleared is read off the calendar rather than a stored flag, so no cron has to fire for a balance to
  be right. Filters: `roova_cashback_enabled`, `roova_cashback_rewards`, `roova_cashback_sync`,
  `roova_cashback_reward_matches`, `roova_cashback_icons`. `roova_cashback_record()` writes a
  redemption into a member's ledger for a site that spends the balance itself; the action
  `roova_cashback_earned` fires when a stay earns, and `roova_cashback_manual_entry` when an admin
  adds or deducts cashback on a user's profile.
* The homepage map draws real Natural Earth geometry with d3-geo and topojson, loaded from a CDN
  (pinned versions, checked with subresource integrity) only on the page that shows it. If they do
  not load, the town list beside the map still renders and still links.
* The checkout page is the theme's own (`woocommerce/checkout/*.php` over the classic checkout,
  routed by `roova_checkout_template()`), so it does not matter whether the checkout page holds the
  block or the shortcode. Filter `roova_use_checkout_template` to false to hand the page back to
  WooCommerce.
* Checkout filters: `roova_payment_icon`, `roova_payment_note` and `roova_payment_badge` decide the
  icon, the small grey line and the gold pill on each payment card.
* My account filters: `roova_use_account_template` (false) hands the dashboard back to WooCommerce,
  `roova_account_tabs` adds or removes a tab, `roova_account_completed_count` changes what a VIP tier
  is counted from, `roova_account_email_verified` hides the Verified badge, `roova_show_like_button`
  hides the heart, `roova_reviews_open` and `roova_review_subscores` govern reviews, and
  `roova_vip_tiers` / `roova_vip_enabled` / `roova_vip_benefit_icons` govern the tiers. Actions:
  `roova_account_profile_saved`, `roova_review_submitted`, `roova_like_toggled`.
* Saved stays live in the `roova_liked_hotels` user meta; VIP tiers in the `roova_vip_tiers` option.
* **The VIP checkout discount and free nights** are negative cart fees added on
  `woocommerce_cart_calculate_fees`, taxable in the rooms' own tax class so the tax rows fall with
  them. `roova_vip_discount_percent` and `roova_vip_free_nights` filter the figures per member,
  `roova_vip_discount_label` and `roova_vip_free_nights_label` rename the lines, and
  `roova_vip_discount_enabled` (false) switches both off while leaving the tiers untouched.
  `roova_vip_signup_total` filters the member price quoted to a signed-out guest under the checkout
  total (worked out by `roova_vip_signup_total()` from the entry tier, through the same
  `roova_vip_cart_reductions()` the member discount uses).
* Confirmation filters: `roova_require_email_verification` (false) goes back to signing new members
  in immediately, `roova_verification_lifetime` changes how long a link lasts,
  `roova_verification_email` rewrites the message, and `roova_verification_url` changes where the link
  points. `roova_email_verified` fires with the user ID once an address is confirmed.
* Auth filters: `roova_registration_open` decides whether the sign-up form will create accounts, and
  `roova_redirect_account_to_signin` (false) leaves a signed-out My account showing WooCommerce's own
  login form instead. `roova_member_registered` fires with the new user ID and their details.
* The cart still uses the Blocks version: stay details are exposed through the Store API, and checkout
  is blocked when a stay is no longer available.
* Translations: `languages/roova.pot`.
