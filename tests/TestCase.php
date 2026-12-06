<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // Keep test-compiled Blade views out of storage/framework/views so
        // running PHPUnit as root in Docker never leaves root-owned view files
        // that break www-data's touch() on Windows bind mounts.
        $compiledDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'beautypals-phpunit-views';
        if (! is_dir($compiledDir)) {
            @mkdir($compiledDir, 0777, true);
        }

        $_ENV['VIEW_COMPILED_PATH'] = $compiledDir;
        $_SERVER['VIEW_COMPILED_PATH'] = $compiledDir;
        putenv('VIEW_COMPILED_PATH='.$compiledDir);

        parent::setUp();
    }
}
