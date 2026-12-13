<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

// (السيرفر المركزي) محطة من المحطات اللي بتبعتلنا بياناتها
#[Fillable(['name', 'code', 'token_hash', 'is_active', 'last_synced_at', 'summary', 'notes'])]
// المفتاح المتشفّر ميظهرش أبدًا لو حوّلنا المحطة لـ JSON
#[Hidden(['token_hash'])]
class Plant extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
            // الملخص متخزّن JSON وبيرجع array جاهز
            'summary' => 'array',
        ];
    }

    public function records(): HasMany
    {
        return $this->hasMany(SyncedRecord::class);
    }

    // المستخدمين اللي يشوفوا المحطة دي في لوحة المالك
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    // السطور اللي جت من جدول معيّن، كـ [رقم السطر => البيانات]
    // مثال: $plant->table('customers', [5])[5]['name'] = اسم العميل رقم 5 في المحطة دي
    // $ids = الأرقام اللي محتاجينها بس، عشان منحمّلش الجدول كله
    public function table(string $table, array $ids): array
    {
        return $this->records()->where('table_name', $table)->whereIn('record_id', array_unique($ids))
            ->pluck('data', 'record_id')
            ->map(fn ($data) => is_string($data) ? json_decode($data, true) : $data)->all();
    }

    // المزامنة متأخرة؟ (آخر مرة من أكتر من يوم، أو عمرها ما حصلت)
    // بنعرض تحذير عشان المالك ميعتمدش على أرقام قديمة وهو فاكرها جديدة
    public function isStale(): bool
    {
        return $this->last_synced_at === null || $this->last_synced_at->lt(now()->subDay());
    }

    // بنشفّر المفتاح بـ sha256: نفس المفتاح دايمًا بيدّي نفس النتيجة، فنقدر ندوّر بيه في الجدول
    // (bcrypt بتاع كلمات السر مينفعش هنا لأنه بيدّي نتيجة مختلفة كل مرة)
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    // بيعمل مفتاح جديد عشوائي طويل، ويحفظ المتشفّر بس، ويرجّع المفتاح نفسه عشان يتطبع مرة واحدة
    public function issueToken(): string
    {
        $token = Str::random(48);
        $this->update(['token_hash' => self::hashToken($token)]);

        return $token;
    }

    // بندوّر على المحطة بالمفتاح اللي جالنا في الطلب
    public static function findByToken(?string $token): ?self
    {
        if (blank($token)) {
            return null;
        }

        return self::where('token_hash', self::hashToken($token))->first();
    }
}
