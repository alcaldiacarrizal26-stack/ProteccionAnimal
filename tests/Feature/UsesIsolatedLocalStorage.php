<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;

trait UsesIsolatedLocalStorage
{
    protected function fakeLocalStorage(): void
    {
        Storage::set('local', Storage::fake('isolated-local'));
    }
}
