<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plant;
use App\Models\SyncedRecord;
use App\Support\Modules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// (السيرفر المركزي) استقبال البيانات من المحطات
// المحطة بتبعت المفتاح بتاعها في كل طلب، ومنه بنعرف هي مين
// السكة: routes/api.php ← الكنترولر ده ← رد JSON
class SyncController extends Controller
{
    // أقصى عدد سطور في الطلب الواحد، عشان محدش يبعت طلب ضخم يوقّع السيرفر
    public const MAX_ROWS = 1000;

    // دفعة سطور من جدول واحد: بنكتبها أو نكتب فوقها لو موجودة
    public function push(Request $request): JsonResponse
    {
        $plant = $this->plant($request);

        $data = $request->validate([
            // اسم الجدول لازم يكون من القايمة اللي في config/modules.php (sync_tables) بس
            'table' => ['required', 'string', Rule::in(Modules::syncTables())],
            'rows' => ['present', 'array', 'max:'.self::MAX_ROWS],
            // كل سطر لازم يكون ليه رقم (id) صحيح
            'rows.*' => ['array'],
            'rows.*.id' => ['required', 'integer', 'min:1'],
        ]);

        $now = now();
        // upsert = لو السطر (المحطة + الجدول + الرقم) موجود يتحدّث، لو مش موجود يتضاف. كله في أمر واحد
        // json_encode بنفسنا لأن upsert مش بيعدّي على الـ casts بتاعة الموديل
        $records = array_map(fn (array $row) => [
            'plant_id' => $plant->id,
            'table_name' => $data['table'],
            'record_id' => $row['id'],
            'data' => json_encode($row, JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ], $request->json('rows')); // json مش $data: الـ validate بيرجّع عمود id بس من كل سطر
        // (وفي bootstrap/app.php قفلنا تنضيف الكلام لروابط المزامنة، عشان السطر يتحفظ زي ما هو بالظبط)

        // الـ upsert في حتت صغيرة عشان حدود عدد المتغيرات في قاعدة البيانات
        foreach (array_chunk($records, 200) as $chunk) {
            SyncedRecord::upsert($chunk, ['plant_id', 'table_name', 'record_id'], ['data', 'updated_at']);
        }

        return response()->json(['ok' => true, 'received' => count($records)]);
    }

    // آخر طلب في المزامنة: أرقام السطور الموجودة في المحطة + الملخص
    public function finish(Request $request): JsonResponse
    {
        $plant = $this->plant($request);

        $data = $request->validate([
            'ids' => ['present', 'array'],
            'ids.*' => ['array'],
            'summary' => ['required', 'array'],
            // وقت حساب الملخص لازم يكون موجود: بيه بنعرف أرقام "النهارده" تخص أنهي يوم
            'summary.generated_at' => ['required', 'date'],
        ]);

        // الأرقام نفسها بنتأكد منها بإيدنا مش بالـ validate، لأن القايمة ممكن تبقى عشرات الآلاف وده بيبطّأ الـ validate جدًا
        foreach ($data['ids'] as $ids) {
            foreach ($ids as $id) {
                abort_unless(is_int($id), 422, 'أرقام السطور لازم تكون أرقام صحيحة');
            }
        }

        // transaction: المسح والملخص يحصلوا مع بعض أو ميحصلوش خالص
        $deleted = DB::transaction(function () use ($plant, $data, $request) {
            $deleted = 0;
            foreach ($data['ids'] as $table => $ids) {
                // جدول مش في القايمة؟ نتجاهله
                if (! in_array($table, Modules::syncTables(), true)) {
                    continue;
                }

                // السطور اللي عندنا ومبقتش موجودة في المحطة = اتمسحت هناك، فنمسحها هنا
                // بنقارن في PHP مش بـ whereNotIn عشان القايمة ممكن تبقى كبيرة جدًا
                $existing = SyncedRecord::where('plant_id', $plant->id)->where('table_name', $table)->pluck('record_id')->all();
                $gone = array_diff($existing, $ids);
                foreach (array_chunk($gone, 500) as $chunk) {
                    $deleted += SyncedRecord::where('plant_id', $plant->id)->where('table_name', $table)->whereIn('record_id', $chunk)->delete();
                }
            }

            // json مش $data['summary']: الـ validate بيرجّع generated_at بس من الملخص
            $plant->update(['summary' => $request->json('summary'), 'last_synced_at' => now()]);

            return $deleted;
        });

        return response()->json(['ok' => true, 'deleted' => $deleted]);
    }

    // المحطة صاحبة المفتاح. مفتاح غلط = 401، محطة موقوفة = 403
    private function plant(Request $request): Plant
    {
        $plant = Plant::findByToken($request->bearerToken());
        abort_if($plant === null, 401, 'مفتاح المحطة غلط');
        abort_unless($plant->is_active, 403, 'المحطة دي موقوفة');

        return $plant;
    }
}
