<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Hak akses data medis: resepsionis hanya data administratif, dokter hanya pasien yang
 * ia tangani sendiri, dan setiap akses tercatat di medical_access_logs.
 */
class MedicalRecordAccessTest extends TestCase
{
    use RefreshDatabase;

    private const DIAGNOSIS = 'Karies profunda gigi 36';
    private const PRESCRIPTION = 'Amoxicillin 500mg';

    private int $patientId;
    private User $receptionist;
    private User $doctorA;
    private User $doctorB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->receptionist = $this->makeUser('resepsionis@example.test', 'receptionist');
        $this->doctorA = $this->makeUser('dokter-a@example.test', 'doctor');
        $this->doctorB = $this->makeUser('dokter-b@example.test', 'doctor');

        $specId = DB::table('specializations')->insertGetId([
            'unit' => 'dental', 'name' => 'Dental Test',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $doctorAId = $this->makeDoctor($this->doctorA, $specId, 'LIC-A');
        $this->makeDoctor($this->doctorB, $specId, 'LIC-B');

        $this->patientId = DB::table('patients')->insertGetId([
            'user_id' => null,
            'full_name' => 'Pasien Rahasia',
            'phone' => '081234567890',
            'medical_record_no' => 'RM-TEST-1',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // Pasien ini hanya pernah ditangani dokter A.
        $appointmentId = DB::table('appointments')->insertGetId([
            'booking_code' => 'LSS-20260101-TESTCODE',
            'patient_id' => $this->patientId,
            'doctor_id' => $doctorAId,
            'treatment_id' => null,
            'appointment_date' => now()->subDay()->toDateString(),
            'slot_start_time' => '09:00:00',
            'slot_end_time' => '09:30:00',
            'queue_number' => 1,
            'status' => 'completed',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('consultation_notes')->insert([
            'appointment_id' => $appointmentId,
            'doctor_id' => $doctorAId,
            'diagnosis_summary' => self::DIAGNOSIS,
            'prescription_note' => self::PRESCRIPTION,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function makeUser(string $email, string $role): User
    {
        return User::create([
            'name' => $email,
            'email' => $email,
            'phone' => null,
            'password_hash' => bcrypt('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeDoctor(User $user, int $specId, string $license): int
    {
        return DB::table('doctors')->insertGetId([
            'user_id' => $user->id,
            'specialization_id' => $specId,
            'license_number' => $license,
            'consultation_fee' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_receptionist_history_has_no_medical_data(): void
    {
        $response = $this->actingAs($this->receptionist)
            ->getJson(route('api.patient.history', $this->patientId));

        $response->assertOk()
            ->assertJsonPath('scope', 'administrative')
            ->assertJsonMissingPath('history.0.consultation_note');

        $this->assertStringNotContainsString(self::DIAGNOSIS, $response->getContent());
        $this->assertStringNotContainsString(self::PRESCRIPTION, $response->getContent());
    }

    public function test_receptionist_profile_page_hides_diagnosis_and_prescription(): void
    {
        $this->actingAs($this->receptionist)
            ->get(route('patients.show', $this->patientId))
            ->assertOk()
            ->assertSee('Pasien Rahasia')
            ->assertDontSee(self::DIAGNOSIS)
            ->assertDontSee(self::PRESCRIPTION);
    }

    public function test_treating_doctor_can_see_medical_data(): void
    {
        $this->actingAs($this->doctorA)
            ->getJson(route('api.patient.history', $this->patientId))
            ->assertOk()
            ->assertJsonPath('scope', 'medical')
            ->assertJsonPath('history.0.consultation_note.diagnosis_summary', self::DIAGNOSIS);

        $this->actingAs($this->doctorA)
            ->get(route('patients.show', $this->patientId))
            ->assertOk()
            ->assertSee(self::DIAGNOSIS);
    }

    public function test_other_doctor_cannot_open_patient_they_never_treated(): void
    {
        $this->actingAs($this->doctorB)
            ->getJson(route('api.patient.history', $this->patientId))
            ->assertForbidden();

        $this->actingAs($this->doctorB)
            ->get(route('patients.show', $this->patientId))
            ->assertForbidden();

        $this->assertDatabaseHas('medical_access_logs', [
            'user_id' => $this->doctorB->id,
            'patient_id' => $this->patientId,
            'granted' => 0,
        ]);
    }

    public function test_every_access_is_written_to_the_audit_log(): void
    {
        $this->actingAs($this->receptionist)
            ->getJson(route('api.patient.history', $this->patientId))
            ->assertOk();

        $this->actingAs($this->doctorA)
            ->get(route('patients.show', $this->patientId))
            ->assertOk();

        $this->assertDatabaseHas('medical_access_logs', [
            'user_id' => $this->receptionist->id,
            'patient_id' => $this->patientId,
            'action' => 'view_history',
            'scope' => 'administrative',
            'granted' => 1,
        ]);

        $this->assertDatabaseHas('medical_access_logs', [
            'user_id' => $this->doctorA->id,
            'patient_id' => $this->patientId,
            'action' => 'view_profile',
            'scope' => 'medical',
            'granted' => 1,
        ]);
    }

    public function test_doctor_cannot_use_receptionist_reminder_page(): void
    {
        $appointmentId = DB::table('appointments')->value('id');

        $this->actingAs($this->doctorA)
            ->get(route('appointments.reminder', $appointmentId))
            ->assertForbidden();
    }
}
