<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // Individual test classes opt into RefreshDatabase and create only the
    // records they need. Global seeding made every test slow and order-sensitive.
}
