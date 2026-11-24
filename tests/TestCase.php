<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pastikan database SQLite :memory: sudah bermigrasi dan ter-seed
     * untuk test yang hanya memakai DatabaseTransactions.
     */
    protected function setUpTraits()
    {
        $uses = array_flip(class_uses_recursive(static::class));

        if (! isset($uses[RefreshDatabase::class]) && ! Schema::hasTable('users')) {
            $this->artisan('migrate');
            $this->seed();
        }

        return parent::setUpTraits();
    }
}
