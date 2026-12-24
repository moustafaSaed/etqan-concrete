<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

// قاعدة المشروع: أي ملف لازم يبدأ بكومنت بالعربي يقول هو إيه، وجاي منين ورايح فين
// التيست ده بيفشل لو حد ضاف ملف من غير كومنت، أو غيّر اسم دالة ونسي الكومنت اللي بيشاور عليها
class CommentsTest extends TestCase
{
    private const ROOT = __DIR__.'/../../';

    public function test_every_php_file_explains_itself_in_arabic(): void
    {
        foreach (['app', 'routes', 'config/etqan.php', 'config/modules.php', 'database/seeders'] as $path) {
            foreach ($this->files($path) as $file) {
                $this->assertMatchesRegularExpression('#//.*\p{Arabic}#u', file_get_contents($file), "مفيش كومنت بالعربي في {$file}");
            }
        }
    }

    public function test_every_controller_says_where_it_comes_from_and_goes(): void
    {
        foreach ($this->files('app/Http/Controllers') as $file) {
            if (basename($file) !== 'Controller.php') {
                $this->assertStringContainsString('// السكة: ', file_get_contents($file), $file);
            }
        }
    }

    public function test_every_view_names_the_controller_methods_that_really_exist(): void
    {
        foreach ($this->files('resources/views') as $file) {
            $content = file_get_contents($file);
            $this->assertMatchesRegularExpression('/^\{\{--.*\p{Arabic}/u', $content, "أول سطر لازم يبقى كومنت: {$file}");

            // القوالب والأجزاء المشتركة بتتنادى من صفحات كتير، فمش محتاجة "جاية من"
            if (preg_match('#views/(layouts|partials)/#', $file)) {
                continue;
            }
            $this->assertMatchesRegularExpression('/جاية من: \w+Controller::/u', $content, $file);
            preg_match_all('/(\w+Controller)::(\w+)\(\)/', $content, $mentions, PREG_SET_ORDER);
            foreach ($mentions as [, $controller, $method]) {
                $found = array_filter($this->files('app/Http/Controllers'), fn ($path) => basename($path, '.php') === $controller
                    && str_contains(file_get_contents($path), "function {$method}("));
                $this->assertNotEmpty($found, "{$file} بيشاور على {$controller}::{$method}() ومش موجودة");
            }
        }
    }

    // كل ملفات PHP في مجلد (أو الملف نفسه لو المسار ملف)
    private function files(string $path): array
    {
        if (is_file(self::ROOT.$path)) {
            return [self::ROOT.$path];
        }
        $files = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::ROOT.$path)) as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }
}
