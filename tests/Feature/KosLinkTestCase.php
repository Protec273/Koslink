<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class KosLinkTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $student;

    protected User $owner;

    protected User $admin;

    protected array $order;

    protected Property $kos;

    protected Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        config(['koslink.gateway' => 'local']);
        $this->seed();
        $this->student = User::whereRole('student')->firstOrFail();
        $this->owner = User::whereRole('owner')->firstOrFail();
        $this->admin = User::whereRole('admin')->firstOrFail();
        $this->kos = Property::whereName('Kos Griya Ayu')->firstOrFail();
        $this->room = $this->kos->rooms()->whereName('A01')->firstOrFail();
        $this->order = ['room_id' => (string) $this->room->id, 'starts_at' => today()->toDateString(), 'months' => '2'];
    }
}
