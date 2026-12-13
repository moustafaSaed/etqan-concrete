<?php

namespace App\Support\Sync;

use App\Enums\SyncStatus;
use App\Models\SyncCursor;
use App\Models\SyncRun;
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
        // 600 = القفل بيتفك لوحده بعد 10 دقايق لو البرنامج وقع في النص
        $lock = Cache::lock('etqan-sync', 600);
        if (! $lock->get()) {
            return null;
        }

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
        $beforeStart = now()->subSecond()->format('Y-m-d H:i:s');
        $run = SyncRun::create(['started_at' => $startedAt, 'status' => SyncStatus::Running]);

        if (! self::isConfigured()) {
            return self::fail($run, 'المزامنة مش متظبطة: لازم ETQAN_SYNC_URL و ETQAN_SYNC_TOKEN في ملف .env');
        }

        try {
            $rowsSent = 0;
            // آخر وقت هنحفظه لكل جدول بعد ما كله ينجح
            $newCursors = [];

            foreach (config('etqan.sync_tables') as $table) {
                $cursor = $full ? null : SyncCursor::where('table_name', $table)->value('last_updated_at');
                $maxSeen = null;

                // السطور اللي اتعدّلت بعد آخر وقت اتبعت
                // chunkById = بيقرا 200 سطر 200 سطر بالترتيب، عشان الذاكرة متتملاش
                DB::table($table)
                    ->when($cursor, fn ($query) => $query->where('updated_at', '>', $cursor))
                    ->chunkById(config('etqan.sync_batch'), function ($rows) use ($table, &$rowsSent, &$maxSeen) {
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
                    // مناخدش وقت أحدث من الثانية اللي قبل البداية: أي سطر اتعدّل من أول ما بدأنا
                    // (حتى لو بعد ما بعتناه) لازم يتبعت تاني المرة الجاية. min بتضمن كده
                    // وكده كمان أي سطرين اتعدّلوا في نفس الثانية محدش فيهم بيضيع
                    $newCursors[$table] = min($maxSeen, $beforeStart);
                }
            }

            // آخر خطوة: أرقام كل السطور الموجودة (عشان السيرفر يمسح اللي اتمسح هنا) + ملخص الأرقام
            $ids = [];
            foreach (config('etqan.sync_tables') as $table) {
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
