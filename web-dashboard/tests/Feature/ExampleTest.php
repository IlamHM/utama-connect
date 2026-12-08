<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The root URL redirects to the login page (web middleware).
     */
    public function test_the_root_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
