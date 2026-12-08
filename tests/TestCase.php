<?php

declare(strict_types=1);

namespace WordRules\Tests;

use Orchestra\Testbench\TestCase as Testbench;
use WordRules\WordRulesServiceProvider;

abstract class TestCase extends Testbench
{
    protected function getPackageProviders($app): array
    {
        return [WordRulesServiceProvider::class];
    }
}
