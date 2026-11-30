<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_explains_that_accounts_are_created_by_invitation(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('réservée aux personnes invitées');
    }
}
