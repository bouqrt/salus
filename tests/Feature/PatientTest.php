<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_ownership_and_exclusive_reservation(): void
    {
        [$a,$b] = User::factory()->count(2)->create();
        $doctor = Doctor::create(['name' => 'Rami', 'city' => 'Rabat', 'specialty' => 'Pédiatrie',
            'years_of_experience' => 5, 'consultation_price' => 200, 'available_days' => ['Lundi']]);
        $this->getJson('/api/doctors')->assertUnauthorized();
        $this->actingAs($a)->getJson('/api/doctors/search?city=Safi')->assertJsonCount(0, 'data');
        $date = $this->getJson('/api/doctors/'.$doctor->id.'/slots')->assertOk()->json('data.0');
        $fields = ['doctor_id' => $doctor->id, 'appointment_date' => $date];
        $this->postJson('/api/appointments', array_merge($fields, ['appointment_date' => today()->subDay()->toDateString()]))->assertUnprocessable();
        $id = $this->postJson('/api/appointments', $fields)->assertCreated()->json('data.id');
        $this->actingAs($b)->postJson('/api/appointments', $fields)->assertConflict();
        $this->getJson('/api/appointments/'.$id)->assertNotFound();
        $this->deleteJson('/api/appointments/'.$id)->assertNotFound();
        $this->actingAs($a)->deleteJson('/api/appointments/'.$id)->assertOk();
        $this->assertDatabaseHas('appointments', ['id' => $id, 'status' => 'cancelled', 'active_slot' => null]);
        $this->actingAs($b)->postJson('/api/appointments', $fields)->assertCreated();
    }

    public function test_journal_is_personal(): void
    {
        [$a,$b] = User::factory()->count(2)->create();
        $data = ['name' => 'Fatigue', 'severity' => 'mild', 'date_recorded' => today()->toDateString()];
        $id = $this->actingAs($a)->postJson('/api/symptoms', $data)->assertCreated()->json('data.id');
        $this->actingAs($b)->getJson('/api/symptoms')->assertJsonCount(0, 'data');
        $this->putJson('/api/symptoms/'.$id, $data)->assertNotFound();
        $this->deleteJson('/api/symptoms/'.$id)->assertNotFound();
        $this->actingAs($a)->deleteJson('/api/symptoms/'.$id)->assertOk();
    }

    public function test_token_login_and_revocation(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'invalid'])->assertUnauthorized();
        $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk()->json('token');
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens',0);
    }

    public function test_demo_permits_only_fictional_patient_reads_and_sign_out(): void
    {
        config(['database.connections.demo.database'=>':memory:','salus.demo'=>true]);
        \Illuminate\Support\Facades\DB::setDefaultConnection('demo');
        try {
            $this->artisan('migrate',['--database'=>'demo','--force'=>true])->assertSuccessful();
            $this->seed(\Database\Seeders\DemoSeeder::class);
            $this->post('/demo')->assertRedirect('/');
            $this->getJson('/api/doctors')->assertJsonCount(9,'data');
            $this->getJson('/api/appointments')->assertJsonCount(4,'data');
            $this->getJson('/api/symptoms')->assertJsonCount(3,'data');
            $this->postJson('/api/appointments')->assertForbidden();
            $this->patchJson('/api/me')->assertForbidden();
            $this->postJson('/api/login')->assertForbidden();
            $this->deleteJson('/api/symptoms/1')->assertForbidden();
            $this->getJson('/api/ai/history')->assertNotFound();
        } finally {
            \Illuminate\Support\Facades\DB::setDefaultConnection('sqlite');
        }
    }
}
