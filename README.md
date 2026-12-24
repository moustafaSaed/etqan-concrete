# إتقان - برنامج حسابات محطة الخرسانة

برنامج بسيط لإدارة حسابات محطة خرسانة جاهزة: العملاء، المشاريع، النقلات، الفواتير، المدفوعات، والمديونيات.
بيشتغل على جهاز المحطة **من غير نت**.

- الخطة: [docs/phase-1-plan.md](docs/phase-1-plan.md)
- **خريطة الكود** (منين بيودّي على فين، وإزاي تضيف أو تقفل موديول): [docs/architecture.md](docs/architecture.md)
- قواعد كتابة الكود: [CLAUDE.md](CLAUDE.md)

## التشغيل على جهازك

### المتطلبات
- PHP 8.3 أو أحدث، و Composer، و Node.js 20 أو أحدث.
- على ويندوز أسهل طريقة: [Laravel Herd](https://herd.laravel.com) بيسطّب PHP و Composer مرة واحدة.

### أول مرة
```bash
git clone https://github.com/moustafaSaed/etqan-concrete.git
cd etqan-concrete
composer run setup
```
الأمر ده بيسطّب المكتبات، ويعمل ملف `.env`، ويجهز قاعدة البيانات `database/database.sqlite`، ويضيف مستخدمين للتجربة.

### التشغيل
```bash
php artisan serve
```
افتح http://localhost:8000 وادخل بواحد من دول:

| اسم المستخدم | كلمة السر | الصلاحية |
|--------------|-----------|----------|
| `entry` | `password` | مدخل بيانات |
| `owner` | `password` | المالك (اطلاع بس) |

> ⚠️ دول للتجربة بس. على أي جهاز حقيقي لازم تغيّر كلمات السر.

### بيانات تجريبية
```bash
php artisan db:seed --class=DemoSeeder
```
بينزّل محطة متألّفة شغالة من شهرين وشوية: عملاء ونقلات وفواتير وخزنة ومخزن ومرتبات. بيشتغل بس لو مفيش نقلات متسجّلة.

### التيستات
```bash
php artisan test
```
