<?php

namespace App\Console\Commands;

use App\Enums\AppMode;
use App\Enums\SyncStatus;
use App\Support\Sync\SyncPusher;
use Illuminate\Console\Command;

// (جهاز المحطة) php artisan etqan:sync = يبعت اللي اتغيّر للسيرفر المركزي دلوقتي
// الجدولة في routes/console.php بتشغّله لوحده كل 15 دقيقة
class SyncCommand extends Command
{
    // --full = يبعت كل البيانات من الأول (لو السيرفر اتمسح أو اتغيّر مثلًا)
    protected $signature = 'etqan:sync {--full : ابعت كل البيانات من الأول}';

    protected $description = 'مزامنة بيانات المحطة مع السيرفر المركزي';

    public function handle(): int
    {
        if (! AppMode::Plant->isActive()) {
            $this->error('الأمر ده بيشتغل على جهاز المحطة بس (ETQAN_MODE=plant).');

            return self::FAILURE;
        }

        $run = SyncPusher::run($this->option('full'));

        if ($run === null) {
            $this->warn('فيه مزامنة تانية شغالة دلوقتي. جرّب كمان شوية.');

            return self::SUCCESS;
        }

        if ($run->status === SyncStatus::Failed) {
            $this->error($run->error);

            return self::FAILURE;
        }

        $this->info("تمت المزامنة: اتبعت {$run->rows_sent} سطر.");

        return self::SUCCESS;
    }
}
