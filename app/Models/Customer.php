<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// العميل أو المقاول
// الجدول: customers ← شاشاته في: CustomerController
#[Fillable(['name', 'phone', 'address', 'notes'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    // العميل ليه مشاريع كتير. $customer->projects بيجيب كل مشاريعه
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    // الأسعار الخاصة بالعميل (سواء للعميل كله أو لمشروع من مشاريعه)
    public function priceLists(): HasMany
    {
        return $this->hasMany(PriceList::class);
    }
}
