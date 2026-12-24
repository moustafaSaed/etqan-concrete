<?php

namespace App\Support\Sync;

use App\Enums\SyncStatus;
use App\Http\Controllers\Api\SyncController;
use App\Models\SyncCursor;
use App\Models\SyncRun;
use App\Support\Modules;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

// (جهاز المحطة) بيبعت البيانات اللي اتغيّرت للسيرفر المركزي
// الخطوات بالترتيب مشروحة في docs/phase-6-plan.md
class SyncPusher
{
    // آخر وقت بنحفظه = قبل بداية المزامنة بالدقايق دي (هامش أمان، شوف تحت)
    // أكتر من ساعة عشان آخر أكتوبر لما الساعة بترجع 60 دقيقة لورا: السطور اللي بتتسجّل بعدها وقتها بيبان "أقدم" فكانت ممكن متتبعتش
    public const SAFETY_MINUTES = 65;

    // المزامنة متظبطة؟ (فيه عنوان سيرفر ومفتاح في .env)
    public static function isConfigured(): bool
    {
        return filled(config('etqan.sync_url')) && filled(config('etqan.sync_token'));
    }

    // بيعمل مزامنة كاملة ويرجّع سجلها. لو فيه مزامنة تانية شغالة بيرجّع null
    // $full = true: يتجاهل آخر وقت اتبعت ويبعت كل حاجة من الأول
    public static function run(bool $full = false): ?SyncRun
    {
        // قفل (lock): عشان الجدولة وزرار "زامن دلوقتي" ميشتغلوش مع بعض في نفس اللحظة
        // 1800 = القفل بيتفك لوحده بعد نص ساعة لو البرنامج وقع في النص (أول مزامنة على نت بطيء ممكن تطوّل)
        $lock = Cache::lock('etqan-sync', 1800);
        if (! $lock->get()) {
            return null;
        }

        // من غير حد للوقت: أول مزامنة (كل البيانات) ممكن تاخد أكتر من الحد العادي بتاع PHP
        set_time_limit(0);

        // أي محاولة لسه "شغالة" وإحنا ماسكين القفل = اتقطعت (الكهربا قطعت مثلًا)، فنقفلها كفشل
        SyncRun::where('status', SyncStatus::Running)
            ->update(['status' => SyncStatus::Failed, 'finished_at' => now(), 'error' => 'اتقطعت في النص (الجهاز اتقفل أو الصفحة اتقفلت).']);

        try {
            return self::push($full);
        } finally {
            // finally = بتتنفذ دايمًا، حتى لو حصل خطأ، عشان القفل ميفضلش مقفول
            $lock->release();
        }
    }

    private static function push(bool $full): SyncRun
    {
        // وقت البداية: مهم في حساب آخر وقت اتبعت (شوف تحت)
        $startedAt = now()->format('Y-m-d H:i:s');
        $safeCursor = now()->subMinutes(self::SAFETY_MINUTES)->format('Y-m-d H:i:s');
        // عدد السطور في الطلب: مينفعش يزيد عن اللي السيرفر بيقبله
        $batch = max(1, min(config('etqan.sync_batch'), SyncController::MAX_ROWS));
        $run = SyncRun::create(['started_at' => $startedAt, 'status' => SyncStatus::Running]);

        if (! self::isConfigured()) {
            return self::fail($run, 'المزامنة مش متظبطة: لازم ETQAN_SYNC_URL و ETQAN_SYNC_TOKEN في ملف .env');
        }

        try {
            $rowsSent = 0;
            // آخر وقت هنحفظه لكل جدول بعد ما كله ينجح
            $newCursors = [];

            foreach (Modules::syncTables() as $table) {
                $cursor = $full ? null : SyncCursor::where('table_name', $table)->value('last_updated_at');
                $maxSeen = null;

                // السطور اللي اتعدّلت بعد آخر وقت اتبعت
                // chunkById = بيقرا 200 سطر 200 سطر بالترتيب، عشان الذاكرة متتملاش
                DB::table($table)
                    ->when($cursor, fn ($query) => $query->where('updated_at', '>', $cursor))
                    ->chunkById($batch, function ($rows) use ($table, &$rowsSent, &$maxSeen) {
                        // السطور بتيجي objects، بنحوّلها arrays عشان تتبعت JSON
                        $rows = $rows->map(fn ($row) => (array) $row)->values()->all();
                        self::client()->post('/api/sync/push', ['table' => $table, 'rows' => $rows])->throw();
                        $rowsSent += count($rows);

                        foreach ($rows as $row) {
                            // التواريخ بصيغة "2026-12-13 10:00:00" فالمقارنة كنص بتنفع
                            if ($row['updated_at'] !== null && ($maxSeen === null || $row['updated_at'] > $maxSeen)) {
                                $maxSeen = $row['updated_at'];
                            }
                        }
                    });

                if ($maxSeen !== null) {
                    // مناخدش وقت أحدث من "قبل البداية بـ SAFETY_MINUTES": أي سطر اتعدّل قرب البداية أو وإحنا شغالين
                    // (حتى لو بعد ما بعتناه، أو حفظه كان لسه بيخلص) بيتبعت تاني المرة الجاية. min بتضمن كده
                    // التمن: سطور آخر ساعة تقريبًا بتتبعت أكتر من مرة، ودي مفيهاش مشكلة لأن السيرفر بيكتب فوقها
                    $newCursors[$table] = min($maxSeen, $safeCursor);
                }
            }

            // آخر خطوة: أرقام كل السطور الموجودة (عشان السيرفر يمسح اللي اتمسح هنا) + ملخص الأرقام
            $ids = [];
            foreach (Modules::syncTables() as $table) {
                $ids[$table] = DB::table($table)->orderBy('id')->pluck('id')->all();
            }
            self::client()->post('/api/sync/finish', ['ids' => $ids, 'summary' => SyncSummary::build()])->throw();

            // كله نجح: نحفظ آخر وقت لكل جدول. لو حاجة فشلت فوق مش هنوصل هنا، والمرة الجاية تعيد من نفس المكان
            foreach ($newCursors as $table => $time) {
                SyncCursor::updateOrCreate(['table_name' => $table], ['last_updated_at' => $time]);
            }

            $run->update(['status' => SyncStatus::Success, 'finished_at' => now(), 'rows_sent' => $rowsSent]);

            return $run;
        } catch (ConnectionException) {
            return self::fail($run, 'مفيش اتصال بالسيرفر (النت مقطوع أو العنوان غلط). هنحاول تاني المرة الجاية.');
        } catch (RequestException $e) {
            // السيرفر رد بس رفض الطلب. 401 غالبًا المفتاح غلط
            $hint = $e->response->status() === 401 ? ' (المفتاح ETQAN_SYNC_TOKEN غلط؟)' : '';

            return self::fail($run, 'السيرفر رفض الطلب: '.$e->response->status().$hint);
        } catch (Throwable $e) {
            return self::fail($run, 'خطأ: '.$e->getMessage());
        }
    }

    // تجهيز الاتصال بالسيرفر: العنوان، والمفتاح، ونستنى قد إيه
    private static function client(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('etqan.sync_url'), '/'))
            ->withToken(config('etqan.sync_token'))
            ->acceptJson()
            ->timeout(config('etqan.sync_timeout'));
    }

    private static function fail(SyncRun $run, string $error): SyncRun
    {
        $run->update(['status' => SyncStatus::Failed, 'finished_at' => now(), 'error' => $error]);

        return $run;
    }
}
