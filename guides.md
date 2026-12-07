# دليل مشروع LyvoDashboard

> مرجع شامل لهيكل المشروع، التقنيات، قاعدة البيانات، المسارات، الوحدات، وطريقة التشغيل والتطوير.
>
> **آخر تحديث للفحص:** 2026-12-07

---

## 1. نظرة عامة

**LyvoDashboard** هو مشروع **Laravel 10** يمثّل لوحة تحكم (Admin Dashboard) جاهزة مع واجهة API.
يجمع بين:

- لوحة تحكم ويب بالجلسات (Session) — تدعم العربية والإنجليزية (RTL/LTR).
- واجهة API للمستخدمين عبر **JWT**.
- نظام صلاحيات وأدوار عبر **Laratrust**.
- إدارة المستخدمين، الأدوار، الأقسام (Categories هرمية ومترجمة)، الإعدادات، والبروفايل.
- سجل نشاط (Activity Log) وتسجيل كل عمليات الإنشاء/التعديل/الحذف.
- تصدير المستخدمين إلى JSON/Excel.

---

## 2. التقنيات والحزم (Tech Stack)

### Backend
| الحزمة | الإصدار | الغرض |
|---|---|---|
| `php` | `^8.1` | لغة التشغيل |
| `laravel/framework` | `^10.0` | إطار العمل |
| `laravel/sanctum` | `^3.2` | توكنات API (موجودة لكن غير مفعّلة فعليًا) |
| `tymon/jwt-auth` | `^2.1` | مصادقة API عبر JWT |
| `santigarcor/laratrust` | `^7.1` | الأدوار والصلاحيات |
| `astrotomic/laravel-translatable` | `^11.12` | ترجمة الحقول (Categories) |
| `mcamara/laravel-localization` | `^1.7` | تعدد اللغات والمسارات |
| `spatie/laravel-medialibrary` | `^10.15` | إدارة صور المستخدمين |
| `intervention/image` | `^2.7` | معالجة/تصغير الصور |
| `staudenmeir/laravel-adjacency-list` | `^1.0` | شجرة الأقسام الهرمية (Recursive) |
| `yajra/laravel-datatables-oracle` | `^10.8` | جداول DataTables |
| `yajra/laravel-datatables-buttons` | `9.0` | أزرار التصدير في الجداول |

### Dev
`barryvdh/laravel-debugbar`, `fakerphp/faker`, `laravel/sail`, `mockery/mockery`, `nunomaduro/collision`, `phpunit/phpunit ^9.5`, `spatie/laravel-ignition`.

### Frontend
- **Laravel Mix 6** (`webpack.mix.js`).
- **Blade Templates** + مكونات AdminLTE (Bootstrap 4).
- مكتبات JS: axios, lodash, jQuery, DataTables.
- الأصول العامة في `public/assets`.

---

## 3. المتطلبات والتشغيل (Setup)

### المتطلبات
- PHP >= 8.1 مع إضافات: `openssl`, `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `curl`, `gd` (لـ Intervention).
- Composer.
- Node.js + npm (لبناء الأصول).
- MySQL / MariaDB.
- (مُستحسن) Laragon / XAMPP على Windows.

### خطوات التشغيل
```bash
# 1) تثبيت حزم PHP
composer install

# 2) إنشاء ملف البيئة
copy .env.example .env      # على Windows
# cp .env.example .env      # على Linux/macOS

# 3) توليد مفتاح التطبيق
php artisan key:generate

# 4) ضبط بيانات قاعدة البيانات في .env
#    DB_DATABASE, DB_USERNAME, DB_PASSWORD ...

# 5) تشغيل المايجريشن + السيدر
php artisan migrate --seed

# 6) بناء الأصول (اختياري)
npm install
npm run dev        # أو npm run prod للإنتاج

# 7) تشغيل الـ API جاهز عبر
php artisan serve
```

> **⚠️ ملاحظة مهمة:** لا يوجد ملف `.env` داخل المشروع حاليًا. يجب نسخه من `.env.example` أولًا، وإلا لن يعمل التطبيق (لا `APP_KEY` ولا اتصال قاعدة بيانات).

### بيانات الدخول الافتراضية (من `userSeeder`)
| Username | Password | النوع |
|---|---|---|
| `super` | `super` | Super Admin (`super = 1` يتجاوز كل الصلاحيات) |

### عناوين مهمة
- لوحة التحكم: `/dashboard` (بعد تسجيل الدخول)، تسجيل الدخول: `/dashboard/login`.
- الـ API: `/api/users/...`.

---

## 4. هيكل المشروع

```
lyvoDashboard/
├── app/
│   ├── Console/Kernel.php
│   ├── Exceptions/Handler.php
│   ├── Helper.php                     # دوال عامة (getSiteName, getDateFormat, getTimeZone ...)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Controller.php          # Base Controller (Upload, response, summernote upload, popups)
│   │   │   ├── Dashboard/              # لوحة التحكم
│   │   │   │   ├── AuthenticationController.php
│   │   │   │   ├── HomeController.php
│   │   │   │   ├── UserController.php
│   │   │   │   ├── RoleController.php
│   │   │   │   ├── CategoryController.php
│   │   │   │   ├── SettingController.php
│   │   │   │   └── ProfileController.php
│   │   │   └── Api/user/authentication/  # API
│   │   │       ├── LoginController.php
│   │   │       ├── registrationController.php
│   │   │       └── profileController.php
│   │   ├── Kernel.php
│   │   ├── Middleware/
│   │   │   ├── dashboard/permissionMiddleware.php
│   │   │   ├── checkJWTTokenMiddelware.php
│   │   │   └── api/changeLangMiddleware.php
│   │   ├── Requests/                   # Form Requests للتحقق
│   │   │   ├── users/  roles/  profile/  Api/user/
│   │   └── Resources/userResource.php
│   ├── Models/
│   │   ├── User.php, Role.php, Permission.php
│   │   ├── Category.php, CategoryTranslation.php
│   │   ├── Setting.php, Image.php, Activity_log.php
│   ├── Notifications/testNotification.php
│   ├── Providers/ (App, Auth, Broadcast, Event, Route)
│   ├── Repositories/ (usersRepository.php, rolesRepository.php)
│   ├── Services/ (Users, Roles, ActivityLogs, FirebaseNotification)
│   ├── Traits/ (Upload, ExportTrait, helper, response, requestApiTrait)
│   └── View/Components/form/ (checkbox, file, input, map, multipleSelect, select, textarea)
├── bootstrap/
├── config/                            # إعدادات (auth, global, laratrust, jwt, laravellocalization ...)
├── database/
│   ├── factories/ (UserFactory, rolesFactory)
│   ├── migrations/
│   └── seeders/ (DatabaseSeeder, LaratrustSeeder, userSeeder, settingsSeeder)
├── public/                            # assets, css, vendor, uploads
├── resources/
│   ├── lang/ (ar, en)                 # ملفات الترجمة
│   ├── views/                         # Blade
│   └── css/js
├── reports/                           # ⚠️ مخرجات phpDocumentor مولّدة (HTML)
├── routes/ (web.php, admin.php, api.php, channels.php, console.php)
├── stubs/                             # قوالب artisan
├── tests/
├── vendor/
├── AI_GUIDE.md                        # دليل إنشاء CRUD (داخلي)
├── README.md                          # مختصر جدًا
├── composer.json / package.json
└── .env.example
```

---

## 5. قاعدة البيانات (Database Schema)

### الجداول الرئيسية

| الجدول | الوصف |
|---|---|
| `users` | المستخدمون (يدعم SoftDeletes) |
| `roles` | الأدوار (Laratrust) |
| `permissions` | الصلاحيات (Laratrust) |
| `role_user` | ربط المستخدم بالأدوار (Polymorphic M2M) |
| `permission_user` | ربط المستخدم بالصلاحيات مباشرة |
| `permission_role` | ربط الصلاحية بالدور |
| `categories` | الأقسام (هرمية عبر `parent_id`) |
| `categories_translations` | ترجمة أسماء الأقسام (`ar` / `en`) |
| `settings` | إعدادات الموقع (logo, site_name, date_format, time_zone) |
| `activity_log` | سجل النشاط (subject / causer polymorphic) |
| `images` | صور polymorphic (legacy) |
| `media` | Spatie Media Library (صور المستخدمين الحقيقية) |
| `notifications` | إشعارات Laravel |
| `password_resets` | إعادة تعيين كلمة المرور |
| `failed_jobs` | الوظائف الفاشلة |
| `personal_access_tokens` | توكنات Sanctum |

### تفاصيل أهم الجداول

**users**
```
id, name, username (unique), email (nullable, unique),
verified_at (timestamp), password, super (bool default 0),
remember_token, timestamps, softDeletes
```

**roles**
```
id, name (unique), display_name, description,
status (tinyint default 1), timestamps, softDeletes
```

**permissions**
```
id, name (unique), display_name, description, timestamps
```

**categories**
```
id, parent_id (nullable), status (1 active / 0 inactive),
softDeletes, timestamps
```

**categories_translations**
```
id, category_id (FK cascade), locale (index), name, timestamps
UNIQUE(category_id, locale)
```

**settings**
```
id, logo, site_name, date_format, time_zone, timestamps, softDeletes
```

**activity_log**
```
id, subject_id, subject_type, description,
causer_id, causer_type, properties (json/string),
timestamps, softDeletes
```

**media** (Spatie)
```
id, model_type, model_id, uuid, collection_name, name, file_name,
mime_type, disk, conversions_disk, size, manipulations, custom_properties,
generated_conversions, responsive_images, order_column, nullableTimestamps
```

---

## 6. المصادقة والصلاحيات (Authentication & Authorization)

### حرّاس المصادقة (`config/auth.php`)
| Guard | Driver | Provider | الاستخدام |
|---|---|---|---|
| `web` | session | users | افتراضي |
| `user` | session | users | **لوحة التحكم** |
| `user_api` | jwt | users | **الـ API** |

- نموذج المستخدم `App\Models\User` يطبّق `JWTSubject` و`HasMedia`.
- حقن `setLocale` يأتي من `mcamara/laravel-localization` في `routes/admin.php`.

### نظام الأدوار (Laratrust)
- `App\Models\Role` يرث `LaratrustRole`.
- `App\Models\Permission` يرث `LaratrustPermission`.
- `User` يستخدم `LaratrustUserTrait` فيوفّر: `roles()`, `attachPermissions()`, `syncPermissions()`, `whereRoleIs()`.

### نظام الصلاحيات المخصص
الصلاحيات تُعرّف في **`config/global.php`**:
```php
'roles' => [
    'users'      => ['read', 'create', 'update', 'delete'],
    'roles'      => ['read', 'create', 'update', 'delete'],
    'categories' => ['read', 'create', 'update', 'delete'],
],
```
- السيدر `LaratrustSeeder` ينشئ الصلاحيات بصيغة `{action}-{module}`، مثل: `read-users`, `create-roles`, `update-categories`.
- `User` يوفّر:
  - `has_permission($p)` — هل يملك الصلاحية (Super يتجاوز دائمًا).
  - `has_any_permissions([...])`
  - `has_all_permissions([...])`

### الـ Middleware
| الاسم | الملف | الوظيفة |
|---|---|---|
| `permissionMiddleware:{permission}` | `Middleware/dashboard/permissionMiddleware.php` | يمنع الوصول ويُعيد 404 إن لم يملك المستخدم الصلاحية |
| `checkJWTTokenMiddelware:user_api` | `Middleware/checkJWTTokenMiddelware.php` | يتحقق من توكن JWT ونوعه (`type` claim) |
| `api/changeLangMiddleware` | `Middleware/api/changeLangMiddleware.php` | تغيير لغة الـ API |
| `localize`, `localizationRedirect`, `localeSessionRedirect`, `localeViewPath` | Laravel Localization | إدارة اللغات |

### استخدام الصلاحيات في الكنترولر
```php
$this->middleware('permissionMiddleware:read-users')->only('index');
$this->middleware('permissionMiddleware:create-users')->only(['create','store']);
```
وفي الواجهات (aside/index) تُستخدم:
```blade
@if (auth('user')->user()->has_permission('read-users')) ... @endif
```

---

## 7. المسارات (Routes)

### `routes/web.php`
```php
Route::get('/', fn() => view('welcome'));
```

### `routes/admin.php` — لوحة التحكم
كل المسارات داخل مجموعة:
- Prefix: لغة الموقع (`LaravelLocalization::setLocale()`)
- Middleware: `localeSessionRedirect`, `localizationRedirect`, `localeViewPath`
- Prefix داخلي: `dashboard` — اسم المجموعة: `dashboard.`

| Method | URI | الاسم | Middleware / الوظيفة |
|---|---|---|---|
| GET | `/dashboard/login` | `dashboard.adminlogin` | `guest:user` |
| POST | `/dashboard/login` | — | `guest:user` |
| POST | `/dashboard/summernote_upload_image` | `dashboard.summernote_upload_image` | رفع صور المحرر |
| GET | `/dashboard/` | `dashboard.home` | `auth:user` |
| GET | `/dashboard/logout` | `dashboard.logout` | `auth:user` |
| GET | `/dashboard/users` | `dashboard.users.index` | read-users |
| GET | `/dashboard/users/create` | `dashboard.users.create` | create-users |
| POST | `/dashboard/users/create` | `dashboard.users.store` | create-users |
| GET | `/dashboard/users/{id}/edit` | `dashboard.users.edit` | update-users |
| POST | `/dashboard/users/{id}/edit` | `dashboard.users.update` | update-users |
| GET | `/dashboard/users/{id}/destroy` | `dashboard.users.destroy` | delete-users |
| GET | `/dashboard/users/{id}/activity-logs` | `dashboard.users.activityLogs` | update-users |
| GET | `/dashboard/users/export` | `dashboard.users.export` | تصدير JSON |
| GET | `/dashboard/roles` | `dashboard.roles.index` | read-roles |
| GET/POST | `/dashboard/roles/create` | `dashboard.roles.create/store` | create-roles |
| GET/POST | `/dashboard/roles/{id}/edit` | `dashboard.roles.edit/update` | update-roles |
| GET | `/dashboard/roles/{id}/destroy` | `dashboard.roles.destroy` | delete-roles |
| GET/POST | `/dashboard/categories...` | `dashboard.categories.*` | CRUD أقسام |
| GET/POST | `/dashboard/settings/edit` | `dashboard.settings.edit/update` | إعدادات |
| GET/POST | `/dashboard/profile` | `dashboard.profile.edit/update` | البروفايل |
| POST | `/dashboard/update_image` | `dashboard.upload.image` | رفع صورة البروفايل |
| GET | `/test-pop-up` | `testPopUp` | تجربة popup |
| GET | `/delete-popup` | `DeletePopup` | popup تأكيد الحذف |

> ⚠️ ملاحظة: `categories` و`settings` في الكنترولرات لا تحتوي على `permissionMiddleware` (فقط الواجهة تتحقق عبر `has_permission`). و`settings` غير موجود ضمن `config/global.php`.

### `routes/api.php` — API
| Method | URI | الكنترولر |
|---|---|---|
| POST | `/api/users/login` | `Api\user\authentication\LoginController@login` |
| POST | `/api/users/register` | `registrationController@register` |
| POST | `/api/users/logout` | `LoginController@logout` 🔒 |
| GET | `/api/users/profile` | `profileController@show` 🔒 |
| POST | `/api/users/profile/update` | `profileController@update` 🔒 |
| POST | `/api/users/profile/changePassword` | `profileController@changePassword` 🔒 |
| POST | `/api/users/profile/changeImage` | `profileController@changeImage` 🔒 |

🔒 = محمي بـ `checkJWTTokenMiddelware:user_api`.

---

## 8. الوحدات (Modules) بالتفصيل

### 8.1 المستخدمون (Users)
- **Controller:** `Dashboard\UserController`
- **Service:** `UsersService` (insert/update/update_user_image)
- **Views:** `Dashboard/users/{index, create, edit, form, filter, activity_logs}`
- **مزايا:**
  - DataTables Ajax مع فلترة بالأدوار.
  - أزرار الإجراءات تتحقق من الصلاحية (`update-users`, `delete-users`).
  - استثناء المستخدم `super` من التعديل/الحذف.
  - **Activity Log** لكل عملية.
  - **تصدير JSON** عبر `ExportTrait::exportToJSON` (يدعم chunk 1000 صف).
- **Validation:** `Requests/users/createRequest`, `editRequest`, `login`.
  - إنشاء: username (unique), name, password, role_id (exists).
  - تعديل: username (unique ما عدا نفسه), name, password (nullable).

### 8.2 الأدوار (Roles)
- **Controller:** `Dashboard\RoleController`
- **Service:** `RolesService` (insert مع `attachPermissions`, update مع `syncPermissions`)
- **Views:** `Dashboard/roles/{index, create, edit, form}`
- **Validation:** `Requests/roles/createRequest` (name unique, permissions required, description required).
- الصلاحيات تأتي من جدول `permissions` الذي يُعبّأ من `config/global.php`.

### 8.3 الأقسام (Categories)
- **Controller:** `Dashboard\CategoryController`
- **Model:** `Category` (Translatable + `HasRecursiveRelationships`)
  - حقول مترجمة: `name`
  - `getPath()` — يبني مسار القسم من الأسلاف.
  - `tree()` / `tree(0)` من حزمة adjacency-list.
- **Views:** `Dashboard/categories/{index, create, edit, form}`
- **مزايا:** هرمية الأب/الابن، ترجمة AR/EN، Soft Deletes، `status`.
- إنشاء/تعديل داخل `DB::beginTransaction` مع Rollback ضمني عبر catch.

### 8.4 الإعدادات (Settings)
- **Controller:** `Dashboard\SettingController`
- يعدّل صف `settings` الأول: `site_name`, `date_format`, `time_zone`.
- يحدّث الـ session فورًا بعد الحفظ.
- **Views:** `Dashboard/settings/edit` — قوائم `config/date_formats.blade.php` و`config/time_zones.blade.php`.

### 8.5 البروفايل (Profile)
- **Controller:** `Dashboard\ProfileController`
- تعديل بيانات المستخدم الحالي + رفع صورة عبر Spatie Media (`profile_image`).
- **Views:** `Dashboard/profile/show`.

### 8.6 API للمستخدمين
- **Login:** يحاول عبر guard `user_api`، ثم يعيد `{ user, token }`.
- **Register:** ينشئ المستخدم ويولّد توكن عبر `JWTAuth::fromUser`.
- **Profile:** show / update / changePassword (يتحقق من old_password) / changeImage.
- **Response:** `Traits\response` → `success()` / `failed()` بصيغة:
  ```json
  { "successful": true, "message": "...", "data": {...} }
  { "successful": false, "status": "E01", "message": "..." }
  ```
  أكواد الأخطاء: `E01` authentication, `E02` blocked, `E03` validation, `E04` not found, `E05` not verified, `E06` expired.
- **Resource:** `userResource` يعيد `id, username, name, image`.

---

## 9. طبقة الخدمات (Services)

| Service | الوظيفة |
|---|---|
| `UsersService` | إنشاء/تعديل المستخدم + ربط الدور + صورة البروفايل |
| `RolesService` | إنشاء/تعديل الدور + مزامنة الصلاحيات |
| `ActivityLogsService` | تسجيل حدث في `activity_log` |
| `FirebaseNotificationSerice` | إرسال إشعار FCM عبر cURL (يحتاج `FIREBASE_API_KEY`) |

> ملاحظة: يوجد `app/Repositories/{usersRepository, rolesRepository}` لكنها غير مستخدمة فعليًا في الكنترولرات الحالية (الكنترولرات تستخدم Services مباشرة).

---

## 10. الـ Traits المساعدة

| Trait | الدوال |
|---|---|
| `Upload` | `uploadImage($image,$path,$width=null)` (تصغير اختياري)، `uploadFile($file,$path)` |
| `ExportTrait` | `exportToJSON($query,$columns)` — تصدير تدريجي JSON |
| `helper` | `date_format($date)` — تحويل التاريخ حسب timezone/format بالإعدادات |
| `response` | `success()`, `failed()`, `getError()` — ردود API موحّدة |
| `requestApiTrait` | `failedValidation()` — رد 403 بصيغة API موحّدة |

### Helpers عامة (`app/Helper.php`)
`getPercentage()`, `getNumberFomPercentage()`, `getSiteName()`, `getDateFormat()`, `getTimeZone()` — الأخيرة تُخزّن القيم في الـ session لتقليل استعلامات `settings`.

---

## 11. الواجهات (Views / Blade)

### Layout
`resources/views/layouts/admin.blade.php`:
```
@yield('style') → header → navbar → aside → content-wrapper(@yield content)
→ footer → @yield('script') → includes/ajax → partials/_session → partials/popup
```

### المكوّنات (Components)
`app/View/Components/form/*` مع Blade في `resources/views/components/form/*`:
`checkbox`, `file`, `input`, `map`, `multiple-select`, `select`, `textarea`.

### الهيكل العام
`Dashboard/includes/`: `header`, `navbar`, `aside` (القائمة الجانبية + فحص الصلاحيات), `footer`, `ajax`.
`Dashboard/partials/`: `_session` (رسائل النجاح/الخطأ), `_errors`, `popup`, `delete_confirmation`.
`Dashboard/alerts/`: `success`, `error`.

### القائمة الجانبية (`aside.blade.php`)
- Dashboard
- Users Management (Users, Roles) — صلاحية `read-users`
- Categories — صلاحية `read-categories`
- Settings — صلاحية `read-settings`

---

## 12. الترجمة (Localization)

- اللغات المدعومة: **`ar`**, **`en`** (في `config/laravellocalization.php`).
- ملفات الترجمة في `resources/lang/{ar,en}/`:
  - `admin.php` — نصوص لوحة التحكم.
  - `auth.php`, `passwords.php`, `validation.php`, `pagination.php`.
- الاستخدام في Blade: `{{ trans('admin.Users') }}`.
- المسارات تُبنى تحت language prefix، والواجهة تدعم RTL للعربية.

> ملاحظة: بعض الرسائل في الكنترولرات تستخدم `trans('api....')` و`trans('auth....')` بينما لا يوجد ملف `api.php` في `resources/lang` — قد تؤدي لعرض المفتاح نفسه بدل النص.

---

## 13. دليل إضافة CRUD جديد (من `AI_GUIDE.md`)

كل وحدة CRUD يجب أن تتضمن:

1. **Migration** — في `database/migrations/`.
2. **Permission** — أضف الموديول إلى `config/global.php` (مثل `'posts' => ['read','create','update','delete']`) ثم شغّل `LaratrustSeeder`.
3. **Controller** — في `app/Http/Controllers/Dashboard/` واتبع نمط `UserController`.
4. **Views** — `create, edit, index, filter` في `resources/views/Dashboard/{module}/` على غرار `users`.
5. **Route** — أضف مسارات CRUD في `routes/admin.php`.
6. **Sidebar** — أضف عنصر القائمة في `Dashboard/includes/aside.blade.php`.
7. **Translation** — أضف النصوص في `resources/lang/{ar,en}/admin.php`.

مثال سريع:
```bash
php artisan make:migration create_posts_table
php artisan make:controller Dashboard/PostController
```

---

## 14. ملفات الإعداد المهمة

| الملف | الغرض |
|---|---|
| `config/app.php` | اسم التطبيق، timezone، providers |
| `config/auth.php` | حرّاس session/JWT |
| `config/global.php` | تعريف الصلاحيات (`roles => modules => actions`) |
| `config/laratrust.php` | إعدادات Laratrust (جداول، نماذج) |
| `config/jwt.php` | إعدادات JWT (secret, ttl) |
| `config/laravellocalization.php` | اللغات المدعومة |
| `config/translatable.php` | إعدادات الترجمة |
| `config/image.php` | Intervention Image |
| `config/datatables-buttons.php` | أزرار DataTables |
| `config/date_formats.blade.php` | خيارات صيغة التاريخ |
| `config/time_zones.blade.php` | خيارات المناطق الزمنية |

> `TIMEZONE` الافتراضي للـ helper هو `Africa/Cairo` (يمكن ضبطه في `.env`).

---

## 15. أوامر مفيدة

```bash
php artisan migrate:fresh --seed      # إعادة بناء القاعدة بالسيدر
php artisan db:seed --class=LaratrustSeeder   # تحديث الصلاحيات من global.php
php artisan route:list                # عرض كل المسارات
php artisan config:clear              # مسح كاش الإعدادات
php artisan optimize:clear            # مسح كل الكاش
php artisan storage:link              # رابط storage/public
php artisan serve                     # تشغيل محلي
```

---

## 16. ملاحظات ومشاكل معروفة (Known Issues / TODO)

1. **لا يوجد `.env`** — يجب نسخه من `.env.example` + `php artisan key:generate`.
2. **`settings` غير مضاف في `config/global.php`** رغم استخدامه في القائمة الجانبية و`has_permission('read-settings')`؛ لن يعمل فحص الصلاحية له بشكل صحيح.
3. **`reports/`** مجلد مخرجات phpDocumentor مولّد — يُفضّل عدم تتبعه في Git.
4. **`config/global.php` ينتهي بـ `?>`** (مُستحسن حذفه في ملفات PHP الحديثة).
5. **`HomeController`** يستورد `App\Helpers\Helper` و`testNotification` غير المستخدمين.
6. **ملفات ترجمة ناقصة**: لا يوجد `resources/lang/{ar,en}/api.php` رغم استخدام `trans('api....')`.
7. **الكنترولرات `Category` و`Setting`** لا تطبّق `permissionMiddleware` (الحماية فقط في الواجهة).
8. **`README.md`** فارغ تقريبًا — تم توثيق كل شيء في هذا الملف.
9. **Repositories** موجودة لكن غير مستعملة مع الكنترولرات (يُفضّل توحيد النمط).
10. **`role_user.user_type`** مطلوب في Laratrust Polymorphic — تأكد من ضبطه عند إسناد الأدوار برمجيًا.
11. **`FirebaseNotificationSerice`** إملاء خاطئ و`config('app.FIREBASE_API_KEY')` غير معرّف في `config/app.php`.
12. **`config/date_formats.blade.php` / `time_zones.blade.php`** بامتداد blade داخل مجلد config — تُقرأ عبر `config()` لذا تأكد من استخدامها كـ arrays.
13. **`User::AllPermissions()`** يفترض وجود دور واحد على الأقل (`->toArray()[0]`) وقد يرمي خطأ لمستخدم بلا دور.

---

## 17. تدفق العملية (Flow Summary)

```
طلب الويب → routes/admin.php → Middleware (locale, auth:user, permission)
        → Controller → Service → Model/DB
        → ActivityLogsService (تسجيل)
        → View (Blade + DataTables)

طلب API → routes/api.php → checkJWTTokenMiddelware:user_api
       → Controller → Models/Resources
       → Traits\response (JSON موحّد)
```
