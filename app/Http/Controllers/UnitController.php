<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\PengajuanCuti;
use App\Models\TunggakanUnit;
use App\Services\CutiWorkflowService;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index()
    {
        $mahasiswaList = Mahasiswa::orderBy('id')->get();
        $tunggakanMap = [];

        foreach ($mahasiswaList as $m) {
            $tunggakanMap[$m->id] = TunggakanUnit::firstOrCreate(
                ['mahasiswa_id' => $m->id],
                ['tunggakan_perpus' => false, 'tunggakan_lab' => false, 'tunggakan_fakultas' => false]
            );
        }

        $pengajuanParalel = PengajuanCuti::with('mahasiswa')
            ->where('status', 'PROSES_PARALEL')
            ->latest()
            ->get();

        return view('unit.index', compact('mahasiswaList', 'tunggakanMap', 'pengajuanParalel'));
    }

    public function toggle(Request $request, CutiWorkflowService $workflow)
    {
        $data = $request->validate([
            'mahasiswa_id' => 'sometimes|integer|exists:mahasiswa,id',
            'field' => 'required|in:tunggakan_perpus,tunggakan_lab,tunggakan_fakultas',
            'value' => 'required|boolean',
        ]);

        $mahasiswaId = (int) ($data['mahasiswa_id'] ?? 1);
        $mahasiswa = Mahasiswa::findOrFail($mahasiswaId);

        $row = TunggakanUnit::query()->firstOrNew(['mahasiswa_id' => $mahasiswa->id]);
        $row->{$data['field']} = (bool) $data['value'];
        $row->save();

        $unitResult = $workflow->tarikStatusUnit($mahasiswa);
        $pengajuanParalel = PengajuanCuti::where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'PROSES_PARALEL')
            ->get();

        foreach ($pengajuanParalel as $pengajuan) {
            if ($pengajuan->unit_status !== $unitResult['status']) {
                $pengajuan->update(['unit_status' => $unitResult['status']]);

                if ($unitResult['status'] === 'selesai') {
                    $workflow->kirimNotifikasi(
                        $mahasiswa,
                        $pengajuan,
                        'Status Tunggakan Unit Diperbarui',
                        'Petugas Perpus/Lab/Fakultas memperbarui status tunggakan di database: seluruh tanggungan telah selesai.',
                        'success',
                    );
                    $workflow->sinkronkanStatusParalel($pengajuan);
                } else {
                    $workflow->kirimNotifikasi(
                        $mahasiswa,
                        $pengajuan,
                        'Tunggakan Unit Tercatat',
                        'Petugas Unit mencatat adanya tunggakan aktif di database Unit.',
                        'warning',
                    );
                }
            }
        }

        return response()->json([
            'message' => 'Status tunggakan berhasil diperbarui.',
            'mahasiswa_id' => $mahasiswa->id,
            'value' => (bool) $row->{$data['field']},
            'unit_status' => $unitResult['status'],
        ]);
    }
}
