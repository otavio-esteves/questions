<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if (! $app->environment('testing') || $app->configurationIsCached()) {
            throw new RuntimeException('Os testes exigem APP_ENV=testing e configuração sem cache.');
        }

        return $app;
    }
}
