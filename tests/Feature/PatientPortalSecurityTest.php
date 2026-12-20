<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PatientPortalSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(
        string $email,
        string $role = 'patient',
        bool $active = true
    ): User {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'phone' => null,
            'password_hash' => bcrypt('password'),
            'role' => $role,
            'is_active' => $active,
        ]);
    }

    private function createPatient(
        User $user,
        string $medicalRecordNo
    ): int {
        return DB::table('patients')->insertGetId([
            'user_id' => $user->id,
            'full_name' => 'Pasien Test',
            'birth_date' => '2000-01-01',
            'gender' => 'male',
            'phone' => '081234567890',
            'medical_record_no' => $medicalRecordNo,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createDoctor(): int
    {
        $doctorUser = $this->createUser(
            'doctor@example.test',
            'doctor'
        );

        $specializationId = DB::table('specializations')
            ->insertGetId([
                'unit' => 'dental',
                'name' => 'Test Dental',
                'description' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        return DB::table('doctors')->insertGetId([
            'user_id' => $doctorUser->id,
            'specialization_id' => $specializationId,
            'license_number' => 'TEST-DOC-001',
            'default_room' => 'Ruang Test',
            'consultation_fee' => 0,
            'bio' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createAppointment(
        int $patientId,
        int $doctorId,
        string $bookingCode,
        string $time,
        int $queueNumber
    ): int {
        $date = now()->addDays(3)->toDateString();

        return DB::table('appointments')->insertGetId([
            'booking_code' => $bookingCode,
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'treatment_id' => null,
            'appointment_date' => $date,
            'slot_start_time' => $time,
            'slot_end_time' => date(
                'H:i:s',
                strtotime($time) + 1800
            ),
            'queue_number' => $queueNumber,
            'room_label' => 'Ruang Test',
            'chief_complaint' => null,
            'status' => 'confirmed',
            'locked_until' => null,
            'checked_in_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createTwoPatients(): array
    {
        $userA = $this->createUser('pasien-a@example.test');
        $userB = $this->createUser('pasien-b@example.test');

        $patientA = $this->createPatient($userA, 'MRN-TEST-001');
        $patientB = $this->createPatient($userB, 'MRN-TEST-002');

        $doctorId = $this->createDoctor();

        $appointmentA = $this->createAppointment(
            $patientA,
            $doctorId,
            'BOOK-OWN-001',
            '09:00:00',
            1
        );

        $appointmentB = $this->createAppointment(
            $patientB,
            $doctorId,
            'BOOK-OTHER-001',
            '10:00:00',
            2
        );

        return [
            $userA,
            $userB,
            $appointmentA,
            $appointmentB,
        ];
    }

    public function test_patient_only_sees_their_own_appointments(): void
    {
        [
            $userA,
            $userB,
            $appointmentA,
            $appointmentB,
        ] = $this->createTwoPatients();

        $response = $this
            ->actingAs($userA)
            ->get(route('patient.home'));

        $response->assertOk();

        $response->assertSee('BOOK-OWN-001');
        $response->assertDontSee('BOOK-OTHER-001');
    }

    public function test_patient_cannot_cancel_another_patients_appointment(): void
    {
        [
            $userA,
            $userB,
            $appointmentA,
            $appointmentB,
        ] = $this->createTwoPatients();

        $response = $this
            ->actingAs($userA)
            ->post(route('patient.cancel', $appointmentB));

        $response->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointmentB,
            'status' => 'confirmed',
        ]);
    }

    public function test_patient_cannot_reschedule_another_patients_appointment(): void
    {
        [
            $userA,
            $userB,
            $appointmentA,
            $appointmentB,
        ] = $this->createTwoPatients();

        $response = $this
            ->actingAs($userA)
            ->post(route('patient.reschedule', $appointmentB), [
                'appointment_date' => now()
                    ->addDays(4)
                    ->toDateString(),
                'slot_start_time' => '11:00',
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointmentB,
            'status' => 'confirmed',
            'slot_start_time' => '10:00:00',
        ]);
    }

    public function test_inactive_patient_cannot_access_portal(): void
    {
        $inactiveUser = $this->createUser(
            'inactive@example.test',
            'patient',
            false
        );

        $response = $this
            ->actingAs($inactiveUser)
            ->get(route('patient.home'));

        $response->assertForbidden();
    }
}
