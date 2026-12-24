<?php

namespace Bankork\AuthTokenFallback\Tests;

use Bankork\AuthTokenFallback\AuthTokenFallbackServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [AuthTokenFallbackServiceProvider::class];
    }
}
