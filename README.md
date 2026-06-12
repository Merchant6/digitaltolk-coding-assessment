# Translation Management Service

This is a Laravel 12 API for managing translations across multiple locales. The goal is to keep the API small, secure, and fast enough to work with a large translation table while still being easy to review.

## Requirements

- PHP 8.2+
- Composer
- SQLite for local setup, or MySQL if you want to switch the connection
- Xdebug if you want to generate coverage locally
- Docker, optional

## Local Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

The seeded user is:

```text
email: test@example.com
password: password
```

The API runs at:

```text
http://127.0.0.1:8000/api
```

## Docker Setup

I added Docker so the project can be reviewed without depending too much on the local PHP setup.

```bash
docker compose up --build
```

The container creates its runtime `.env` from Docker-safe defaults on first boot and runs `php artisan key:generate`, so a local `.env` file is not required for the Docker path.

Run commands inside the container:

```bash
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan translations:seed 100000
docker compose exec app php artisan test
```

For a real deployment, provide a proper `APP_KEY` through the environment.

## Authentication

The API uses Laravel Sanctum token authentication. I used Sanctum because it is Laravel-native, simple for API tokens, and avoids adding a custom token system.

Issue a token:

```http
POST /api/tokens
```

Body:

```json
{
  "email": "test@example.com",
  "password": "password",
  "device_name": "local"
}
```

Use the returned token on protected endpoints:

```text
Authorization: Bearer <token>
```

## Endpoints

OpenAPI documentation is available here:

```text
docs/openapi.yaml
```

Create a translation:

```http
POST /api/translations
```

```json
{
  "locale": "en",
  "key": "home.hero.title",
  "content": "Welcome home",
  "tags": ["web", "desktop"]
}
```

View a translation:

```http
GET /api/translations/{uuid}
```

Update a translation:

```http
PATCH /api/translations/{uuid}
```

Search translations:

```http
GET /api/translations?locale=en&tag=web&key=home&q=Welcome&per_page=25
```

Export translations for frontend applications:

```http
GET /api/translations/export/en?page=1&per_page=1000
```

Export response:

```json
{
  "locale": "en",
  "page": 1,
  "per_page": 1000,
  "has_more": false,
  "data": {
    "home.hero.title": "Welcome home",
    "button.save": "Save"
  }
}
```

## Scalability Data

To test with a large dataset:

```bash
php artisan translations:seed 100000 --chunk=1000
```

The command inserts data in chunks instead of model-by-model inserts because this is much faster and closer to how I would prepare a large test dataset.

Run the benchmark command:

```bash
php artisan translations:benchmark --ensure-count=100000 --locale=en
```

The benchmark sends authenticated requests through Laravel's HTTP kernel. It measures the application path without needing `php artisan serve`.

## CDN Support

CDN support is available through Laravel's `ASSET_URL`:

```env
ASSET_URL=https://cdn.example.com
```

This keeps CDN configuration outside the codebase and lets Laravel/Vite generate asset URLs from environment config.

## Design Choices

I kept the schema normalized:

- `locales` stores language codes like `en`, `fr`, and `es`.
- `translations` stores the translation key/content and links to a locale.
- `tags` stores context labels like `mobile`, `desktop`, and `web`.
- `tag_translation` handles the many-to-many relation between translations and tags.

I used a UUID as the public translation identifier because exposing auto-increment IDs is unnecessary and leaks internal database details. API responses also hide `created_at` and `updated_at` because the frontend only needs `uuid`, `locale`, `key`, `content`, and `tags`.

Search uses pagination and constrained eager loading. I used `simplePaginate()` because exact total counts are expensive on large datasets and are not required for the assessment. The query only selects the columns returned by the API.

The export endpoint is paginated. Returning every translation for a locale in one response is not a good fit for 100k+ records, so the endpoint returns a flat key-value map per page. This keeps the response useful for frontend clients while keeping response time and memory usage under control.

Create, update, search, and export logic lives in `TranslationService`. Controllers stay thin and mostly handle HTTP input/output. This keeps the business logic easier to test and avoids spreading query behavior across controllers.

I did not use an external CRUD or translation package. The CRUD, search, tagging, and export behavior are implemented in the application code. Sanctum is only used for token authentication.

## Quality

Run tests:

```bash
composer test
```

Run coverage:

```bash
XDEBUG_MODE=coverage php artisan test --coverage
```

Current coverage is above the required 95%. The suite includes unit tests, feature tests, authentication tests, export freshness checks, seeding tests, and performance-sensitive endpoint tests.

Check PSR-12 formatting:

```bash
composer format:test
```

Apply formatting:

```bash
composer format
```
