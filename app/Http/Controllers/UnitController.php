<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\TunggakanUnit;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index()
    {
        $mahasiswa=Mahasiswa::findOrFail(1);
        $tunggakan=TunggakanUnit::firstOrCreate(['mahasiswa_id'=>$mahasiswa->id],['tunggakan_perpus'=>false,'tunggakan_lab'=>false,'tunggakan_fakultas'=>false]);
        return view('unit.index',compact('mahasiswa','tunggakan'));
    }

    public function toggle(Request $request)
    {
        $data=$request->validate(['field'=>'required|in:tunggakan_perpus,tunggakan_lab,tunggakan_fakultas','value'=>'required|boolean']);
        Mahasiswa::findOrFail(1);
        $row=TunggakanUnit::query()->firstOrNew(['mahasiswa_id'=>1]);
        $row->{$data['field']}=(bool) $data['value'];
        $row->save();
        return response()->json(['message'=>'Status tunggakan berhasil diperbarui.','value'=>(bool)$row->{$data['field']}]);
    }
}