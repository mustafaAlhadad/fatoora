# Fatoora — Receipt scanner & expense tracker for Saudi receipts

**فاتورة** is a mobile app that turns a photo of a receipt into a categorized expense. Take a picture, and the app reads the store, date, items, VAT and total, then adds it to your monthly spending.

It's built as two parts:

| Part | Stack | Folder |
|---|---|---|
| Mobile app | Flutter (Arabic RTL, Material 3, light/dark) | [`app/`](app) |
| Backend API | Laravel 12, SQLite/MySQL, Claude or Gemini vision | [`api/`](api) |

## What it does

- 📷 **Scan** a receipt with the camera or pick one from the gallery
- 🤖 **Read it with AI**: merchant, VAT number, date (Hijri dates converted to Gregorian), subtotal, VAT, total, line items and category
- ✅ **Check the numbers** against Saudi VAT rules (15%) and flag anything that doesn't add up
- ✏️ **Review and correct** what was read before trusting it
- 📊 **Monthly summary**: total spent, VAT paid, and spending by category

## Design decisions

**The AI reads, the code checks.** A language model can misread a blurry "8" as a "3". So the model is only asked to *copy* what is printed, using a strict JSON schema (structured outputs), and the backend validates the result in [`VatChecker`](api/app/Services/VatChecker.php):

- subtotal + VAT must equal the total (with a small rounding tolerance)
- VAT must be 15% of the subtotal
- the VAT registration number must be 15 digits, starting and ending with 3

If any check fails, the expense is saved but marked **needs review**, and the app shows the user exactly what to check.

**The AI provider sits behind an interface.** The controller depends on [`ReceiptReader`](api/app/Services/ReceiptReader.php), not on Claude directly. [`ClaudeReceiptReader`](api/app/Services/ClaudeReceiptReader.php) is the production implementation, and the feature tests swap in a fake one, so the whole API is tested without network calls or API costs.

**Two AI providers, one contract.** `AI_PROVIDER=claude` or `AI_PROVIDER=gemini` in `.env` picks [`ClaudeReceiptReader`](api/app/Services/ClaudeReceiptReader.php) (official Anthropic PHP SDK) or [`GeminiReceiptReader`](api/app/Services/GeminiReceiptReader.php) (Gemini REST API through Laravel's HTTP client). Both send the same prompt and JSON schema from [`ReceiptFormat`](api/app/Services/ReceiptFormat.php), so the rest of the app doesn't know or care which one ran.

**Not a receipt? Say so.** The schema includes an `is_receipt` flag, so a random photo returns a clear 422 error instead of an invented expense.

## Architecture

```
Flutter app                         Laravel API
───────────                         ───────────
Camera / gallery ──multipart──►  POST /api/receipts
                                    ├─ validate image (type, size)
                                    ├─ ReceiptReader → Claude (vision + JSON schema)
                                    ├─ VatChecker → review notes
                                    └─ save Expense + store photo
Review screen   ◄──── JSON ─────
   │ corrections
   └──────── PATCH /api/expenses/{id}
Home screen     ◄──── GET /api/summary?month=YYYY-MM
                ◄──── GET /api/expenses?month=YYYY-MM
```

## Run it

### Backend

```bash
cd api
composer install
copy .env.example .env            # set AI_PROVIDER and its key (ANTHROPIC_API_KEY or GEMINI_API_KEY)
php artisan key:generate
php artisan migrate
php artisan serve --host=0.0.0.0
```

### App

```bash
cd app
flutter pub get
flutter run                                                     # Android emulator (uses 10.0.2.2)
flutter run --dart-define=API_URL=http://<your-pc-ip>:8000/api  # real phone on the same Wi-Fi
```

## Tests

```bash
cd api && php artisan test     # 21 tests: VAT rules, upload flow, review flagging, validation, monthly summary, Gemini reader
cd app && flutter test         # model parsing, API errors, home screen rendering
```

## API

| Method | Path | Description |
|---|---|---|
| `POST` | `/api/receipts` | Upload `receipt` image → read, check, save, return the expense |
| `GET` | `/api/expenses?month=2026-11` | Expenses for a month |
| `GET` | `/api/expenses/{id}` | One expense |
| `PATCH` | `/api/expenses/{id}` | Correct fields after review |
| `DELETE` | `/api/expenses/{id}` | Delete expense and photo |
| `GET` | `/api/expenses/{id}/receipt` | Original photo |
| `GET` | `/api/summary?month=2026-11` | Totals by category, VAT paid, items needing review |

## Next steps

- User accounts (Laravel Sanctum) — the current version is single-user
- Reading the ZATCA e-invoice QR code when present, and comparing it with the printed values
- Export a month to Excel/PDF for expense claims

---

Built by **Mustafa Al-Haddad** — Software Developer, Jeddah · [LinkedIn](https://www.linkedin.com/in/mostafa-alhaddad)
