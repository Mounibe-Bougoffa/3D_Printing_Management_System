# 3D Printing Management System — Simplified Project Plan

## Tech Stack
- **Frontend**: HTML, CSS, JavaScript
- **Backend**: PHP
- **Database**: MySQL (via XAMPP or standalone)
- **Server**: PHP built-in server or XAMPP

---

## Database Tables

**users** — id, email, password_hash, full_name, role (admin/customer), created_at
**filaments** — id, type, color, stock_kg, price_per_kg, created_at
**calculations** — id, user_id, filament_id, input_values (JSON), total_price, created_at

---

## Pages / Flow

### 1. Authentication (Login / Register / Logout)
- `login.html` — email + password → POST `/api/auth/login.php`
- `register.html` — full name + email + password → POST `/api/auth/register.php`
- Only customers can register. Admin is seeded manually in DB.
- Simple session-based auth (PHP `$_SESSION`).

### 2. Customer Dashboard — `dashboard.html`
Sidebar with 4 tabs:

| Tab | Content |
|-----|---------|
| **Calculator** | Static form fields (I'll tell you the fields next). Dropdown to pick filament. "Calculate" button shows price. "Save to favorites" saves it. |
| **History** | List of saved calculations. Each shows inputs used, filament, price. "Delete" button to remove. |
| **Filaments** | Table/cards showing available filaments: Type, Color, Stock (kg), Price/kg. |
| **Account** | Shows logged-in user's name + email. |

### 3. Admin Dashboard — `admin/dashboard.html`
Stats cards at top:
- Total users
- Total calculations
- Estimated revenue
- Most used filament
- Remaining stock (sum)

Sidebar links to manage:
- **Filaments** — simple table with Add / Edit / Delete
- **Users** — view list of registered users

---

## API Endpoints

| Method | Endpoint | Purpose |
|--------|----------|---------|
| POST | `/api/auth/login.php` | Login |
| POST | `/api/auth/register.php` | Register |
| POST | `/api/auth/logout.php` | Logout |
| GET | `/api/user/profile.php` | Get logged-in user info |
| GET | `/api/filaments/list.php` | List available filaments |
| POST | `/api/calculator/calculate.php` | Calculate cost + save |
| GET | `/api/calculator/history.php` | Get user's saved calculations |
| DELETE | `/api/calculator/delete.php?id=X` | Delete saved calculation |
| GET | `/api/admin/stats.php` | Get admin stats |
| GET/POST/PUT/DELETE | `/api/admin/filaments.php` | CRUD filaments |

---

## Folder Structure

```
project/
├── config/
│   └── database.php
├── api/
│   ├── auth/
│   │   ├── login.php
│   │   ├── register.php
│   │   └── logout.php
│   ├── user/
│   │   └── profile.php
│   ├── filaments/
│   │   └── list.php
│   ├── calculator/
│   │   ├── calculate.php
│   │   ├── history.php
│   │   └── delete.php
│   └── admin/
│       ├── stats.php
│       └── filaments.php
└── public/
    ├── login.html
    ├── register.html
    ├── dashboard.html
    ├── style.css
    └── admin/
        └── dashboard.html
```

---

## Phases to Build

### Phase 1 — Setup + DB
- Create MySQL database (via phpMyAdmin or `sql/setup.php`)
- Write `config/database.php` (PDO connection)
- Create tables (`users`, `filaments`, `calculations`)
- Seed 1 admin account + 3 sample filaments

### Phase 2 — Auth (Login / Register / Logout)
- `POST /api/auth/register.php` — customers only
- `POST /api/auth/login.php` — returns session
- `POST /api/auth/logout.php`
- Simple login + register HTML forms

### Phase 3 — Customer Dashboard Layout
- `dashboard.html` with sidebar + 4 tab sections
- Load account info via `/api/user/profile.php`

### Phase 4 — Calculator (Static Fields)
- Build the calculator form (fields you'll specify)
- Filament dropdown from `/api/filaments/list.php`
- `POST /api/calculator/calculate.php` — save to DB
- Show result + "Save to Favorites"

### Phase 5 — History
- Load saved calculations via `GET /api/calculator/history.php`
- Display list with delete button

### Phase 6 — Filaments View
- Display filaments table/cards
- Show "Out of Stock" badge when stock = 0

### Phase 7 — Admin Dashboard
- Stats cards (users, calculations, revenue, top filament, stock)
- Filament CRUD (Add / Edit / Delete)
- Users list (view only)

### Phase 8 — Polish & Run Locally
- Error/success messages
- Mobile-friendly layout
- Run with PHP built-in server or XAMPP

---

**Ready to start when you tell me the calculator fields.**
