Sports Field Booking API
REST API (Laravel) for a mobile app that lets players discover and book sports fields, and lets field owners manage their fields, bookings and earnings.
Features
Players
Browse fields by area, city, name or distance (lat/lng + radius)
View field details and photos
See available time slots for a given date
Book a slot (e.g. 5:00 PM – 7:00 PM) with conflict protection
View and cancel their bookings
Field owners
Register and manage their own fields (working hours, price, slot length)
Upload, reorder and delete field photos (stored on ImageKit)
View booked time slots and earnings summary (gross / commission / net)
Online payment is not implemented yet (planned: Paymob). Bookings are created as pending and expire automatically.
Tech stack
Area
Choice
Framework
Laravel 11+ (PHP 8.3)
Auth
Laravel Sanctum (token auth)
Database
MySQL-compatible (developed against TiDB Cloud)
Image storage
ImageKit (REST API via Laravel Http client, no SDK)
API testing
Postman collection in postman/
Architecture
Request → Middleware (auth, role) → FormRequest (validation)
        → Controller (thin) → Service (business logic, transactions)
        → Model / DB → API Resource (JSON)
app/
├── Exceptions/SlotUnavailableException.php
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── Player/   (PlayerFieldController, PlayerBookingController)
│   │   └── Owner/    (OwnerFieldController, OwnerFieldPhotoController,
│   │                  OwnerBookingController, OwnerEarningController)
│   ├── Middleware/EnsureRole.php
│   ├── Requests/     (SaveFieldRequest, StoreBookingRequest, UploadFieldPhotosRequest)
│   └── Resources/    (FieldResource, BookingResource)
├── Models/           (User, City, Area, Field, FieldPhoto, FieldWorkingHour,
│                      FieldBlockedSlot, Booking, Payment, OwnerEarning)
├── Services/         (BookingService, SlotService, FieldService,
│                      ImageKitService, EarningService)
└── Traits/ApiResponse.php
config/booking.php    (pending minutes, commission %, photo limits)
routes/api.php
Preventing double bookings
Available slots are computed on request (working hours − bookings − blocked slots), never stored.
BookingService::create runs inside a DB transaction and takes a row lock on the field (SELECT ... FOR UPDATE).
Inside the lock it checks for overlap: existing.starts_at < new.end AND existing.ends_at > new.start against confirmed bookings and unexpired pending bookings.
New bookings are pending with an expires_at (default 10 minutes). A scheduled task marks overdue ones as expired.
TiDB note: row locks rely on pessimistic transactions. Verify with SELECT @@tidb_txn_mode; (should be pessimistic).
Money
All amounts are stored as integers in piasters (150 EGP = 15000). Responses also include *_egp helpers where useful.
Database
cities → areas → fields → field_photos, field_working_hours, field_blocked_slots, bookings → payments, owner_earnings; users have a role (player | owner | admin).
Soft deletes on users and fields keep historical bookings intact.
API reference
Base URL: /api/v1 · Auth: Authorization: Bearer <token> · Send Accept: application/json.
Auth
Method
Endpoint
Description
POST
/auth/register
Register as player or owner
POST
/auth/login
Login with phone + password
GET
/auth/me
Current user
POST
/auth/logout
Revoke current token
Public
Method
Endpoint
Description
GET
/fields
List fields (area_id, city_id, q, lat, lng, radius)
GET
/fields/{id}
Field details with photos and working hours
GET
/fields/{id}/slots?date=YYYY-MM-DD
Slots with availability and price
Player (role:player)
Method
Endpoint
Description
POST
/bookings
Create a booking (field_id, date, start_time, end_time)
GET
/bookings
My bookings (status filter)
GET
/bookings/{id}
Booking details
POST
/bookings/{id}/cancel
Cancel a booking
Owner (role:owner)
Method
Endpoint
Description
GET / POST
/owner/fields
List / create fields
GET / PUT / DELETE
/owner/fields/{id}
Show / update / delete a field
POST
/owner/fields/{field}/photos
Upload photos (photos[], multipart)
PATCH
/owner/fields/{field}/photos/{photo}/cover
Set cover photo
DELETE
/owner/fields/{field}/photos/{photo}
Delete a photo
GET
/owner/bookings
Booked slots (date, status filters)
GET
/owner/earnings
Earnings summary and list (from, to)
Common status codes: 201 created · 401 unauthenticated · 403 wrong role · 404 not found (also for resources you don't own) · 409 slot unavailable · 422 validation error · 429 too many unpaid bookings / rate limit.
Getting started
git clone <repo-url> && cd <repo>
composer install
cp .env.example .env
php artisan key:generate
Configure .env:
DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=4000
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
MYSQL_ATTR_SSL_CA=cacert.pem        # TiDB Cloud requires TLS; file lives in database/

IMAGEKIT_PRIVATE_KEY=...
IMAGEKIT_URL_ENDPOINT=https://ik.imagekit.io/<your_id>

BOOKING_PENDING_MINUTES=10
BOOKING_COMMISSION_PERCENT=10
Also set 'timezone' => 'Africa/Cairo' in config/app.php, then:
php artisan migrate
php artisan db:seed --class=CitiesAreasSeeder
php artisan serve
Run the scheduler so unpaid bookings expire:
php artisan schedule:work        # local
# production: * * * * * php artisan schedule:run
TiDB Cloud / TLS
Place a CA bundle at database/cacert.pem and set MYSQL_ATTR_SSL_CA=cacert.pem. In config/database.php the mysql connection resolves it with database_path(...). Use the full user name with its prefix (xxxx.root).
Testing with Postman
Import postman/field-booking.json. The collection stores tokens and ids automatically; run the folders in order (Auth → Owner → Public → Player → Negative tests). Set the base_url variable (no trailing slash), e.g.
https://mobile-app-backend-tau.vercel.app/api/v1.
Key scenario: create a booking, then repeat the same request → must return 409.
Deployment notes (Vercel, experimental)
The API can run on Vercel using the community vercel-php runtime (api/index.php + vercel.json).
Laravel must see SCRIPT_NAME as /index.php, otherwise /api is stripped from routes.
Filesystem is read-only except /tmp; set LOG_CHANNEL=stderr and cache paths to /tmp.
Scheduled tasks do not run, so expired pending bookings stay pending in the DB (they are still ignored when checking availability).
Folder names are case-sensitive on Linux (app/Services, not app/services).
Roadmap
[ ] Payments (Paymob): intention API, HMAC-verified idempotent webhook, confirm booking and create owner_earnings
[ ] Refunds on cancellation
[ ] Admin approval for new fields
[ ] Feature tests (especially booking conflicts)
[ ] Bookings that cross midnight
License
Educational / portfolio project.
