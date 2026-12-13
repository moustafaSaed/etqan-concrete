<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\Plant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

// (السيرفر المركزي) بيعمل مستخدم للوحة المالك ويربطه بمحطة أو أكتر
// php artisan etqan:central-user ahmed "أحمد محمود" --plant=cairo-1 --plant=giza
// --all = يربطه بكل المحطات الموجودة (ليك إنت كصاحب البرنامج مثلًا)
// لو المستخدم موجود بالفعل: بيضيفله المحطات بس من غير ما يغيّر كلمة السر
class CentralUserCommand extends Command
{
    protected $signature = 'etqan:central-user {username} {name} {--plant=* : كود المحطة (ممكن تتكرر)} {--all : كل المحطات}';

    protected $description = 'مستخدم للوحة المالك على السيرفر المركزي';

    public function handle(): int
    {
        // نفس تحويل الكود اللي في etqan:plant-create، عشان "Cairo_1" يلاقي "cairo-1"
        $codes = array_map(fn ($code) => Str::slug($code), $this->option('plant'));

        $plants = $this->option('all')
            ? Plant::all()
            : Plant::whereIn('code', $codes)->get();

        // كود غلط؟ نقول بالظبط أنهي واحد
        $missing = array_diff($codes, $plants->pluck('code')->all());
        if (! $this->option('all') && $missing !== []) {
            $this->error('مفيش محطات بالكود ده: '.implode('، ', $missing));

            return self::FAILURE;
        }

        $user = User::where('username', $this->argument('username'))->first();

        if (! $user) {
            // secret = كلمة السر مش بتظهر وإنت بتكتبها
            $password = $this->secret('كلمة السر (8 حروف على الأقل)');
            if (mb_strlen((string) $password) < 8) {
                $this->error('كلمة السر لازم 8 حروف على الأقل.');

                return self::FAILURE;
            }

            // دايمًا "مالك" (عرض بس): لوحة المالك مفيهاش أي تعديل
            $user = User::create([
                'name' => $this->argument('name'),
                'username' => $this->argument('username'),
                'role' => UserRole::Owner,
                'is_active' => true,
                'password' => $password,
            ]);
        }

        // syncWithoutDetaching = يضيف المحطات الجديدة ويسيب القديمة زي ما هي
        $user->plants()->syncWithoutDetaching($plants->pluck('id'));

        $this->info("{$user->username} يقدر يشوف: ".$user->plants()->pluck('name')->implode('، '));

        return self::SUCCESS;
    }
}
