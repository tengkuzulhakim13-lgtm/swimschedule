<?php

namespace Tests\Feature;

use Tests\TestCase;

class StyleguideTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_styleguide_is_reachable_in_the_local_environment(): void
    {
        $this->app['env'] = 'local';

        $this->get('/styleguide')
            ->assertOk()
            ->assertSee('Style guide');
    }

    public function test_styleguide_is_not_found_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/styleguide')->assertNotFound();
    }
}
