# HomeCare — Home Maintenance Management Platform

## 1. Project Purpose & Target Users (5 Lines)
**HomeCare** connects homeowners, tenants, and multi-property managers with qualified maintenance technicians through an operations coordinator.
It solves fragmented technician sourcing, opaque pricing, scheduling overlaps, and lost repair histories across residential and office properties.
Existing tools fall short: **WhatsApp** loses requests and photos in noisy threads, **Excel** lacks real-time slot conflict checks or multi-role access, and **Google Forms** cannot match technicians or track live intervention status.
HomeCare centralizes property portfolios, service catalogs, weighted technician matching, conflict-free appointments, and verified maintenance histories in one platform.

---

## 2. Demonstration Accounts
All demonstration accounts in `database/seed.sql` share the password: **`HomeCare2026!`**

| Role | Name | Email | Password |
|---|---|---|---|
| **Administrator** | Amira Ben Salem | `admin@homecare.tn` | `HomeCare2026!` |
| **Customer** | Nadia Mansour | `nadia@homecare.tn` | `HomeCare2026!` |
| **Customer** | Mehdi Trabelsi | `mehdi@homecare.tn` | `HomeCare2026!` |
| **Technician (Plumbing)** | Ahmed Ben Ali | `ahmed.tech@homecare.tn` | `HomeCare2026!` |
| **Technician (Electrical)** | Sami Haddad | `sami.tech@homecare.tn` | `HomeCare2026!` |
| **Technician (HVAC / AC)** | Bilel Ferchichi | `bilel.tech@homecare.tn` | `HomeCare2026!` |

---

## 3. Installation & Launch Instructions (Laragon / XAMPP)
1. **Clone or copy** the project folder into your web root (e.g., `C:\laragon\www\homecare` or `C:\xampp\htdocs\homecare`).
2. **Start Apache & MySQL** (PHP 8.1+ and MySQL 8 / MariaDB).
3. **Create and seed the database:**
   - Open phpMyAdmin or run via MySQL CLI:
     ```bash
     mysql -u root < database/schema.sql
     mysql -u root < database/seed.sql
     ```
4. **Configure local credentials:**
   - Copy `config/config.example.php` to `config/config.php` (already ignored by `.gitignore`).
   - Update `db.host`, `db.name`, `db.user`, `db.pass`, and set `app.base_url` (e.g., `''` for virtual host or `'/homecare'` if served inside a subfolder).
5. **Open in browser:**
   - Visit `http://localhost/homecare/index.php` (or run PHP built-in server from project root: `php -S localhost:8000`).

---

## 4. Database Schema & Relationships (11 Tables)
```text
users (id, full_name, email, password_hash, phone, role, is_active)
  ├──< properties (id, user_id -> users.id, label, property_type, address, city)
  ├─── technicians (id, user_id -> users.id, specialty, primary_city, service_cities, availability_status, available_days, available_periods, max_daily_jobs)
  │      └──< technician_services (technician_id, service_id, skill_level) >── services (id, category_id -> service_categories.id, name, base_price, estimated_duration_min, is_available)
  └──< requests (id, reference_code, customer_id, property_id, service_id, assigned_technician_id, priority, preferred_date, preferred_period, status, estimated_cost, final_cost)
         ├──< appointments (id, request_id, technician_id, scheduled_date, time_period, start_time, end_time, status, customer_confirmed)
         ├─── intervention_reports (id, request_id, technician_id, work_performed, materials_used, final_cost, completion_date, observations)
         └─── reviews (id, request_id, customer_id, technician_id, rating, comment)

maintenance_plans (id, customer_id, property_id, service_id, title, interval_months, last_done_date, next_due_date, status)
```

---

## 5. Central Mechanisms

### A. Intelligent Technician Matching (`app/services/MatchingService.php`)
1. **Eligibility Exclusions** (before scoring):
   - Inactive user (`users.is_active = 0`)
   - Marked `unavailable`
   - Does not cover the requested `service_id` in `technician_services`
   - Existing scheduling conflict or daily job limit (`max_daily_jobs`) reached on the target date
2. **Weighted Suitability Score** (`Score` in `[0, 1]`, displayed as `Match %`):
   $$\text{Score} = (0.40 \times S) + (0.30 \times A) + (0.20 \times L) + (0.10 \times W)$$
   - **S (Specialty):** `1.0` if `primary` skill, `0.7` if `secondary`.
   - **A (Availability):** `1.0` for `available` (`0.5` for `busy`), adjusted if target weekday or period (`morning`/`afternoon`) differs from technician preferences.
   - **L (Location):** `1.0` for exact `primary_city` match, `0.65` if city is in `service_cities`, `0.25` otherwise.
   - **W (Workload):** $1 - (\text{jobs\_on\_date} / \text{max\_daily\_jobs})$.
3. **Human-in-the-loop:** Displays ranked scores, per-criterion bars, and exclusion reasons to the Administrator, who confirms or manually overrides the assignment.

### B. Smart Appointment Scheduling & Conflict Detection (`app/services/SchedulingService.php`)
- Maps periods to concrete windows (`morning`: `08:30–12:30`, `afternoon`: `13:30–17:30`) using service duration.
- Checks overlap inside a PDO transaction using:
  `existing.start_time < new_end_time AND existing.end_time > new_start_time`
  for active appointments (`proposed`, `confirmed`, `reschedule_requested`).
- Rejects conflicting bookings server-side (HTTP `409` or error message) and exposes live slot checks via `api/available-slots`.

---

## 6. Complete Request Lifecycle ("Customer Clicks Submit Request")
1. **Browser Validation (`public/assets/js/main.js` & `customer.js`):** On `app/views/customer/create-request.php`, `customer.js` filters services by selected category, and `main.js` checks required fields, lengths, and date constraints before submission.
2. **Front Controller & Security (`index.php`, `app/core/Router.php`, `app/middleware/AuthMiddleware.php`):** The POST request hits `index.php?route=customer/requests/store`. `Router::dispatch()` runs `verify_csrf()` and `AuthMiddleware::requireRole(['customer'])`.
3. **Server Validation & Ownership (`app/controllers/CustomerController.php` -> `storeRequest()`):** `Validator` validates every input field server-side; `Property::findByIdAndUser()` confirms the selected property belongs to `$_SESSION['user']['id']`, and `Service::findById()` verifies service availability.
4. **Database Persistence (`app/models/RequestModel.php` -> `create()`):** Generates a unique `HC-YYYY-XXXX` reference via `generateReferenceCode()` and inserts the row with `status = 'pending'` using `Database::execute()` (`PDO::prepare()` + `execute()`).
5. **Response & Screen Update:** Redirects via `redirect('customer/request-detail', ['id' => ...])` with a flash confirmation, displaying the new request in the customer's dashboard and admin triage queue.

---

## 7. Advanced Features Implemented
- **Custom Reusable Mini-Framework (`app/core/`):** `Database` (PDO singleton), `Router` (route dispatch + middleware + CSRF), `View` (layout/partial template renderer), and `Validator` (server-side validation).
- **Role-Based Access Control:** Separate server-protected interfaces and ownership checks for `customer`, `technician`, and `admin`.
- **Fetch + JSON Endpoints (`app/controllers/ApiController.php`):**
  - `api/available-slots`: Live technician slot availability check.
  - `api/technician-matching`: Dynamic matching recalculation without page reload.
  - `api/update-request-status`: Async technician/admin status transitions with CSRF header.
  - `api/dashboard-stats`: Role-scoped JSON metrics.
- **Hand-Written SVG Data Visualizations (`public/assets/js/admin.js`):** Monthly Total vs. Completed grouped bar chart and Most Requested Services horizontal bar chart.
- **Accessibility Audit & Fixes:** Skip-to-content link, semantic landmarks (`header`, `nav`, `main`, `aside`, `footer`), explicit `<label for>` bindings, high-contrast navy/off-white palette, visible `:focus-visible` outlines, `aria-expanded` mobile toggles, and `aria-live="polite"` flash messages.
- **Optional Preventive Maintenance:** Recurring maintenance plans (`maintenance_plans`) calculating `next_due_date` and surfacing overdue/upcoming alerts on the customer dashboard.

---

## 8. Security Enforcement
1. **Output Escaping:** Every rendered dynamic string passes through `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) in PHP and `HomeCare.escapeHtml()` in JS.
2. **Password Security:** `password_hash(..., PASSWORD_DEFAULT)` and `password_verify()` everywhere; `session_regenerate_id(true)` on login/password change.
3. **Server-Side Auth & Ownership:** `AuthMiddleware` checks active DB status and role on every protected route; Models enforce `user_id` / `technician_id` ownership.
4. **Prepared SQL Everywhere:** 100% of queries use `PDO::prepare()` + `execute()` (`PDO::ATTR_EMULATE_PREPARES => false`).

---

## 9. Binôme Contributions
- **Member 1:** Core mini-framework (`Router`, `View`, `Database`, `Validator`), Authentication & Security, Public pages, Customer Dashboard, Preventive Maintenance, Scheduling Engine (`SchedulingService`).
- **Member 2:** Relational MySQL Schema & Seed Data, Technician Dashboard & Intervention Reports, Admin Dashboard, Intelligent Matching Engine (`MatchingService`), `fetch()` JSON APIs & Hand-written SVG Charts.
