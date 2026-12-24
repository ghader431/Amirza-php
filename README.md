<div align="center" dir="rtl">

<img src="amirza.jpg" alt="کلمه‌سازی آمیرزا" width="140" />

# کلمه‌سازی آمیرزا (Amirza-php)

**وب‌اپلیکیشن سبک، سریع و قطعی با PHP و MySQL برای پیدا کردن کامل کلمات بازی آمیرزا**

![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6+-F7DF1E?style=flat-square&logo=javascript&logoColor=black)
![APCu](https://img.shields.io/badge/Cache-APCu_(Optional)-22c55e?style=flat-square)
![License](https://img.shields.io/badge/License-MIT-7c5cff?style=flat-square)

</div>

---

## معرفی

پروژه **Amirza-php** یک وب‌اپلیکیشن سبک و سریع با رابط کاربری مدرن و راست‌به‌چپ (RTL) برای یافتن دقیق و کامل کلمات فارسی مناسب بازی **آمیرزا** و مدیریت کلمات صحیح در **MySQL** است. این ابزار حروف ورودی را با یک موتور جستجوی **قطعی (Deterministic)** بر پایه دسته‌بندی طولی و پیش‌فیلتر بیتی (Bitmask) روی دیکشنری فارسی بررسی می‌کند، از یکسان‌سازی نویسه‌های عربی/فارسی و همسان‌سازی اختیاری «ا» و «آ» پشتیبانی می‌کند و خروجی ساخت‌یافته **JSON** برمی‌گرداند.

---

## ویژگی‌ها

- **موتور جستجوی قطعی و کامل (بدون جا انداختن کلمه):**
  - در حالت **فقط کلمات بامعنی**، دیکشنری فارسی [`data/words.txt`](data/words.txt) (**۱۰۰٬۰۸۶** کلمه) بر اساس طول کلمه دسته‌بندی و با پیش‌فیلتر بیتی (۳۲ بیت) و شمارش دقیق تکرار هر حرف بررسی می‌شود؛ نتیجه **۱۰۰٪ قطعی** است و هیچ کلمه‌ای به دلیل تصادفی بودن از دست نمی‌رود.
  - در حالت **عادی (آزاد)**، تولید تصادفی بدون سوگیری (Pool Removal) با رعایت دقیق تعداد تکرار هر حرف انجام می‌شود.
- **پشتیبانی از «همه طول‌ها» (`0`):** با وارد کردن `0` در فیلد طول کلمه، تمام کلمات معتبر از طول `2` تا طول حروف ورودی (حداکثر `12`) به‌صورت یکجا پیدا می‌شوند.
- **یکسان‌سازی نویسه‌های فارسی/عربی:** تبدیل خودکار `ي`/`ى` به `ی`، `ك` به `ک`، `ة` به `ه`، `أ`/`إ`/`ٱ` به `ا` و حذف فاصله و نیم‌فاصله در ورودی، جستجو و ذخیره.
- **همسان‌سازی اختیاری «ا» و «آ»:** کلید جداگانه برای یکسان در نظر گرفتن `ا` و `آ` در جستجو و فیلتر نتایج (مثلاً یافتن `آب` و `آباد` با ورودی `اباد`).
- **جستجوی زنده و الگو محور (Wildcard):**
  - بدون کاراکتر خاص: جستجوی پیشوندی (شروع کلمه).
  - با کاراکترهای `#`، `_` یا `?`: تطبیق دقیق طول و جایگاه حروف (مثلاً `م##ا`).
- **مدیریت کلمات صحیح در MySQL:** ذخیره/حذف کلمات با محاسبه صحیح طول یونیکد (`mb_strlen`)، نمایش کلمات ذخیره‌شده در ابتدای لیست با رنگ سبز، تأییدیه حذف با SweetAlert2 و ابطال فوری کش APCu.
- **کش هوشمند APCu (اختیاری):** دیکشنری دسته‌بندی‌شده (`TTL = 3600s`) و نگاشت واحد کلمات ذخیره‌شده (`TTL = 600s`) در یک کلید مشترک کش می‌شوند تا هم مصرف رم حداقل بماند و هم پس از ذخیره/حذف بلافاصله به‌روز شوند.
- **خروجی JSON و امنیت پایه:** تمام اکشن‌های `create_string.php` به‌صورت JSON استاندارد برگردانده می‌شوند، `display_errors` خاموش است، ورودی‌ها اعتبارسنجی و escape می‌شوند و اکشن‌های قدیمی ناامن حذف شده‌اند.
- **رابط کاربری مدرن و واکنش‌گرا (RTL):** فونت `Vazirmatn`، تم تیره و روشن (هماهنگ با سیستم و `localStorage`)، اعلان‌های `SweetAlert2` هماهنگ با تم و دکمه‌های شناور ناوبری.

---

## پیش‌نیازها

- مفسر **PHP 7.4 یا بالاتر** (تست‌شده روی PHP 8.4)
- اکستنشن **`pdo_mysql`** برای اتصال به MySQL/MariaDB
- اکستنشن **`mbstring`** برای پردازش صحیح یونیکد
- اکستنشن **`apcu`** *(اختیاری، برای کش کردن)*
- دیتابیس **MySQL** یا **MariaDB**

---

## نصب و راه‌اندازی

### ۱. دریافت پروژه

```bash
git clone https://github.com/ghader431/Amirza-php.git
cd Amirza-php
```

### ۲. ساخت دیتابیس و جدول

فایل [`database/schema.sql`](database/schema.sql) را در MySQL ایمپورت کنید:

```bash
mysql -u root -p < database/schema.sql
```

### ۳. تنظیم اتصال به دیتابیس

به‌صورت پیش‌فرض اتصال روی تنظیمات Laragon (`127.0.0.1`، دیتابیس `amirza`، کاربر `root`، پسورد خالی) و `utf8mb4` است. برای تغییر آن می‌توانید یکی از دو روش زیر را استفاده کنید:

- **متغیرهای محیطی:** `DB_HOST`، `DB_NAME`، `DB_USER`، `DB_PASS`
- **فایل محلی `config.local.php`** (در `.gitignore` قرار دارد):

```php
<?php
return [
    'server'        => '127.0.0.1',
    'database_name' => 'amirza',
    'username'      => 'root',
    'password'      => 'secret',
];
```

### ۴. اجرا

- **اجرا با Laragon:** `http://localhost/Amirza-php` یا `http://amirza-php.test`
- **اجرا با سرور داخلی PHP:**

```bash
php -S localhost:8000
```

---

## اندپوینت API

تمام درخواست‌ها به‌صورت `POST` (`application/x-www-form-urlencoded`) به [`create_string.php`](create_string.php) ارسال می‌شوند و پاسخ JSON (`application/json; charset=utf-8`) برمی‌گردانند:

| عملیات (`action`) | پارامترها | توضیح |
| :--- | :--- | :--- |
| `get-string` *(پیش‌فرض رابط کاربری)* | `string`, `length` (`0` = همه طول‌ها), `count`, `only-words` (`0`/`1`), `fold-alef` (`0`/`1`) | جستجوی قطعی دیکشنری یا تولید تصادفی بدون سوگیری؛ خروجی: `{ ok, words: [{ str, saved, id }], total, savedCount, mode, elapsedMs }`. |
| `get-string-deep` | `string`, `length` (حداکثر `10`), `count` (حداکثر `50000`) | تولید عمیق‌تر با امکان تکرار حروف (بدون کوئری N+1 و با خروجی JSON). |
| `save-string` | `str` | نرمال‌سازی، ذخیره با `mb_strlen` و ابطال کش APCu؛ خروجی: `{ ok, id, str }`. |
| `del-string` | `id` یا `str` | حذف کلمه و ابطال کش APCu؛ خروجی: `{ ok }`. |

---

## ساختار فایل‌ها

```text
Amirza-php/
├── index.php                # صفحه اصلی و رابط کاربری (RTL)
├── create_string.php        # اندپوینت API (JSON) و اتصال به MySQL (utf8mb4)
├── StringGenerator.php      # موتور قطعی کلمه‌سازی، پیش‌فیلتر بیتی و کش APCu
├── StringGeneratorDeep.php  # موتور جایگزین تولید ترکیب با تکرار حروف (بدون N+1)
├── MedooCli.php             # کلاس دیتابیس Medoo
├── database/
│   └── schema.sql           # اسکریپت ساخت دیتابیس و جدول strings
├── data/
│   └── words.txt            # دیکشنری کلمات فارسی (۱۰۰٬۰۸۶ کلمه)
├── css/
│   ├── app.css              # استایل اصلی و تم روشن/تیره
│   ├── font-awesome.css     # آیکون‌های Font Awesome
│   └── fonts/               # فونت‌های Font Awesome
├── js/
│   ├── app.js               # منطق سمت کلاینت (مصرف JSON، فیلتر الگو، تم و ناوبری)
│   ├── axios.min.js         # کتابخانه Axios
│   └── sweetalert2.all.min.js # کتابخانه SweetAlert2
├── amirza.jpg               # تصویر پنل کاربری
├── LICENSE                  # مجوز MIT
└── README.md                # مستندات پروژه
```

---

## مجوز (License)

این پروژه تحت مجوز **MIT** منتشر شده است. برای جزئیات بیشتر فایل [`LICENSE`](LICENSE) را ببینید.
