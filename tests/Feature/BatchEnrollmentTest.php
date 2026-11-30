<?php

namespace Tests\Feature;

use App\Models\BatchEnrollment;
use App\Models\BatchTa;
use App\Models\MahasiswaProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(bool $isTa = true): User
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);

        MahasiswaProfile::create([
            'user_id' => $user->id,
            'nim' => '11S26001',
            'prodi' => 'S1 Informatika',
            'angkatan' => 2023,
            'is_ta' => $isTa,
        ]);

        return $user;
    }

    private function createBatch(string $name, ?string $key): BatchTa
    {
        return BatchTa::create([
            'nama' => $name,
            'tahun_ajaran' => '2026/2027',
            'enroll_key' => $key,
        ]);
    }

    public function test_dashboard_lists_open_and_joined_rooms_separately(): void
    {
        $student = $this->createStudent();
        $openRoom = $this->createBatch('TA Terbuka', 'TA2627-OPEN');
        $joinedRoom = $this->createBatch('TA Diikuti', 'TA2627-JOIN');
        $this->createBatch('TA Arsip', null);

        BatchEnrollment::create([
            'batch_ta_id' => $joinedRoom->id,
            'mahasiswa_id' => $student->mahasiswaProfile->id,
        ]);

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ruang yang Anda ikuti')
            ->assertSee('TA Diikuti')
            ->assertSee('Ruang yang dibuka')
            ->assertSee('TA Terbuka')
            ->assertDontSee('TA Arsip');
    }

    public function test_student_can_enroll_with_matching_key_and_dashboard_shows_room_as_joined(): void
    {
        $student = $this->createStudent();
        $batch = $this->createBatch('TA Periode Ini', 'TA2627-VALID');

        $this->actingAs($student)
            ->get(route('batch.enroll.form', $batch))
            ->assertOk()
            ->assertSee('Enrollment key')
            ->assertSee(route('batch.enroll', $batch));

        $this->post(route('batch.enroll', $batch), [
            'enroll_key' => 'TA2627-VALID',
        ])->assertRedirect(route('batch.enroll.form', $batch))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('batch_enrollments', [
            'batch_ta_id' => $batch->id,
            'mahasiswa_id' => $student->mahasiswaProfile->id,
        ]);
        $this->assertSame(1, BatchEnrollment::where('batch_ta_id', $batch->id)->count());

        $this->actingAs($student)
            ->post(route('batch.enroll', $batch), [
                'enroll_key' => 'TA2627-VALID',
            ])
            ->assertRedirect(route('batch.enroll.form', $batch))
            ->assertSessionHas('success');

        $this->assertSame(1, BatchEnrollment::where('batch_ta_id', $batch->id)->count());

        $this->actingAs($student)
            ->get(route('batch.enroll.form', $batch))
            ->assertOk()
            ->assertSee('Anda sudah terdaftar di ruang TA ini');

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertSee('Ruang yang Anda ikuti')
            ->assertSee('TA Periode Ini');
    }

    public function test_wrong_key_does_not_enroll_student(): void
    {
        $student = $this->createStudent();
        $batch = $this->createBatch('TA Periode Ini', 'TA2627-VALID');

        $this->actingAs($student)
            ->from(route('batch.enroll.form', $batch))
            ->post(route('batch.enroll', $batch), [
                'enroll_key' => 'TA2627-WRONG',
            ])
            ->assertRedirect(route('batch.enroll.form', $batch))
            ->assertSessionHasErrors('enroll_key');

        $this->assertDatabaseCount('batch_enrollments', 0);
    }

    public function test_closed_room_cannot_be_opened_for_new_enrollment(): void
    {
        $student = $this->createStudent();
        $batch = $this->createBatch('TA Arsip', null);

        $this->actingAs($student)
            ->get(route('batch.enroll.form', $batch))
            ->assertNotFound();

        $this->actingAs($student)
            ->post(route('batch.enroll', $batch), [
                'enroll_key' => 'TA2627-VALID',
            ])
            ->assertSessionHasErrors('enroll_key');

        $this->assertDatabaseCount('batch_enrollments', 0);
    }

    public function test_non_ta_student_is_redirected_out_of_enrollment_flow(): void
    {
        $student = $this->createStudent(false);
        $batch = $this->createBatch('TA Periode Ini', 'TA2627-VALID');

        $this->actingAs($student)
            ->get(route('batch.enroll.form', $batch))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($student)
            ->post(route('batch.enroll', $batch), [
                'enroll_key' => 'TA2627-VALID',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('batch_enrollments', 0);
    }
}
