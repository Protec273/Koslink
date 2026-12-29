<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Services\Payments;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class KosPemesananTest extends KosLinkTestCase
{
    public function test_public_catalog_and_filters(): void
    {
        $this->get('/')->assertOk()->assertSee('Kos Griya Ayu');
        $this->get('/kos?area=Gonilan&type=Putri&price=medium&facilities[]='.Facility::whereName('AC')->value('id').'&sort=low')->assertOk()->assertSee('Kos Griya Ayu')->assertDontSee('Kos Aruna Residence')->assertDontSee('Kos Aksara Living');
        $this->get('/kos?price=low&distance=500')->assertOk()->assertSee('Belum ada kos');
        $this->get('/kos/'.$this->kos->id)->assertOk()->assertSee('Kamar A01');
        $this->get('/masuk')->assertOk();
        $this->get('/daftar?role=owner')->assertOk();
        $this->get('/favorit')->assertRedirect('/masuk');
    }

    public function test_favorites_are_personal(): void
    {
        $this->actingAs($this->student)->postJson('/favorit/'.$this->kos->id)->assertJson(['saved' => true]);
        $this->get('/favorit')->assertOk()->assertSee('Kos Griya Ayu')->assertDontSee('Kos Aruna');
        $this->postJson('/favorit/'.$this->kos->id)->assertJson(['saved' => false]);
        $this->get('/favorit')->assertSee('Belum ada kos favorit');
    }

    public function test_booking_commission_and_payment_are_recorded_once(): void
    {
        $this->actingAs($this->admin)->post('/admin/pengaturan', ['commission' => 5, 'discount' => 10])->assertSessionHasNoErrors();
        $this->get('/kos?price=low')->assertSee('Kos Nawasena')->assertSee('Rp675.000');
        $this->actingAs($this->student)->post('/pesanan', $this->order + ['total' => 1])->assertRedirect();
        $b = Booking::firstOrFail();
        $this->assertEquals(1530000, $b->total);
        $this->assertEquals(76500, $b->commission);
        $this->post('/pesanan', $this->order)->assertSessionHasErrors('room_id');
        $this->get('/pesanan/'.$b->id)->assertOk()->assertSee('Simulasikan pembayaran');
        $this->post('/pesanan/'.$b->id, ['action' => 'pay', 'method' => 'QRIS'])->assertRedirect('/pesanan/'.$b->id);
        $this->assertSame('paid', $b->fresh()->status);
        $this->assertSame('Aktif', $b->fresh()->rental());
        $this->post('/pesanan/'.$b->id, ['action' => 'pay', 'method' => 'QRIS'])->assertSessionHasErrors();
        $this->assertEquals(1, $this->owner->alerts()->count());
        $this->get('/pesanan')->assertOk()->assertSee('Lunas');
        $this->get('/pesanan/'.$b->id)->assertOk()->assertSee('Cetak bukti pembayaran');
        $this->get('/notifikasi')->assertOk()->assertSee('Lunas');
        $this->actingAs($this->owner)->get('/kelola/transaksi')->assertOk()->assertSee('1.453.500');
        $this->actingAs($this->admin)->get('/kelola/transaksi?csv=1')->assertDownload('koslink-transaksi.csv');
        $this->travel(3)->months();
        $this->assertTrue(Room::available()->whereKey($this->room)->exists());
    }

    public function test_cancellation_expiry_and_ownership(): void
    {
        $this->actingAs($this->student)->post('/pesanan', $this->order)->assertSessionHasNoErrors();
        $b = Booking::firstOrFail();
        $other = User::create(['name' => 'Adi', 'email' => 'adi@example.test', 'role' => 'student', 'password' => 'TestPassword']);
        $this->actingAs($other)->get('/pesanan/'.$b->id)->assertForbidden();
        $this->post('/pesanan/'.$b->id, ['action' => 'pay', 'method' => 'QRIS'])->assertForbidden();
        $this->actingAs($this->student)->post('/pesanan/'.$b->id, ['action' => 'cancel'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $b->fresh()->status);
        $this->post('/pesanan', $this->order)->assertSessionHasNoErrors();
        $second = Booking::latest('id')->firstOrFail();
        $this->travel(61)->minutes();
        $this->assertTrue(Room::available()->whereKey($this->room)->exists());
        $this->post('/pesanan/'.$second->id, ['action' => 'pay', 'method' => 'QRIS'])->assertSessionHasErrors();
        $this->artisan('koslink:sync')->assertSuccessful();
        $this->assertSame('expired', $second->fresh()->status);
    }

    public function test_property_review_and_room_changes(): void
    {
        $property = $this->kos;
        $data = $property->only('area', 'address', 'type', 'description', 'distance') + ['name' => 'Kos Baru', 'facilities' => Facility::limit(2)->pluck('id')->all()];
        $this->actingAs($this->owner)->post('/kelola/kos/'.$this->kos->id, $data)->assertSessionHasNoErrors();
        $this->assertSame('Kos Griya Ayu', $property->fresh()->name);
        $this->get('/kelola/kos/'.$this->kos->id)->assertSee('Kos Baru');
        $this->post('/admin/verifikasi/'.$this->kos->id, ['status' => 'approved'])->assertForbidden();
        $this->actingAs($this->admin)->post('/admin/verifikasi/'.$this->kos->id, ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame('Kos Baru', $property->fresh()->name);
        $this->assertSame(2, $property->fresh()->facilities->count());
        $this->actingAs($this->owner)->post('/kelola/kos/'.$this->kos->id.'/kamar', ['name' => 'C01', 'size' => '3x4', 'price' => 650000, 'enabled' => 1])->assertSessionHasNoErrors();
        $room = Room::whereName('C01')->firstOrFail();
        $this->post('/kelola/kos/'.$this->kos->id.'/kamar/'.$room->id, ['name' => 'C01', 'size' => '3x4', 'price' => 690000])->assertSessionHasNoErrors();
        $this->assertFalse((bool) $room->fresh()->enabled);
        $this->delete('/kelola/kos/'.$this->kos->id.'/kamar/'.$room->id)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
    }

    public function test_new_property_upload_approval_and_removal(): void
    {
        $photo = UploadedFile::fake()->image('room.jpg', 280, 190);
        $data = ['name' => 'Kos Seroja', 'area' => 'Gonilan', 'address' => 'Jalan Seroja', 'type' => 'Putri',
            'distance' => 800, 'description' => 'Kos dengan teras.', 'image' => $photo];
        $this->actingAs($this->owner)->post('/kelola/kos/baru', $data)->assertSessionHasNoErrors();
        $property = Property::whereName('Kos Seroja')->firstOrFail();
        try {
            $this->assertFileExists(public_path($property->image));
            $this->get('/kos/'.$property->id)->assertNotFound();
            $this->actingAs($this->admin)->post('/admin/verifikasi/'.$property->id, ['status' => 'approved'])->assertSessionHasNoErrors();
            $this->get('/kos/'.$property->id)->assertOk();
            $this->delete('/kelola/kos/'.$property->id)->assertSessionHasNoErrors();
            $this->assertDatabaseMissing('properties', ['id' => $property->id]);
        } finally {
            if (is_file(public_path($property->image))) {
                unlink(public_path($property->image));
            }
        }
    }

    public function test_room_is_released_after_failed_payment(): void
    {
        $this->actingAs($this->student)->post('/pesanan', $this->order)->assertSessionHasNoErrors();
        $b = Booking::firstOrFail();
        $this->post('/pesanan/'.$b->id, ['action' => 'fail', 'method' => 'QRIS'])->assertSessionHasNoErrors();
        $this->assertSame('failed', $b->fresh()->status);
        $this->assertTrue(Room::available()->whereKey($this->room)->exists());
    }

    public function test_sandbox_checks_order_amount_and_status(): void
    {
        config(['koslink.gateway' => 'midtrans', 'koslink.server_key' => 'fake']);
        $this->actingAs($this->student)->post('/pesanan', $this->order);
        $b = Booking::firstOrFail();
        $url = 'https://app.sandbox.midtrans.com/snap/v2/vtweb/demo';
        $settled = ['order_id' => $b->code, 'transaction_status' => 'settlement', 'payment_type' => 'qris'];
        Http::preventStrayRequests();
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['redirect_url' => $url], 201),
            'api.sandbox.midtrans.com/*' => Http::sequence()->push($settled + ['gross_amount' => 1])->push($settled + ['gross_amount' => $b->total.'.00'])]);
        $this->post('/pesanan/'.$b->id, ['action' => 'pay'])->assertRedirect($url);
        $this->post('/pesanan/'.$b->id, ['action' => 'check']);
        $this->assertSame('pending', $b->fresh()->status);
        $this->post('/pesanan/'.$b->id,['action' => 'check']);
        $this->assertSame('paid',$b->fresh()->status);
        $this->assertFalse(app(Payments::class)->synchronize($b->fresh()));
    }
}
