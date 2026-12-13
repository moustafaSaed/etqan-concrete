# إزاي ترفع السيرفر المركزي وتربط المحطات

> الملف ده شرح بس. لسه مفيش سيرفر حقيقي اتعمل. اقراه كله مرة قبل ما تبدأ.

الصورة كاملة:
```
جهاز المحطة (SQLite، من غير نت)  ──لما النت يبقى موجود──►  السيرفر المركزي (MySQL، على النت)  ◄──  المالك من الموبايل
        ETQAN_MODE=plant                     HTTPS                ETQAN_MODE=central
```

---

## الجزء الأول: السيرفر المركزي (مرة واحدة)

### 1) هتحتاج إيه
- سيرفر Linux صغير (VPS)، أو استضافة بتدعم Laravel. أي حاجة فيها:
  - PHP 8.3 أو أحدث، و Composer
  - MySQL 8 (أو MariaDB)
  - Nginx أو Apache
- **دومين** (مثلًا `etqan-app.com`) وشهادة **HTTPS** (مجانية من Let's Encrypt). ⚠️ من غير HTTPS المفاتيح والبيانات بتتبعت مكشوفة.

### 2) نزّل الكود
```bash
git clone https://github.com/moustafaSaed/etqan-concrete.git
cd etqan-concrete
composer install --no-dev --optimize-autoloader
npm ci && npm run build        # أو ارفع فولدر public/build من جهازك جاهز
cp .env.example .env
php artisan key:generate
```

### 3) ملف `.env` على السيرفر
```
APP_ENV=production
APP_DEBUG=false                 # مهم جدًا: true بتكشف تفاصيل الكود لأي حد
APP_URL=https://etqan-app.com

ETQAN_MODE=central              # ده اللي بيخلّيه سيرفر مركزي

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=etqan
DB_USERNAME=etqan
DB_PASSWORD=كلمة-سر-قوية
```

### 4) قاعدة البيانات
```bash
php artisan migrate --force     # --force عشان على production بيسأل قبل ما يعدّل
php artisan config:cache        # بيسرّع البرنامج. لازم تعيده بعد أي تعديل في .env
php artisan route:cache
```
**متعملش** `db:seed` على السيرفر: ده بيعمل المستخدمين التجريبيين (entry/owner بكلمة سر password).

### 5) الـ Web server
خلّي الـ document root بتاع الدومين هو فولدر `public` بس (مش فولدر المشروع كله)، عشان `.env` ميبقاش مكشوف.
مثال Nginx: الإعداد الرسمي في توثيق Laravel (Deployment ← Nginx).

---

## الجزء التاني: إضافة محطة (لكل محطة)

### على السيرفر
```bash
php artisan etqan:plant-create "محطة القاهرة" cairo-1
```
هيطبعلك سطرين زي كده. **انسخهم دلوقتي** لأن المفتاح مش هيظهر تاني:
```
ETQAN_SYNC_URL=https://etqan-app.com
ETQAN_SYNC_TOKEN=xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```
لو المفتاح ضاع أو اتسرّب: `php artisan etqan:plant-create "محطة القاهرة" cairo-1 --rotate` بيعمل مفتاح جديد والقديم بيبطل.

### على جهاز المحطة
1. حط السطرين في ملف `.env` بتاع المحطة.
2. `php artisan config:clear` (لو كنت عامل config:cache قبل كده).
3. جرّب: `php artisan etqan:sync` ← المفروض يقول "تمت المزامنة".
   أو من البرنامج: النظام ← المزامنة ← زامن دلوقتي.
4. **عشان يزامن لوحده كل 15 دقيقة** لازم أمر الجدولة يفضل شغال:
   - للتجربة: `php artisan schedule:work` في terminal مفتوح.
   - على ويندوز بشكل دايم: **Task Scheduler** ← Create Task ← Trigger: كل دقيقة (Repeat task every 1 minute) ←
     Action: `php` وفي الـ arguments: `artisan schedule:run` وفي Start in: فولدر المشروع.

---

## الجزء التالت: مستخدمين لوحة المالك

```bash
# مالك محطة واحدة
php artisan etqan:central-user ahmed "أحمد محمود" --plant=cairo-1

# مالك عنده محطتين
php artisan etqan:central-user hassan "حسن" --plant=cairo-1 --plant=giza-1

# إنت (صاحب البرنامج): كل المحطات الموجودة دلوقتي
php artisan etqan:central-user mous "Mous" --all
```
هيسألك على كلمة السر (مش بتظهر وإنت بتكتب). نفس الأمر لمستخدم موجود بيضيفله محطات بس.
⚠️ `--all` بيربط المحطات الموجودة وقتها بس. محطة جديدة بعدين؟ شغّل الأمر تاني.

المالك يفتح `https://etqan-app.com` ويدخل باسم المستخدم وكلمة السر، ويشوف محطاته.

---

## لو حاجة مش شغالة
| المشكلة | السبب الغالب |
|---|---|
| صفحة المزامنة: "مفيش اتصال بالسيرفر" | النت مقطوع، أو `ETQAN_SYNC_URL` غلط (جرّب تفتحه من المتصفح) |
| "السيرفر رفض الطلب: 401" | `ETQAN_SYNC_TOKEN` غلط أو اتعمله rotate |
| "السيرفر رفض الطلب: 403" | المحطة موقوفة على السيرفر (`is_active`) |
| "السيرفر رفض الطلب: 404" | السيرفر مش متظبط `ETQAN_MODE=central`، أو محتاج `php artisan config:cache` تاني |
| لوحة المالك: "آخر مزامنة" بالأحمر | المحطة مزامنتش من أكتر من يوم: الجهاز مقفول، أو النت، أو الجدولة مش شغالة |
| السيرفر اتمسح أو اتنقل | على المحطة: `php artisan etqan:sync --full` يبعت كل حاجة من الأول |

## تحديث السيرفر بعد أي تعديل في الكود
```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
