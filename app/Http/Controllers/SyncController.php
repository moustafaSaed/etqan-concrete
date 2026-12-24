<?php

namespace App\Http\Controllers;

use App\Enums\SyncStatus;
use App\Models\SyncCursor;
use App\Models\SyncRun;
use App\Support\Sync\SyncPusher;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// (جهاز المحطة) صفحة المزامنة: متظبطة ولا لأ، وآخر المحاولات، وزرار "زامن دلوقتي"
// السكة: routes/modules/sync.php ← الكنترولر ده ← الشاشات: sync.index
// الحسابات والشغل الأساسي في: App\Support\Sync\SyncPusher
class SyncController extends Controller
{
    public function index(): View
    {
        return view('sync.index', [
            'configured' => SyncPusher::isConfigured(),
            // بنعرض اسم السيرفر بس (من غير المفتاح طبعًا)
            'server' => parse_url((string) config('etqan.sync_url'), PHP_URL_HOST),
            'lastSuccess' => SyncRun::where('status', SyncStatus::Success)->latest('id')->first(),
            'runs' => SyncRun::latest('id')->limit(20)->get(),
            'cursors' => SyncCursor::orderBy('table_name')->get(),
        ]);
    }

    // زرار "زامن دلوقتي" (لمدخل البيانات بس، زي باقي الأزرار)
    public function store(): RedirectResponse
    {
        $run = SyncPusher::run();

        if ($run === null) {
            return back()->with('error', 'فيه مزامنة تانية شغالة دلوقتي. استنى دقيقة وجرّب تاني.');
        }
        if ($run->status === SyncStatus::Failed) {
            return back()->with('error', 'المزامنة فشلت: '.$run->error);
        }

        return back()->with('success', "تمت المزامنة: اتبعت {$run->rows_sent} سطر.");
    }
}
