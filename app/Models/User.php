<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// الأعمدة اللي مسموح نملاها مرة واحدة بـ User::create([...])
// الجدول: users
#[Fillable(['name', 'username', 'role', 'is_active', 'password'])]
// الأعمدة اللي متظهرش أبدًا لو حوّلنا المستخدم لـ JSON
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // التحويلات: Laravel بيحوّل القيمة تلقائي وهو بيقرا أو بيكتب في قاعدة البيانات
    protected function casts(): array
    {
        return [
            'password' => 'hashed',     // أي كلمة سر بتتشفّر تلقائي قبل الحفظ
            'role' => UserRole::class,  // النص 'owner' بيتحوّل لـ UserRole::Owner
            'is_active' => 'boolean',
        ];
    }

    // هل المستخدم ده المالك؟
    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    // هل المستخدم مسموح له يضيف أو يعدّل بيانات؟
    // دلوقتي مدخل البيانات بس. المالك بيتفرّج على التقارير
    public function canEditData(): bool
    {
        return $this->role === UserRole::DataEntry;
    }

    // (السيرفر المركزي) المحطات اللي المستخدم ده مسموح له يشوفها في لوحة المالك
    public function plants(): BelongsToMany
    {
        return $this->belongsToMany(Plant::class)->withTimestamps();
    }
}
