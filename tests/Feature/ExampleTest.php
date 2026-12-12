<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_unauthenticated_root_redirects_to_login_and_login_renders(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/login');

        $loginPage = $this->get('/login');
        $loginPage->assertStatus(200);
        $loginPage->assertSee('OTELPREMIO');
    }
}
