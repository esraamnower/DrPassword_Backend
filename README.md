# 🔐 DrPasswords — Backend API

REST API for **DrPasswords**, a physical password manager that pairs a **Flutter mobile app** with an **ESP32 device** (connected to the app over Bluetooth LE). This service handles user authentication, encrypted credential storage, and cloud synchronization.

## 🧩 System Overview

```
┌──────────────┐   Bluetooth LE   ┌──────────────┐     HTTPS / REST     ┌──────────────┐
│ ESP32 Device │ ◄──────────────► │ Flutter App  │ ◄──────────────────► │ Laravel API  │
└──────────────┘                  └──────────────┘                      └──────────────┘
                                                                          (this repo)
```

| Part | Repository |
|---|---|
| Backend API | **this repo** |
| Mobile app (Flutter) | [mghannam954-lgtm/DrPasswords](https://github.com/mghannam954-lgtm/DrPasswords) |

## ✨ Features

- **Token authentication** with Laravel Sanctum
- **Encrypted credential storage** — saved passwords are encrypted with AES-256 (Laravel `encrypted` cast) and readable only by their owner
- **CRUD** for saved accounts, always scoped to the logged-in user (other users' accounts return `404`)
- **Search** by platform name or username
- **Bulk sync** endpoint (supports `id` so a renamed username updates the same record instead of duplicating it)
- **Rate-limited** login/register (5 attempts/min per email + IP) to slow brute-force attacks
- Always-JSON API errors (`401`, `404`, `422`, `429`)

## 🔒 Security Design

| Data | Method | Why |
|---|---|---|
| User login password | **Hashed** (bcrypt) | Only needs to be verified, never read back |
| Stored account passwords | **Encrypted** (AES-256) | Must be decrypted and shown to the owner |
| API access | **Bearer tokens** (Sanctum) | Stateless auth for mobile clients |

> ⚠️ Encryption depends on `APP_KEY`. **If it is lost or changed, every stored password becomes unrecoverable** — back it up somewhere safe and never commit `.env`.
> ⚠️ Passwords are returned in clear text to their owner, so deploy **only over HTTPS** (enforced automatically when `APP_ENV=production`) and set `APP_DEBUG=false`.
> The seeder's demo user (`test@test.com`) is created in the `local` environment only.

## 📡 API Endpoints

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| POST | `/api/register` | — | Create a user, returns a token |
| POST | `/api/login` | — | Log in, returns a token |
| POST | `/api/logout` | ✅ | Revoke the current token |
| GET | `/api/accounts?search=` | ✅ | List saved accounts (plain JSON array) |
| POST | `/api/accounts` | ✅ | Add an account (`201`) |
| PUT | `/api/accounts/{id}` | ✅ | Update an account |
| DELETE | `/api/accounts/{id}` | ✅ | Delete an account |
| POST | `/api/accounts/sync` | ✅ | Bulk upsert (max 500 per request) |

Authenticated requests need `Authorization: Bearer <token>`.

```http
POST /api/accounts
Authorization: Bearer 1|abc...
Content-Type: application/json

{ "platform_name": "GitHub", "username": "user@example.com", "password": "S3cure!Pass" }
```

## 🚀 Getting Started

```bash
git clone https://github.com/israamunawwar/DrPassword_Backend.git
cd DrPassword_Backend

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite   # or configure MySQL in .env
php artisan migrate
php artisan serve --host=0.0.0.0
```

Run the tests with `php artisan test`.

## 🧭 Roadmap

- [ ] Pagination for `GET /api/accounts` (needs a coordinated change in the Flutter app)
- [ ] End-to-end encryption on the client, so the server never sees plaintext passwords
- [ ] Audit log and password-strength checks

## 👥 Team

- **Israa Munawwar** — Backend API · [GitHub](https://github.com/israamunawwar)
- **mghannam954-lgtm** — Flutter app · [GitHub](https://github.com/mghannam954-lgtm)
