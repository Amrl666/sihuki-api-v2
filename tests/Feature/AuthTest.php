<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_and_login(): void
    {
        $register = $this->postJson('/api/v1/auth/register', [
            'name' => 'Tester',
            'email' => 'tester@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertCreated();

        $this->assertArrayHasKey('token', $register->json());

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'tester@example.com',
            'password' => 'secret123',
        ])->assertOk();

        $this->assertArrayHasKey('token', $login->json());
    }
}

