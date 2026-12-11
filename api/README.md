# Fatoora API (Laravel)

Backend for the Fatoora receipt scanner. See the [main README](../README.md) for the full picture.

Key files:

- `app/Http/Controllers/ExpenseController.php` — endpoints
- `app/Services/ClaudeReceiptReader.php` — reads receipt images (Claude vision + JSON schema)
- `app/Services/VatChecker.php` — Saudi VAT consistency checks
- `tests/Feature/ExpenseApiTest.php`, `tests/Unit/VatCheckerTest.php`

```bash
composer install
copy .env.example .env    # add ANTHROPIC_API_KEY
php artisan key:generate
php artisan migrate
php artisan serve --host=0.0.0.0
php artisan test
```
