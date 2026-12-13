<?php

namespace App\Console\Commands;

use App\Models\Plant;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

// (السيرفر المركزي) php artisan etqan:plant-create "محطة القاهرة" cairo-1
// بيضيف محطة جديدة ويطبع المفتاح بتاعها مرة واحدة بس. المفتاح ده بيتكتب في .env على جهاز المحطة
// لو المحطة موجودة و--rotate: بيعمل مفتاح جديد (القديم بيبطل يشتغل)
class PlantCreateCommand extends Command
{
    protected $signature = 'etqan:plant-create {name : اسم المحطة} {code : كود قصير بالإنجليزي، مثلًا cairo-1} {--rotate : مفتاح جديد لمحطة موجودة}';

    protected $description = 'إضافة محطة على السيرفر المركزي وطباعة مفتاح المزامنة بتاعها';

    public function handle(): int
    {
        // slug = حروف إنجليزي صغيرة وأرقام وشرطة بس ("Cairo 1" ← "cairo-1")
        $code = Str::slug($this->argument('code'));
        if ($code === '') {
            $this->error('الكود لازم يكون حروف إنجليزي أو أرقام (مثلًا cairo-1).');

            return self::FAILURE;
        }
        $plant = Plant::where('code', $code)->first();

        if ($plant && ! $this->option('rotate')) {
            $this->error("فيه محطة بالكود {$code} بالفعل. لو عايز مفتاح جديد ليها ضيف --rotate");

            return self::FAILURE;
        }

        // مفتاح عشوائي طويل. بنحفظ المتشفّر بس، والأصلي بيتطبع هنا ومش هيظهر تاني
        $token = Str::random(48);

        if ($plant) {
            // مع --rotate الاسم مش بيتغيّر، المفتاح بس
            $plant->update(['token_hash' => Plant::hashToken($token)]);
        } else {
            $plant = Plant::create(['name' => $this->argument('name'), 'code' => $code, 'token_hash' => Plant::hashToken($token)]);
        }

        $this->info("المحطة: {$plant->name} ({$plant->code})");
        $this->line('حط السطرين دول في ملف .env على جهاز المحطة (المفتاح مش هيظهر تاني، احفظه دلوقتي):');
        $this->line('ETQAN_SYNC_URL='.config('app.url'));
        $this->line('ETQAN_SYNC_TOKEN='.$token);

        return self::SUCCESS;
    }
}
