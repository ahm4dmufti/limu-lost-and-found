# LIU Lost & Found – backend

Laravel 13 + MySQL. This repository part covers accounts, reports, claims and the officer flow, exposed as a JSON API (Sanctum tokens). UI screens, search filters, notifications, matching and emails are built by teammates.

## Run it

You need PHP 8.3+, Composer, Node.js and a running MySQL (e.g. XAMPP).

| | Windows | Mac / Linux |
|---|---|---|
| Menu | `dev.bat` | `bash dev.sh` |

Menu options: **1** first-time setup (composer/npm install, `.env`, key, create DB, migrate + seed, `storage:link`, build) · **2** start the app (`composer run dev`) · **3** reset DB (`migrate:fresh --seed`, asks to confirm) · **4** clear caches · **5** list API routes.

Run option **1** once, then option **2**. The API is at `http://127.0.0.1:8000/api`.

Settings live in `.env` (`DB_*`, `LIU_EMAIL_DOMAIN`, `MAIL_MAILER=log`). Emails are written to `storage/logs/laravel.log`, so verification links can be copied from there.

## Test accounts

Created by `TestAccountsSeeder` (all verified, password `password`):

| Role | Email |
|---|---|
| Member (student) | `member1@limu.edu.ly` |
| Member (teacher) | `member2@limu.edu.ly` |
| Officer | `officer@limu.edu.ly` |

The seeder also creates the 9 categories (Wallet, Phone, Keys, ID / Cards, Bag, Electronics, Books, Clothing, Other).

## Thunder Client

1. In VS Code open Thunder Client → **Collections** → ⋯ → **Import** → pick `thunder/thunder-collection_LIU Lost and Found.json`.
2. **Env** tab → ⋯ → **Import** → pick `thunder/thunder-environment_LIU Local.json`, then select **LIU Local** as the active environment.
3. Start the app (menu option 2).
4. Run the three **Login** requests first. They store `memberToken`, `member2Token` and `officerToken` automatically.
5. Run the scenario in numbered order (requests are named `S1` … `S7`; they live in different folders, so click them one by one rather than running a whole folder):

| Step | Request | Folder |
|---|---|---|
| S1 | Member reports a lost item (saves `reportId`) | Reports |
| S2 | Member 2 reports a found item (saves `foundReportId`) | Reports |
| S3 | Officer marks it in custody | Officer |
| S4 | Member claims it (saves `claimId`) | Claims |
| S5 | Member 2 claims their own item → **403** | Claims |
| S6 | Officer approves (other pending claims are auto-rejected) | Officer |
| S7 | Officer returns the item (`id_checked: true`) | Officer |

Requests starting with **X** are "should fail" checks: non-LIU email (422), duplicate claim (409), member on an officer route (403), editing a report already in custody (409, run after S3), found report without `hidden_details` (422).

The **X Login - unverified** request must run right after **Register** and before **Verify email** (afterwards the account is verified and the login succeeds).

Email verification: after the valid **Register** request, open `storage/logs/laravel.log`, copy the link that starts with `http://…/api/email/verify/` from the email, and paste it into the `verifyUrl` environment variable. Then send **Verify email** (no token needed) and the new account can log in. The link is signed and expires after 60 minutes.

Notes: the photo is optional – to test an upload, open S1 → Body → Form and add a `photo` file field. To re-run the scenario from the start use menu option 3. **Logout** revokes `memberToken`; log in again afterwards. The valid **Register** request only works once (the email stays taken), and the new account cannot log in until it is verified.

## API

All routes are under `/api`. Protected routes need `Authorization: Bearer <token>` and a verified email. Errors are always JSON with a `message`.

| Method | URL | Who |
|---|---|---|
| POST | `/api/register` | guest |
| POST | `/api/login` (token; 403 if unverified) | guest |
| GET | `/api/email/verify/{id}/{hash}` (signed link from the registration email, no login) | guest |
| POST | `/api/logout` | auth |
| GET | `/api/me` | auth |
| GET | `/api/categories` | auth |
| GET | `/api/reports` | member |
| POST | `/api/reports` (multipart) | member |
| GET | `/api/reports/{report}` | auth |
| PUT | `/api/reports/{report}` | owner |
| PATCH | `/api/reports/{report}/close` | owner |
| GET | `/api/my-reports` | member |
| POST | `/api/reports/{report}/claims` | member |
| GET | `/api/my-claims` | member |
| GET | `/api/officer/dashboard` | officer |
| PATCH | `/api/officer/reports/{report}/custody` | officer |
| PATCH | `/api/officer/reports/{report}/cancel` | officer |
| GET | `/api/officer/claims?status=pending` | officer |
| GET | `/api/officer/claims/{claim}` | officer |
| PATCH | `/api/officer/claims/{claim}/approve` | officer |
| PATCH | `/api/officer/claims/{claim}/reject` | officer |
| PATCH | `/api/officer/claims/{claim}/return` | officer |

Status codes: `401` not logged in · `403` wrong role / not the owner / own report · `404` not found · `409` action not allowed in the current state (already in custody, duplicate claim, …) · `422` validation.

Hidden details: `hidden_details` of a report is only returned to officers and to the report's owner (the finder). Every other member never sees it, in any endpoint.

Editing with a photo: PHP does not read multipart bodies on `PUT`, so send `POST` with a `_method=PUT` form field.

## For teammates

- Hooks you fill in: `app/Services/NotifyService.php` (`reportSubmitted`, `claimSubmitted`, `claimApproved`, `claimRejected`) and `app/Services/MatchService.php` (`notifyOwnersOfPossibleMatches`). They are empty stubs; the backend already calls them at the right moments.
- Browse filters go into `ReportService::browse()`.
- Web auth is Fortify (registration, login, email verification, password reset). The screens are placeholders marked `TODO (Aya)`: `resources/views/auth/login.blade.php`, `register.blade.php`, `verify-email.blade.php` and `resources/views/officer/dashboard.blade.php` (served at `/officer`, officers only). After login members go to `/`, officers to `/officer` (`App\Http\Responses\LoginResponse`).
- Email verification: web registration sends Laravel's normal link (needs a web session); API registration sends the signed `/api/email/verify/{id}/{hash}` link (`App\Notifications\ApiVerifyEmail`).
- Business logic is in `app/Services`, rules in `app/Http/Requests`, access rules in `app/Policies`, enums in `app/Enums`.

## Tests

```
php artisan test --compact
```
