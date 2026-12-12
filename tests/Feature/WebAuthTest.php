<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_register_and_is_authenticated(): void
    {
        $this->get('/dang-ky')->assertOk();

        $this->post('/dang-ky', [
            'name' => 'Khach Web',
            'email' => 'web@example.com',
            'password' => 'matkhau123',
            'password_confirmation' => 'matkhau123',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'web@example.com',
            'vai_tro' => 'khach_hang',
        ]);
    }

    public function test_guest_can_login_and_logout_with_web_session(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'matkhau123',
            'vai_tro' => 'khach_hang',
        ]);

        $this->get('/dang-nhap')->assertOk();
        $this->post('/dang-nhap', [
            'email' => 'login@example.com',
            'password' => 'matkhau123',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);

        $this->post('/dang-xuat')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $this->post('/dang-nhap', [
            'email' => 'missing@example.com',
            'password' => 'sai-mat-khau',
        ])
            ->assertSessionHasErrors('email')
            ->assertRedirect();

        $this->assertGuest();
    }
}
