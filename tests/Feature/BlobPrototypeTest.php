<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BlobPrototypeTest extends TestCase
{
    public function test_prototype_page_renders_outside_production(): void
    {
        $this->get('/prototype/blobs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Prototype/Blobs'));
    }
}
