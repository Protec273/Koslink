<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\User;

class AkunFasilitasTest extends KosLinkTestCase
{
    public function test_login_and_intended_destination(): void
    {
        $this->get('/masuk?kos='.$this->kos->id)->assertOk();
        $this->post('/masuk', ['email' => $this->student->email, 'password' => 'KosLink123!'])->assertRedirect('/kos/'.$this->kos->id);
        $this->assertAuthenticatedAs($this->student);
        $this->post('/keluar')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_owner_needs_activation_and_cannot_register_as_admin(): void
    {
        $form = ['name' => 'Dian', 'email' => 'dian@example.test', 'phone' => '08111111222', 'password' => 'Testing123!', 'password_confirmation' => 'Testing123!'];
        $this->post('/daftar', $form + ['role' => 'admin'])->assertSessionHasErrors('role');
        $this->post('/daftar', $form + ['role' => 'owner'])->assertRedirect('/masuk');
        $owner = User::whereEmail($form['email'])->firstOrFail();
        $this->assertFalse($owner->active);
        $this->post('/masuk', $form)->assertSessionHasErrors();
        $this->assertGuest();
        $this->actingAs($this->admin)->post('/admin/pengguna/'.$owner->id, array_merge($form, ['role' => 'owner', 'active' => 1]))->assertSessionHasNoErrors();
        $this->assertTrue($owner->fresh()->active);
        $this->actingAs($owner->refresh())->get('/dashboard')->assertOk();
        $this->get('/kelola/kos/'.$this->kos->id)->assertForbidden();
        $this->post('/kelola/kos/'.$this->kos->id.'/kamar/'.$this->room->id, [])->assertForbidden();
    }

    public function test_access_per_role_and_dashboard_views(): void
    {
        $this->actingAs($this->student)->get('/kelola/kos')->assertForbidden();
        $this->get('/admin/pengguna')->assertForbidden();
        $this->get('/profil')->assertOk();
        $this->actingAs($this->owner)->get('/admin/pengaturan')->assertForbidden();
        $this->post('/pesanan', $this->order)->assertForbidden();
        foreach ([$this->owner, $this->admin] as $user) {
            foreach (['/dashboard', '/kelola/kos', '/kelola/kos/baru', '/kelola/kos/'.$this->kos->id, '/kelola/transaksi'] as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }
        foreach (['/admin/pengaturan', '/admin/pengguna', '/admin/pengguna/baru', '/admin/pengguna/'.$this->student->id] as $url) {
            $this->get($url)->assertOk();
        }
        $this->delete('/admin/pengguna/'.$this->admin->id)->assertSessionHasErrors();
    }

    public function test_facility_and_account_management(): void
    {
        $this->actingAs($this->admin)->post('/admin/fasilitas', ['name' => 'Ruang baca'])->assertSessionHasNoErrors();
        $feature = Facility::whereName('Ruang baca')->firstOrFail();
        $this->post('/admin/fasilitas/'.$feature->id, ['name' => 'Ruang belajar'])->assertSessionHasNoErrors();
        $this->assertSame('Ruang belajar', $feature->fresh()->name);
        $this->delete('/admin/fasilitas/'.$feature->id)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('facilities', ['id' => $feature->id]);
        $form = ['name' => 'Dinda', 'email' => 'dinda@example.test', 'phone' => '081234567891', 'password' => 'Testing123!', 'password_confirmation' => 'Testing123!', 'active' => 1, 'role' => 'student'];
        $this->post('/admin/pengguna/baru', $form)->assertSessionHasNoErrors();
        $user = User::whereEmail($form['email'])->firstOrFail();
        $this->delete('/admin/pengguna/'.$user->id)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
