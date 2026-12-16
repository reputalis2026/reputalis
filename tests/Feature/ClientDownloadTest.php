<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ClientDownloadTest extends TestCase
{
    public function test_guest_is_sent_to_the_panel_login(): void
    {
        $this->get('/descargar')->assertRedirect('/login');
    }

    public function test_old_login_address_opens_the_new_one(): void
    {
        $this->get('/admin/login')->assertRedirect('/login');
        $this->get('/login')->assertOk();
    }

    public function test_client_sees_the_download_page_and_not_the_panel(): void
    {
        $user = User::query()->where('role', User::ROLE_CLIENTE)->first();
        $this->assertNotNull($user);

        $this->actingAs($user)
            ->get('/admin')
            ->assertRedirect('/login');

        $this->actingAs($user)
            ->get('/login')
            ->assertOk();

        $this->withSession(['client_download_once' => true])
            ->get('/descargar')
            ->assertOk()
            ->assertSee('Descargar Reputalis', false)
            ->assertSee('Añadir a pantalla de inicio', false)
            ->assertSee('/pulse/manifest.webmanifest', false)
            ->assertDontSee('Clientes', false);

        $this->get('/descargar')->assertRedirect('/login');
    }

    public function test_staff_download_page_returns_to_clients(): void
    {
        $user = User::query()->where('role', User::ROLE_SUPERADMIN)->first();
        $this->assertNotNull($user);

        $this->actingAs($user)
            ->get('/descargar')
            ->assertRedirect('/admin/clients');

        $this->actingAs($user)
            ->get('/admin')
            ->assertRedirect('/admin/clients');
    }
}
