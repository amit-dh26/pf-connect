<?php

namespace Tests\Unit;

use Illuminate\Support\Env;
use PHPUnit\Framework\TestCase;

class WindowsCachePathTest extends TestCase
{
    public function test_cache_overrides_preserve_windows_absolute_paths(): void
    {
        $application = require __DIR__.'/../../bootstrap/app.php';
        $cacheMethods = [
            'APP_PACKAGES_CACHE' => 'getCachedPackagesPath',
            'APP_SERVICES_CACHE' => 'getCachedServicesPath',
            'APP_CONFIG_CACHE' => 'getCachedConfigPath',
            'APP_ROUTES_CACHE' => 'getCachedRoutesPath',
            'APP_EVENTS_CACHE' => 'getCachedEventsPath',
        ];
        foreach ($cacheMethods as $variable => $method) {
            $previous = Env::get($variable);
            try {
                foreach (['C:\\Users\\Admin\\AppData\\Local/PFConnect-Demo/cache/test.php', 'd:/Demo Folder/cache/test.php', 'Z:\\Demo Folder\\cache\\test.php', '/tmp/demo/cache/test.php', '\\\\server\\share\\cache\\test.php'] as $path) {
                    Env::getRepository()->set($variable, $path);
                    $this->assertSame($path, $application->{$method}(), $variable);
                }
                Env::getRepository()->set($variable, 'relative/cache.php');
                $this->assertSame($application->basePath('relative/cache.php'), $application->{$method}());
            } finally {
                if ($previous === null) {
                    Env::getRepository()->clear($variable);
                } else {
                    Env::getRepository()->set($variable, $previous);
                }
            }
        }
    }
}
