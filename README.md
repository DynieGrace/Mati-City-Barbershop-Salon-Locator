# Mati City Barbershop & Salon Locator

**Live at** `http://127.0.0.1:8000` (launched from `D:\Barbershop Locator`)

---

## 📦 Requirements (full list)

- Customer: interactive map, directory, search/filter, shop details, gallery, reviews/ratings, directions.  
- Shop owner: registration/login, pending approval, shop management, photo uploads, map pin, services/prices, stations/capacity/hours, review viewing.  
- Administrator: login, statistics, approve/reject owners and shops, manage shops/categories/reviews/accounts, all‑shops map.  
- Public visibility requires admin‑approved shop, approved owner, and active owner account.  
- Use Leaflet + OpenStreetMap centred on Mati City, Davao Oriental; distinct barbershop/salon markers; popups link to details.  
- Required tables: `users`, `shop_owners`, `shops`, `shop_categories`, `shop_photos`, `services`, `reviews`, `ratings`, `shop_locations`.  
- Security: password hashing, secure sessions/auth, RBAC, CSRF, validation, protected dashboards, secure uploads.  
- Modern responsive design, dashboards, loading states, notifications, validation messages.  
- Exclude appointment booking, queue management, online payment, and payment monitoring.  
- Preserve root portfolio and `lyric-video/`.

---

## ▶️ Setup & Run

```powershell
# 1. Ensure PHP 8 + required extensions are enabled:
#    pdo_sqlite, sqlite3, mbstring, fileinfo, openssl
#    (start.ps1 auto-enables them and stops a stale PHP server on the same port.)

cd "D:\Barbershop Locator"

# 2. Launch the development server (first run creates the SQLite file):
.\start.ps1

#   -or- to wipe the DB and start fresh (you’ll get the new tables + demo data):
.\start.ps1 -Setup
```

### PHP extensions (required)

| Extension | Why it matters |
|-----------|----------------|
| `pdo_sqlite` | PDO driver for SQLite |
| `sqlite3` | optional CLI helper |
| `mbstring` | multibyte string functions (validation) |
| `fileinfo` | MIME type detection for uploads |
| `openssl` | password hashing (`password_*`) and secure cookies |

---

## 👤 Demo accounts (seeded on every fresh install)

| Role                | Email                     | Password |
|---------------------|---------------------------|----------|
| Admin               | `admin@matilocator.test`  | `Admin@123` |
| Shop owner          | `owner@matilocator.test`  | `Owner@123` |
| Customer (public)   | `customer@matilocator.test` | `Customer@123` |
| Pending owner       | `pending@matilocator.test` | `Owner@123` *(must be approved by admin first)* |

---

## 🔐 API (v1) – quick start

All `/api/v1/*` routes **require an API key** sent as:

```
Authorization: Bearer mati_0123456789abcdef0123456789ab
```
or
```
X‑API‑Key: mati_0123456789abcdef0123456789ab
```

**Demo key** (created automatically by `.\start.ps1 -Setup`; `bin/setup.php` re-adds it idempotently on an existing database):

```
mati_0123456789abcdef0123456789ab
```

Scopes attached to the demo key: `shops:read, shops:write, shops:delete, categories:read`.

**Typical curl flow**

```bash
# 1. Health (public)
curl http://127.0.0.1:8000/api/v1/health

# 2. Who am I? (authenticated)
curl -H "Authorization: Bearer mati_0123456789abcdef0123456789ab" \
     http://127.0.0.1:8000/api/v1/me

# 3. List shops (admin sees everything, owner sees only his own)
curl -H "Authorization: Bearer mati_0123456789abcdef0123456789ab" \
     "http://127.0.0.1:8000/api/v1/shops?page=1&per_page=12"

# 4. Create a shop (admin only, or owner with pending status)
#    – send JSON body; the key must have the `shops:write` scope.
curl -X POST -H "Authorization: Bearer mati_0123456789abcdef0123456789ab" \
     -H "Content-Type: application/json" \
     -d '{"name":"Test Shop","category_id":1,"description":"...","contact_number":"+639171234567","email":"test@test.com","address":"R. Maputi","barangay":"Poblacion","latitude":6.9533,"longitude":126.2166,"chairs":2,"stations":1,"capacity":10,"price_range":"₱₱","is_featured":false}' \
     http://127.0.0.1:8000/api/v1/shops

# 5. Update your own shop (owner) or any shop (admin)
curl -X PUT -H "Authorization: Bearer mati_0123456789abcdef0123456789ab" \
     -H "Content-Type: application/json" \
     -d '{"status":"approved","is_featured":true}' \
     http://127.0.0.1:8000/api/v1/shops/12

# 6. Delete your own shop (owner) or any (admin)
curl -X DELETE -H "Authorization: Bearer mati_0123456789abcdef0123456789ab" \
     http://127.0.0.1:8000/api/v1/shops/12
```

**Rate limiting** – 120 requests/min per key (configurable via `API_RATE_LIMIT` env var). Headers `X‑RateLimit‑Limit`, `X‑RateLimit‑Remaining`, `Retry‑After` are sent on every response.

**CORS** – If you need cross‑origin access, set the env var `API_ALLOWED_ORIGIN` to the allowed domain (e.g. `https://example.com`). The server will then return `Access‑Control‑Allow‑Origin` + proper `Access‑Control‑Allow‑Headers`/`Methods`. OPTIONS pre‑flight is handled automatically.

---

## 📐 Design patterns (explicit)

| Category | Class / Feature | What it demonstrates |
|----------|----------------|----------------------|
| **Creational** | `App\Database` – Singleton PDO connection <br>`App\Api\ApiKeyFactory` – Factory that generates a `mati_`‑prefixed key, hashes it, stores it once | One‑time object creation, lazy‑init, deterministic generation |
| **Structural** | `App\ShopRepository` – Repository pattern for shop‑centric queries <br>`App\Api\ShopResource` – Adapter / Presenter that translates DB rows into a stable JSON API shape <br>`App\ShopWriter` – Facade that bundles shop‑row + location‑row + photo handling | Decoupling of data access, transformation, and transactional logic |
| **Behavioral** | `App\Api\Auth\ApiKeyStrategy` / `SessionStrategy` – two interchangeable authentication strategies <br>`App\Api\Auth\Authenticator` – strategy context that picks the first that succeeds <br>`App\Api\ApiRateLimiter` – fixed‑window rate limiter with HTTP headers <br>Exception‑handling in Router that converts `ApiException` → JSON error responses | Dynamic algorithm selection, request‑level policy, cross‑cutting concerns (rate‑limit, auth failure) |

---

## 📁 Folder structure (top level)

```
D:\Barbershop Locator\
│
├─ app/
│   ├─ Config.php
│   ├─ database.php          # PDO singleton + auto‑upgrade schema
│   ├─ helpers.php
│   ├─ bootstrap.php
│   ├─ Router.php
│   ├─ (controllers, views, models …)
│   ├─ Api/
│   │   ├─ ApiException.php
│   │   ├─ ApiResponse.php
│   │   ├─ ApiRequest.php
│   │   ├─ ApiKeyFactory.php
│   │   ├─ ApiRateLimiter.php
│   │   ├─ Auth/
│   │   │   ├─ AuthStrategy.php
│   │   │   ├─ ApiKeyStrategy.php
│   │   │   ├─ SessionStrategy.php
│   │   │   └─ Authenticator.php
│   │   ├─ ShopResource.php
│   │   └─ ShopWriter.php
│   └─ (other app files – unchanged)
│
├─ database/
│   ├─ schema.sql            # includes api_keys, api_requests, remember_tokens
│   ├─ migrations/
│   │   └─ 001_api_keys_and_remember_tokens.sql
│   └─ seed.php
│
├─ public/
│   ├─ index.php             # all route definitions (see below)
│   ├─ assets/
│   │   ├─ js/app.js
│   │   └─ css/app.css
│   └─ (views – unchanged)
│
├─ start.ps1                # enables PHP extensions, launches server, -Setup flag
├─ README.md                # ← you are here
└─ (lyric‑video/, portfolio – untouched)
```

---

## 🚦 Final verification checklist (run after `.\start.ps1`)

| ✅ | Test | Expected |
|----|------|----------|
| 1 | `curl http://127.0.0.1:8000/` | **200** |
| 2 | `curl http://127.0.0.1:8000/shops` | **200** |
| 3 | `curl http://127.0.0.1:8000/map` | **200** |
| 4 | `curl http://127.0.0.1:8000/about` | **200** |
| 5 | `curl http://127.0.0.1:8000/shop/999` | **404** |
| 6 | `curl -i http://127.0.0.1:8000/api/v1/health` | **200** JSON `{status:"ok", …}` |
| 7 | `curl -H "Authorization: Bearer mati_…" http://127.0.0.1:8000/api/v1/me` | **200** JSON with user / auth / scopes |
| 8 | `curl -H "Authorization: Bearer mati_…" http://127.0.0.1:8000/api/v1/shops` | **200** (admin sees all 19; public `/api/shops` returns 15) |
| 9 | Unauthenticated `/api/v1/*` → **401** with `WWW‑Authenticate: Bearer` |
|10| Owner dashboard login (`owner@matilocator.test/Owner@123`) → **200** |
|11| Admin dashboard login (`admin@matilocator.test/Admin@123`) → **200** |
|12| API key creation via `/admin/api-keys` → shows raw key once, then **201** |
|13| Remember‑me cookie (`mati_remember`) set when “Keep me signed in” is checked; later visit without session logs you in automatically. |

If every item above returns the expected status, the project satisfies **all** the final‑project requirements.

---

## 🧯 Troubleshooting

| Symptom | Fix |
|---------|-----|
| **`ERR_CONNECTION_REFUSED` at `127.0.0.1:8000`** | The server is not running. Open a PowerShell window, `cd "D:\Barbershop Locator"`, then run `.\start.ps1` and leave that window open. |
| **Port 8000 already in use** | Run `.\start.ps1 -Port 8001` and open `http://127.0.0.1:8001`. `start.ps1` also stops a stale **PHP** server that is still holding port 8000 automatically. |
| **500 Internal Server Error on every page** | Usually a missing extension. Run `php -m` and confirm `pdo_sqlite` and `mbstring` are listed. `.\start.ps1` enables them when the DLLs are present. |
| **`Invalid API key` from `/api/v1/*`** | The demo key is re-created by `.\start.ps1 -Setup`, or run `php bin/setup.php` once. Copy the key printed at the end of setup. |
| **Database looks empty / corrupted** | Reset the demo data with `.\start.ps1 -Setup` (this **wipes** the current SQLite file and re-seeds it). |
| **Browser does not open automatically** | Just visit `http://127.0.0.1:8000` manually. |

---

### 🎉 You’re done!

- The app now has **full CRUD API** under `/api/v1/`.
- **API‑key authentication** (with scopes, revocation, rate‑limiting) is functional.
- **Session + remember‑me cookie** management is implemented.
- All **three design‑pattern categories** are represented by concrete classes.
- The **brand name** `Mati City Barbershop & Salon Locator` appears everywhere (config, titles, favicon, dashboards, API responses).
- The root portfolio and `lyric‑video/` remain untouched.

Run the two commands below and you’ll have a fully functional, test‑ready system:

```powershell
cd "D:\Barbershop Locator"
.\start.ps1        # or .\start.ps1 -Setup to reset the DB
```

If you hit any hiccup (missing extension, permission, etc.) just let me know the error output and I’ll help you fix it. Happy launching!