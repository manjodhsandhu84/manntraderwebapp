# Mann Traders Web App

PHP + MySQL electronics store. Status: **homepage, product listing, customer login/sign-up and checkout, product details, cart, wishlist, orders and the admin panel built**; admin categories and customers are next.

## Run it (needs PHP 8.1+)
```
php -d upload_max_filesize=6M -d post_max_size=32M -S localhost:8000 -t public
```
The two `-d` settings allow a product to be saved with 8 images at once. PHP's defaults (2 MB per file, 8 MB in total) are too small.
Open http://localhost:8000. With no database configured, the site shows built-in sample products.

## Deploying (Apache / shared hosting)
- Best: point the domain's document root at `public/`.
- If the whole project has to sit in the web root, the top-level `.htaccess` sends every request into `public/` and blocks `.env`, `app/`, `database/`, `views/` and `.git`. It needs `AllowOverride All` (standard on shared hosting).
- `public/uploads/.htaccess` stops anything uploaded there from running as PHP or scripts; images still load.
- `public/.htaccess` adds basic security headers (nosniff, same-origin framing, referrer policy).

## Use MySQL (optional for the homepage)
1. Import `database/schema.sql`, then `database/seed.sql` (phpMyAdmin > Import).
2. Copy `.env.example` to `.env` and set `DB_USER` / `DB_PASS`.
   If you imported an older `schema.sql` before, drop the `manntraders` database first (the new one adds a column).
3. Run `php bin/update-db.php`. It adds the full brand list (`database/brands.sql`) and category list (`app/data/categories.php`).
4. Reload the page. It now reads products from MySQL.

Sample products, prices and reviews are placeholders. Replace them from the admin panel once it is built.

## Pages so far
- `/` homepage
- `/products.php` all products, with shortcuts to every category that has products (this is what All Categories opens). Menus also show only categories with products.
- `/products.php?category=air-conditioners` listing with brand, price, capacity/energy filters, sorting, search (`?q=`) and pagination
- `/login.php`, `/register.php`, `/logout.php` customer accounts (see below)
- `/product.php?slug=...` product details: photos, price, stock, quantity, key features, specifications, additional information, reviews and similar products
- `/account/wishlist.php` saved products (sign-in needed; the heart on any product saves or removes it)
- `/account/orders.php` the customer's own orders, and `/account/order-detail.php?number=...` with tracking steps (read from `orders.status` and `order_status_history`)
- `/checkout.php` 3-step checkout (address, delivery slot, payment) placing Cash on Delivery orders, then `/order-success.php`

## Settings
- Admin > Settings (Super Admin and Manager): tick what customers see: the top bar and its links, homepage boxes and cards, EMI prices and badges, and the AC installation note. Saved in the `settings` table; the list is in `app/core/settings.php`.

## Brands and categories
- Admin > Brands & Categories (Super Admin and Manager): tick the ones to offer in the Add Product page, and add, edit or delete custom ones. Ticks do not affect existing products or the store.
- The standard lists are `database/brands.sql` and `app/data/categories.php`; those can be unticked but not deleted.

## Orders in the admin panel
- Admin > Orders (Super Admin and Manager): accept or reject new orders, then move them to preparing, out for delivery (or ready for pickup) and delivered. Customers see each step in My Orders.
- Rejecting or cancelling needs a reason, which the customer sees, and puts the products back in stock.
- For Cash on Delivery, press Cash received once the money is collected.

## Product specifications
- Choosing a category in the product form shows ready-made specification fields for it. Main appliance types have their own set, sub-types share it, and the rest use a basic set. Edit them in `app/core/spec_templates.php`.
- After updating the code on an existing database, run `php bin/update-db.php`. It is safe to run more than once.

- Capacity, energy rating and similar buttons on the product page link to the same brand's other models. They come from the Filters ticked on each product.
- Specification rows in the group `Offers` appear under Available Offers.

## Reviews
- Only a customer whose order was delivered can review that product. Reviews appear after a Super Admin or Manager publishes them in Admin > Reviews.
- Publishing the first review replaces a product's sample rating with the real one.

## Homepage banners
- Managed in Admin > Banners (Super Admin and Manager; only a Super Admin can delete). Stored in the `banners` table, images in `public/uploads/banners/`.
- Sizes: 2000 x 586 px for desktop, 1200 x 900 px for phones (optional).
- PHP often limits uploads to 2 MB. Locally, use the start command above. On the server, `public/.user.ini` raises the limit on most shared hosting; otherwise set the same values in `php.ini`.

## Checkout notes
- Needs MySQL (it saves orders). Without it the page shows a notice and the Place Order button is disabled.
- Only Cash on Delivery is live. UPI, card, EMI and net banking are shown as "Coming soon" until Razorpay is connected.
- Delivery is free on orders of Rs 10,000 or more, otherwise Rs 499 (store pickup is always free). Change with `FREE_DELIVERY_MIN` and `DELIVERY_FEE` in `.env`.
- Prices and stock are re-checked from the database inside the order transaction.
- Checkout needs a signed-in customer. Name, email and mobile are pre-filled from the account, and the order is linked to it (`orders.user_id`).
- Home delivery can be limited to certain pincodes with `DELIVERY_PINCODES` in `.env`. The product page's delivery check and checkout both use it.

## Customer accounts
- **Login / Sign up** in the header opens `/login.php`, with a link to `/register.php` (name, email, mobile, password).
- An account is needed to add to cart and to order. A guest who clicks Add to Cart goes to the login page. After logging in or signing up, that product is added to the cart and the customer returns to the page they were on. A guest who opens checkout returns to checkout.
- Signed in, the header shows "Hi, Name" with My Orders, My Cart and Log out.
- Each customer's cart is saved to the database (`carts` / `cart_items`), so it survives logout and is there when they log in on another device.
- Security: passwords are hashed with `password_hash`, the session id changes at login, forms are CSRF-protected, logout is POST-only, redirects only go to pages on this site, and 5 wrong passwords lock login for 5 minutes in that browser session.
- **Forgot password** (`/forgot-password.php`): emails a 6-digit code that works for 10 minutes and 5 tries, only in the browser that asked for it. One code a minute and 5 an hour per email, 20 an hour per internet connection. A new password signs the customer out on other devices.
  - Set the `MAIL_` lines in `.env` (see `.env.example`) and check them with `php bin/test-mail.php your-email@example.com`. Run `php bin/update-db.php` once. Until then the page asks customers to call the store.
- Needs MySQL. Without it the login and sign-up forms show a notice and are disabled.
