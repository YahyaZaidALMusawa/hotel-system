# نظام إدارة الحجز والاستقبال الفندقي (Hotel Reservation & Reception System)

تطبيق متكامل مبني بـ **PHP Laravel 12** و**Tailwind CSS v4** (واجهة عربية كاملة `RTL`) وقاعدة بيانات **SQLite** (متوافق أيضاً مع MySQL)، وفق معمارية **ثلاثية الطبقات معزولة صارمة (3-Tier Architecture: DAL / BLL / Presentation)**.

---

## 1. هيكل المجلدات (Folder Tree)

```text
hotel-system/
├── app/
│   ├── DAL/                        # الطبقة 1: الوصول للبيانات (Eloquent Models, Contracts, Repositories)
│   │   ├── Contracts/
│   │   ├── Models/                 # 24 كياناً / نموذجاً تطابق مخطط ERD
│   │   ├── Repositories/
│   │   └── Support/                # DatabaseTransactionManager
│   ├── BLL/                        # الطبقة 2: منطق الأعمال (Enums, DTOs, Exceptions, Services)
│   │   ├── DTOs/
│   │   ├── Enums/
│   │   ├── Exceptions/
│   │   └── Services/               # لا تستورد أي مكتبات HTTP أو UI
│   ├── Presentation/               # الطبقة 3: العرض والـ HTTP (Controllers, Middleware)
│   │   └── Http/
│   │       ├── Controllers/        # تعتمد فقط على BLL
│   │       └── Middleware/         # EnsureAuthenticated, CheckPermission (RBAC)
│   └── Providers/AppServiceProvider.php
├── database/
│   ├── migrations/                 # ترحيلات الشرائح الست (24 جدولاً)
│   └── seeders/                    # RoleAndUserSeeder, RoomSetupSeeder, BillingAndDemoDataSeeder
├── resources/
│   ├── css/app.css                 # Tailwind CSS v4 + خط Cairo RTL
│   └── views/                      # واجهات Blade عربية كاملة
├── routes/web.php
└── tests/Feature/HotelWorkflowTest.php
```

---

## 2. الحسابات التجريبية (Seeded Demo Accounts)

| الدور الوظيفي | اسم المستخدم | كلمة المرور | الصلاحيات |
| :--- | :--- | :--- | :--- |
| مدير النظام | `admin` | `password123` | صلاحيات كاملة (`*`) |
| موظف استقبال إدخال | `reception` | `password123` | إدارة النزلاء، الحجوزات، الوصول والمغادرة، الخدمات، المدفوعات، القيود المعاكسة المعتمدة، التقارير |
| موظف عرض | `viewer` | `password123` | اطلاع فقط على مخطط الغرف والحجوزات والتقارير |

---

## 3. أوامر التجهيز والتشغيل (Setup & Run Commands)

```bash
# 1. تثبيت الاعتماديات (إذا لم تكن مثبتة)
composer install
npm install

# 2. تهيئة قاعدة البيانات وتشغيل الترحيلات والـ Seeders
php artisan migrate:fresh --seed

# 3. بناء ملفات الواجهة (Tailwind CSS + Vite)
npm run build

# 4. تشغيل الاختبارات الآلية
php artisan test

# 5. تشغيل خادم التطوير المحلي
php artisan serve
```

بعد تشغيل `php artisan serve` افتح المتصفح على: `http://127.0.0.1:8000`
