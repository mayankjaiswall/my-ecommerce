# My Ecommerce project handoff

Updated **10 December 2026**. The storefront changes described below are based on branch `main` at commit `3b82e3a` (`Add reusable admin table filters`).

The project is a Laravel application with a public fashion storefront, an admin console, and a JSON API. Customers can browse real products, filter and search the catalog, view product galleries, manage a cart, and place Cash on Delivery orders. Guest carts are stored in the browser. Signed-in customers have a database cart that receives guest items after sign-in or registration.

## Module 4 checkout update · 17 December 2026

- Customers return to `/checkout` after signing in. Checkout uses current prices and stock, supports saved shipping and billing addresses, and shows a USD order summary. Customers manage addresses under `/account/addresses`. Checkout displays legacy delivery details so customers can carry them forward into a structured address.
- Admins create, edit, and disable percentage or fixed coupons at `/admin/coupons`. Checkout validates the coupon dates, minimum subtotal, discount cap, and total and per-customer redemption limits.
- `CHECKOUT_SHIPPING_CHARGE` defaults to `5.00`. `CHECKOUT_FREE_SHIPPING_SUBTOTAL` defaults to `100.00` and qualifies orders at or above the threshold before discounts. Leave the threshold empty to charge shipping on every order.
- Order placement saves product and address snapshots, records coupon redemption, deducts stock, and clears the cart in one transaction. Each order starts with payment pending. The confirmation page is accessible to its owner.
- Run `php artisan migrate` to apply the address, coupon, and order migrations. No checkout seed data is required.

## Technology

| Area | Stack |
| --- | --- |
| Backend | Laravel 10.48.29, PHP 8.2 or later for the current Composer lockfile, Eloquent, MySQL-compatible database |
| Frontend | Blade, Bootstrap, Sass, Vite 5, and storefront theme assets with jQuery and Swiper |
| Authentication | Laravel UI for web sessions, Socialite for Google and Facebook, and Sanctum for API bearer tokens |
| Admin UI | Blade components, DataTables for list pages, and Chart.js for dashboard charts |
| Tests | PHPUnit 10 through `php artisan test` |

## Repository structure

| Path | What lives there |
| --- | --- |
| [routes/web.php](routes/web.php) and [routes/api.php](routes/api.php) | Storefront, web authentication, admin, and JSON API routes |
| [app/Http/Controllers](app/Http/Controllers) | Storefront and account actions, web auth in `Auth/`, admin in `Admin/`, and JSON endpoints in `Api/` |
| [app/Http/Middleware](app/Http/Middleware) and [app/Services/Auth](app/Services/Auth) | Admin role checks and shared social account lookup and creation |
| [app/Models](app/Models) | User, Role, SocialAccount, Category, Tag, Product, ProductImage, Cart, and CartItem |
| [CartService.php](app/Services/CartService.php) | Cart stock validation, pricing, persistence, and guest merges for the web and API |
| [database](database) | Schema migrations, category and tag seed data, a development admin seeder, and a user factory |
| [resources/views](resources/views) | Storefront pages, web auth templates, admin screens, layouts, and shared Blade components |
| [resources/js](resources/js), [resources/sass](resources/sass), and [vite.config.js](vite.config.js) | Vite entry points for JavaScript and Sass. The storefront auth layout uses the Vite JavaScript bundle. |
| [public/assets](public/assets) | CSS, JS, fonts, and images loaded directly by the storefront and admin layouts |
| [config](config) and [.env.example](.env.example) | App, database, mail, filesystem, and OAuth settings |
| [tests](tests) | PHPUnit unit and feature tests |

## Feature status

| Area | What is in place |
| --- | --- |
| Home and shop | The homepage shows database-backed arrivals and deals. `/shop` displays active products in active categories. Category, tag, search, sort, and pagination are represented in the URL and update in place when JavaScript is enabled. |
| Product details | `/product/{slug}` shows the SKU, pricing and savings, category and tag, description, stock, and images, with gallery selection and image enlargement. Inactive products and products in inactive categories return 404. |
| Customer authentication and account | Web login, registration, logout, password reset routes, and Google/Facebook sign-in. Signed-in customers can view `/account` and upload or remove their avatar. The order history section is a placeholder. |
| Wishlist and cart | Wishlist and guest cart storage use separate browser `localStorage` keys. `/cart` supports add, quantity changes, remove, clear, and server-calculated totals. Authenticated carts persist across sessions, and the header shows the total quantity. |
| Contact and information pages | About, Contact, Privacy Policy, and Terms pages are routed. Contact submissions validate the form and display a confirmation. Message delivery and persistence are pending. |
| Admin entry and profile | Sign in at `/admin`. The dashboard is at `/admin-dashboard`. Admins can update their profile, password, and avatar at `/admin/profile`. |
| Admin users | `/admin/users` supports search and filters, editing, activation and deactivation, and deletion. |
| Admin categories and tags | `/admin/categories` and `/admin/tags` support listing, creation, editing, status toggles, and deletion. Category images are stored on the public disk. A category that still has products cannot be deleted. |
| Admin products and inventory | `/admin/products` supports creation, editing, status toggles, and deletion. Products have a unique SKU and slug, price, optional compare price, quantity, low-stock threshold, main image, and gallery images. The dashboard summarizes inventory and flags low-stock or out-of-stock items. |

The latest admin changes consolidated search, filters, sorting, and pagination for the Products, Categories, Tags, and Users tables. The lists load their rows from Laravel and use DataTables in the browser. Filter values are stored in the URL, and the product tag filter depends on the selected category. The shared implementation lives in [filters.blade.php](resources/views/components/admin/filters.blade.php) and [admin-table.js](public/assets/js/admin-table.js).

## API

| Endpoint | Access and behavior |
| --- | --- |
| `POST /api/register`, `POST /api/login` | Public. Successful requests return customer details and a Sanctum bearer token. Registration also requires `name` and `password_confirmation`. |
| `POST /api/auth/social/{provider}` | Public. Accepts a Google or Facebook provider access token as JSON in `access_token` and returns a Sanctum bearer token. |
| `GET /api/user`, `POST /api/logout` | Sanctum bearer token required. Logout revokes the current token. |
| `GET /api/categories`, `GET /api/categories/{slug}` | Public. Category detail returns active tags and products with image URLs. The list currently includes inactive categories, while detail requires an active category. |
| `GET /api/tags`, `GET /api/tags/{slug}` | Public. Tags and their parent categories must be active. Tag detail includes active products with image URLs. |
| `GET /api/cart`, `POST /api/cart/items` | Sanctum bearer token required. Fetch the current cart or add a `product_id` and `quantity`. |
| `PUT /api/cart/items/{id}`, `DELETE /api/cart/items/{id}`, `DELETE /api/cart` | Sanctum bearer token required. Update a quantity, remove a line, or clear the current customer's cart. `{id}` is the cart item ID. |

API clients should send `Accept: application/json` and use `Authorization: Bearer <token>` on protected requests. Product data is available through category and tag details. Standalone product endpoints are pending.

The web cart uses `POST /cart/guest/quote` to validate and price guest items. Signed-in web routes include `GET /cart/contents`, `POST /cart/items`, `PUT /cart/items/{id}`, `DELETE /cart/items/{id}`, `DELETE /cart`, and `POST /cart/guest/merge`. Web requests use the Laravel session and CSRF protection.

## Database and uploads

- **Accounts.** Roles are `admin` (ID 1) and `app_user` (ID 2). A role has many users. A user can have multiple social account mappings, keyed by provider and provider user ID. The social sign-in flow rejects an existing email unless it can match the provider identity through an existing mapping.
- **Catalog.** A category has many tags and products. Every product belongs to a category and can reference one tag. Deleting a tag clears the reference on its products. A product can have multiple gallery images ordered by `sort_order`.
- **Inventory.** A quantity of zero is out of stock. A positive quantity at or below the product's low-stock threshold is low stock.
- **Carts.** The cart migration adds `carts`, `cart_items`, and `cart_guest_merges`. Each user has one cart and each product can appear once in that cart. Merge receipts make retries safe. The cart uses current product prices and flags stock changes. Items in the cart do not reserve inventory.
- **Files.** Category images, product images and galleries, and avatars live under `storage/app/public`. Laravel serves them under `/storage` through the `public/storage` link. When copying an existing environment, transfer the database and its uploaded files together.

## Local setup

Use PHP 8.2 or later with the MySQL PDO extension, Composer, Node.js with npm, and a running MySQL-compatible service. The test suite uses in-memory SQLite and needs the SQLite PDO extension. The commands below assume a fresh clone and a new local database. On an existing installation, apply the cart migration with `php artisan migrate`.

1. From the repository root, install the PHP dependencies and create the local environment file.

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```

   On macOS or Linux, use `cp .env.example .env` for the copy step.

2. Create an empty local database and set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`. Set `APP_URL=http://127.0.0.1:8000` for the Artisan server below.

3. Set up the database and the public storage link.

   ```powershell
   php artisan migrate --seed
   php artisan storage:link
   ```

   The seeders create roles, a development admin, sample categories, and tags. The admin login is defined in [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php). Use the default seed only with a disposable local database because reseeding resets that admin's password. Add test products through the admin console.

4. Install frontend dependencies, build the Vite assets, and start Laravel.

   ```powershell
   npm install
   npm run build
   php artisan serve --host=127.0.0.1 --port=8000
   ```

   Visit `http://127.0.0.1:8000/` for the storefront and `http://127.0.0.1:8000/admin` for admin login. For frontend hot reload, run `npm run dev` in a second terminal. With XAMPP, start MySQL and use either the Artisan server or an Apache virtual host with `public/` as its document root. Set `APP_URL` to the address you actually open.

5. For third-party flows, set the corresponding variables in `.env`.

   - For social sign-in, provide `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, `FACEBOOK_CLIENT_ID`, `FACEBOOK_CLIENT_SECRET`, and `FACEBOOK_REDIRECT_URI`. Register `{APP_URL}/auth/google/callback` and `{APP_URL}/auth/facebook/callback` with their respective providers.
   - For password reset email, configure the `MAIL_*` settings for your local mail catcher or SMTP server.

`composer.lock` is committed. The repository currently has no npm lockfile, so `npm install` resolves frontend versions from [package.json](package.json). Each developer should use their own `.env` and service credentials.

## Open work and known gaps

- Online payments, tax calculations, and customer order history are pending.
- Decide whether the public category list should use the same active-only rule as category detail. Connect the contact form to delivery or storage if it is intended to receive messages.

## Verification for this snapshot

These checks used PHP 8.2.12 and Node.js 24.19.0.

| Check | Result |
| --- | --- |
| `php artisan route:list` | Loaded 87 routes, including the storefront product route and the web and API cart routes. |
| `php artisan migrate` | Applied the cart migration to the local MySQL database. |
| `php artisan test` | 24 passed, 192 assertions, using SQLite in memory. Covers storefront visibility, filtering and pagination, product details, pricing and stock checks, merge retries, ownership, and existing auth and admin flows. |
| Chromium smoke check | Verified AJAX filters, pagination and back navigation, gallery zoom, wishlist, guest quantity changes, capped login merge, and signed-in add, remove, and clear actions at desktop and mobile viewport sizes. |
| `npm run build` | Passed. Sass reported deprecation warnings in the Sass entry point and Bootstrap imports. |

Live OAuth callbacks, mail delivery, and admin workflows in a browser were outside these checks. The repository has no checked-in CI or deployment workflow.
