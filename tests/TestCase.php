<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

// الكلاس الأب لكل التيستات
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // في التيستات مش محتاجين ملفات CSS و JS، فبنقول لـ Vite ميدوّرش عليها
        $this->withoutVite();
    }
}
