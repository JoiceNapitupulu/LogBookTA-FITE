<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnrollBatchRequest;
use App\Models\BatchEnrollment;
use App\Models\BatchTa;
use App\Models\MahasiswaProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BatchEnrollmentController extends Controller
{
    public function show(Request $request, BatchTa $batchTa): View
    {
        $mahasiswa = $this->mahasiswaProfile($request);
        abort_unless(
            $batchTa->isCompatibleWithProdi($mahasiswa->prodi),
            403,
            "Ruang TA ini khusus untuk program studi {$batchTa->prodi}."
        );

        $isEnrolled = $batchTa->enrollments()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->exists();

        abort_unless($isEnrolled || $batchTa->isBuka(), 404);

        $batchTa->loadMissing('creator');
        $hasTugasAkhir = $request->user()?->tugasAkhir() !== null;

        return view('batch-ta.enroll', compact('batchTa', 'isEnrolled', 'hasTugasAkhir'));
    }

    public function store(EnrollBatchRequest $request, BatchTa $batchTa): RedirectResponse
    {
        $mahasiswa = $this->mahasiswaProfile($request);
        abort_unless(
            $batchTa->isCompatibleWithProdi($mahasiswa->prodi),
            403,
            'Anda hanya dapat mendaftar pada ruang TA sesuai program studi Anda.'
        );

        $validated = $request->validated();

        DB::transaction(function () use ($batchTa, $mahasiswa, $validated): void {
            $lockedBatch = BatchTa::query()->lockForUpdate()->findOrFail($batchTa->id);

            abort_unless(
                $lockedBatch->isCompatibleWithProdi($mahasiswa->prodi),
                403,
                'Anda hanya dapat mendaftar pada ruang TA sesuai program studi Anda.'
            );

            $providedKey = trim($validated['enroll_key']);
            if (
                ! $lockedBatch->isBuka()
                || ! hash_equals((string) $lockedBatch->enroll_key, $providedKey)
            ) {
                throw ValidationException::withMessages([
                    'enroll_key' => 'Enrollment key tidak valid atau pendaftaran telah ditutup.',
                ]);
            }

            $alreadyEnrolled = BatchEnrollment::query()
                ->where('batch_ta_id', $lockedBatch->id)
                ->where('mahasiswa_id', $mahasiswa->id)
                ->lockForUpdate()
                ->exists();

            if ($alreadyEnrolled) {
                throw ValidationException::withMessages([
                    'enroll_key' => 'Anda sudah terdaftar pada ruang TA ini.',
                ]);
            }

            BatchEnrollment::create([
                'batch_ta_id' => $lockedBatch->id,
                'mahasiswa_id' => $mahasiswa->id,
            ]);
        });

        return redirect()
            ->route('batch.enroll.form', $batchTa)
            ->with('success', "Berhasil bergabung ke {$batchTa->nama}.");
    }

    private function mahasiswaProfile(Request $request): MahasiswaProfile
    {
        abort_unless($request->user()?->isMahasiswaTa(), 403);

        $mahasiswa = $request->user()->mahasiswaProfile;
        abort_if(! $mahasiswa, 403);

        return $mahasiswa;
    }
}
