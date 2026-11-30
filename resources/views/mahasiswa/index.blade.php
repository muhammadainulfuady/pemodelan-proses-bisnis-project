@extends('layouts.app')
@section('title','Dashboard Mahasiswa')
@section('body')
<x-shell :menu="[['Pengajuan Cuti','#pengajuan']]" section="Pengajuan Cuti" :identity="$mahasiswa->nama" :header-action="''">
<div class="flex flex-wrap items-end justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-[.18em] text-[#0a4d33]">Dashboard mahasiswa</p><h2 class="mt-2 text-2xl font-extrabold text-gray-900">Halo, {{$mahasiswa->nama}}</h2><p class="mt-2 text-sm text-gray-500">Pantau pengajuan cuti dan administrasi akademik Anda.</p></div><div class="flex flex-wrap gap-3"><button type="button" data-reset-pengajuan onclick="resetPengajuan()" class="rounded-xl border border-red-200 bg-white px-4 py-3 text-xs font-semibold text-red-800 hover:bg-red-50">Reset Pengajuan Simulasi</button><button type="button" onclick="document.getElementById('simModal').showModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-3 text-xs font-semibold text-gray-600 hover:border-[#0a4d33]">⚙ Panel Simulasi Data</button></div></div>
<section class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4"><div class="soft rounded-2xl border border-gray-200 bg-white p-6"><p class="text-xs text-gray-400">NIM</p><p class="mt-3 font-bold">{{$mahasiswa->nim}}</p></div><div class="soft rounded-2xl border border-gray-200 bg-white p-6"><p class="text-xs text-gray-400">Program studi</p><p class="mt-3 font-bold">{{$mahasiswa->prodi}}</p></div><div class="soft rounded-2xl border border-gray-200 bg-white p-6"><p class="text-xs text-gray-400">Status akademik</p><span class="mt-3 inline-flex rounded-full px-3 py-1 text-xs font-bold {{$mahasiswa->status_akademik==='cuti'?'bg-amber-50 text-amber-800':'bg-green-50 text-green-800'}}">{{strtoupper($mahasiswa->status_akademik)}}</span></div><div class="soft rounded-2xl border border-gray-200 bg-white p-6"><p class="text-xs text-gray-400">Semester · total SKS</p><p class="mt-3 font-bold">{{$mahasiswa->semester}} · {{$mahasiswa->total_sks}} SKS</p></div></section>
<section id="pengajuan" class="soft rounded-3xl border border-gray-200 bg-white p-6 sm:p-8"><div class="flex flex-wrap items-center justify-between gap-4"><div><h3 class="text-lg font-bold">Pengajuan Cuti</h3><p class="mt-1 text-sm text-gray-500">Ajukan cuti setelah melewati pemeriksaan persyaratan akademik.</p></div>@if($mahasiswa->status_akademik==='aktif' && !$pengajuanAktif && !$riwayat->contains('status','DISETUJUI_CUTI'))<button onclick="document.getElementById('alasanModal').showModal()" class="rounded-xl bg-[#0a4d33] px-5 py-3 text-sm font-semibold text-white hover:bg-[#043622]">+ Ajukan Cuti</button>@endif</div>
@if(session('success'))<p class="mt-5 rounded-xl bg-green-50 p-4 text-sm text-green-800">{{session('success')}}</p>@endif @if($errors->any())<p class="mt-5 rounded-xl bg-red-50 p-4 text-sm text-red-800">{{$errors->first()}}</p>@endif
@if($pengajuanAktif)<div class="mt-7 rounded-2xl border border-amber-200 bg-amber-50/70 p-5"><div class="flex flex-wrap items-center justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-wider text-amber-800">Status pengajuan</p><p class="mt-2 font-bold text-gray-900">{{str_replace('_',' ',$pengajuanAktif->status)}}</p><p class="mt-1 text-sm text-gray-600">Diajukan {{$pengajuanAktif->created_at?->format('d M Y · H:i')}}</p></div>@if(in_array($pengajuanAktif->status,['UPLOAD_BERKAS','REVISI_BERKAS']))<button onclick="document.getElementById('uploadModal').showModal()" class="rounded-xl bg-[#0a4d33] px-5 py-3 text-sm font-semibold text-white">{{ $pengajuanAktif->status==='REVISI_BERKAS'?'Unggah Ulang Berkas':'Unggah Berkas'}}</button>@endif</div>@if($pengajuanAktif->catatan_dpa)<p class="mt-4 rounded-xl bg-white p-4 text-sm text-red-800"><b>Catatan Jurusan:</b> {{$pengajuanAktif->catatan_dpa}}</p>@endif @if($pengajuanAktif->catatan_bakk)<p class="mt-4 rounded-xl bg-white p-4 text-sm text-amber-800"><b>Catatan revisi BAKK:</b> {{$pengajuanAktif->catatan_bakk}}</p>@endif</div>@endif
@if($mahasiswa->status_akademik==='cuti' && !$pengajuanAktif)<div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5"><p class="font-semibold">Anda sedang menjalani cuti.</p><p class="mt-1 text-sm text-gray-600">Ajukan aktif kuliah kembali setelah mengisi KRS.</p><button onclick="document.getElementById('aktifModal').showModal()" class="mt-4 rounded-xl bg-[#0a4d33] px-5 py-3 text-sm font-semibold text-white">Ajukan Aktif Kuliah</button></div>@endif
@foreach($riwayat->whereIn('status',['DISETUJUI_CUTI','SELESAI_AKTIF']) as $item)<div class="mt-5 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-green-200 bg-green-50 p-5"><div><p class="font-semibold text-green-900">{{$item->status==='DISETUJUI_CUTI'?'Sedang Cuti':'Aktif Kuliah'}}</p><p class="mt-1 text-sm text-gray-600">Nomor surat: {{$item->status==='DISETUJUI_CUTI'?$item->nomor_surat_cuti:$item->nomor_surat_aktif}}</p></div><a href="{{route('surat',[$item,$item->status==='DISETUJUI_CUTI'?'cuti':'aktif'])}}" class="rounded-xl bg-[#0a4d33] px-5 py-3 text-sm font-semibold text-white">↓ Download Surat PDF</a></div>@endforeach
</section>
<section class="soft rounded-3xl border border-gray-200 bg-white p-6 sm:p-8"><div class="mb-5"><h3 class="font-bold">Riwayat pengajuan</h3><p class="mt-1 text-sm text-gray-500">Status seluruh pengajuan cuti Anda.</p></div>@forelse($riwayat as $item)<div class="flex flex-wrap items-center justify-between gap-4 border-t border-gray-100 py-4"><div><p class="text-sm font-semibold">{{str_replace('_',' ',$item->status)}}</p><p class="mt-1 text-xs text-gray-400">{{$item->created_at?->format('d M Y · H:i')}} · {{$item->alasan}}</p></div>@if($item->status==='DITOLAK_DPA')<span class="text-sm text-red-800">{{ $item->catatan_dpa ?: 'Pengajuan ditolak.'}}</span>@endif</div>@empty<p class="border-t border-gray-100 py-6 text-sm text-gray-500">Belum ada pengajuan cuti.</p>@endforelse</section>
<dialog id="alasanModal" class="w-[min(92vw,520px)] rounded-3xl p-0 shadow-2xl backdrop:bg-gray-900/40"><form method="dialog" class="p-7"><div class="flex justify-between"><div><h3 class="text-lg font-bold">Ajukan cuti</h3><p class="mt-1 text-sm text-gray-500">Tuliskan alasan yang jelas (minimal 15 karakter).</p></div><button class="text-gray-400">✕</button></div><textarea id="alasan" required minlength="15" maxlength="3000" rows="4" class="mt-6 w-full rounded-xl border border-gray-200 p-4 text-sm outline-none focus:border-[#0a4d33]" placeholder="Ceritakan alasan pengajuan cuti..."></textarea><button type="button" onclick="mulaiCek()" class="mt-5 w-full rounded-xl bg-[#0a4d33] p-3.5 text-sm font-semibold text-white">Periksa & Ajukan</button></form></dialog>
<dialog id="stepModal" class="w-[min(96vw,760px)] rounded-3xl p-0 shadow-2xl backdrop:bg-gray-900/50"><div class="p-7 sm:p-9"><div class="flex items-start justify-between"><div><p class="text-xs font-bold uppercase tracking-widest text-[#0a4d33]" id="stepCaption">Tahap 1</p><h3 class="mt-2 text-xl font-bold" id="stepTitle">Pengecekan syarat akademik</h3></div><button onclick="document.getElementById('stepModal').close()" class="text-gray-400">✕</button></div><div id="stepTrack" class="mt-8 grid grid-cols-5"></div><p id="stepMessage" class="mt-6 min-h-12 text-center text-sm leading-6 text-gray-600">Memeriksa persyaratan satu per satu…</p><button id="stepClose" onclick="document.getElementById('stepModal').close()" class="mt-5 hidden w-full rounded-xl bg-[#0a4d33] p-3 text-sm font-semibold text-white">Tutup</button></div></dialog>
<dialog id="uploadModal" class="w-[min(92vw,560px)] rounded-3xl p-0 shadow-2xl backdrop:bg-gray-900/40"><form id="uploadForm" class="p-7"><div class="flex justify-between"><div><h3 class="font-bold">Berkas pengajuan cuti</h3><p class="mt-1 text-sm text-gray-500">PDF, PNG atau JPG · maksimal 10 MB per berkas.</p></div><button type="button" onclick="document.getElementById('uploadModal').close()">✕</button></div><div class="mt-5 space-y-4">@foreach(['Surat Pernyataan Orang Tua','Scan KTM','KHS / Transkrip'] as $i=>$label)<label class="block rounded-xl border border-gray-200 p-4 text-sm font-medium">{{$label}}<input type="file" name="berkas[{{$i}}]" accept=".pdf,.png,.jpg,.jpeg" class="mt-3 block w-full text-xs" required></label>@endforeach</div><button class="mt-5 w-full rounded-xl bg-[#0a4d33] p-3.5 text-sm font-semibold text-white">Kirim Berkas</button></form></dialog>
<dialog id="aktifModal" class="w-[min(92vw,480px)] rounded-3xl p-0 shadow-2xl backdrop:bg-gray-900/40"><form id="aktifForm" class="space-y-4 p-7"><div><h3 class="font-bold">Ajukan aktif kuliah</h3><p class="mt-1 text-sm text-gray-500">Konfirmasikan nama dan NIM sesuai akun Anda.</p></div><input name="nama" required placeholder="Nama lengkap" class="w-full rounded-xl border border-gray-200 p-3.5 text-sm"><input name="nim" required placeholder="NIM" class="w-full rounded-xl border border-gray-200 p-3.5 text-sm"><button class="w-full rounded-xl bg-[#0a4d33] p-3.5 text-sm font-semibold text-white">Periksa & Ajukan</button></form></dialog>
<dialog id="simModal" class="w-[min(94vw,680px)] rounded-3xl p-0 shadow-2xl backdrop:bg-gray-900/40"><form method="POST" action="{{route('mahasiswa.simulasi')}}" class="p-7"><input type="hidden" name="_token" value="{{csrf_token()}}"><input type="hidden" name="_method" value="PUT"><div class="flex justify-between"><div><h3 class="font-bold">Panel Simulasi Data</h3><p class="mt-1 text-sm text-gray-500">Perubahan langsung tersimpan di database SIAKAD.</p></div><button type="button" onclick="document.getElementById('simModal').close()">✕</button></div><div class="mt-5 grid gap-4 sm:grid-cols-2"><label class="text-xs font-semibold text-gray-600">Nama<input name="nama" value="{{$mahasiswa->nama}}" required class="mt-2 w-full rounded-xl border border-gray-200 p-3 text-sm"></label><label class="text-xs font-semibold text-gray-600">NIM<input name="nim" value="{{$mahasiswa->nim}}" required class="mt-2 w-full rounded-xl border border-gray-200 p-3 text-sm"></label><label class="text-xs font-semibold text-gray-600">Status akademik<select name="status_akademik" class="mt-2 w-full rounded-xl border border-gray-200 p-3 text-sm"><option value="aktif" @selected($mahasiswa->status_akademik==='aktif')>Aktif</option><option value="cuti" @selected($mahasiswa->status_akademik==='cuti')>Cuti</option></select></label>@foreach([['total_sks','Total SKS',$mahasiswa->total_sks],['jumlah_cuti','Jumlah cuti',$mahasiswa->jumlah_cuti]] as [$field,$label,$val])<label class="text-xs font-semibold text-gray-600">{{$label}}<input type="number" min="0" name="{{$field}}" value="{{$val}}" class="mt-2 w-full rounded-xl border border-gray-200 p-3 text-sm"></label>@endforeach @foreach([['is_pelanggaran','Pelanggaran akademik',$mahasiswa->is_pelanggaran],['is_ukt_lunas','UKT lunas',$mahasiswa->is_ukt_lunas],['is_krs_aktif','KRS aktif',$mahasiswa->is_krs_aktif]] as [$field,$label,$val])<label class="flex items-center justify-between rounded-xl border border-gray-200 p-3 text-xs font-semibold">{{$label}}<input type="hidden" name="{{$field}}" value="0"><input type="checkbox" name="{{$field}}" value="1" @checked($val) class="h-4 w-4 accent-[#0a4d33]"></label>@endforeach</div><button class="mt-5 w-full rounded-xl bg-[#0a4d33] p-3.5 text-sm font-semibold text-white">Simpan data simulasi</button></form></dialog>
</x-shell>
@endsection
@push('head')
<style>
    .step-circle{display:flex;width:42px;height:42px;align-items:center;justify-content:center;border:2px solid #d1d5db;border-radius:9999px;background:#fff;color:#9ca3af;transition:background-color .35s,border-color .35s,color .35s,transform .35s}
    .step-circle.completed{border-color:#15803d;background:#15803d;color:#fff;transform:scale(1.04)}
    .step-circle.failed{border-color:#991b1b;background:#fef2f2;color:#991b1b}
    .step-circle.loading{border-color:#b45309;color:#b45309}
    .check-svg{width:22px;height:22px;stroke-dasharray:30;stroke-dashoffset:30;animation:step-check .5s ease forwards}
    @keyframes step-check{to{stroke-dashoffset:0}}
    .step-line{align-self:start;position:relative;height:3px;margin-top:20px;border-radius:999px;background:#e5e7eb;overflow:hidden}
    .step-line.line-done{background:#15803d}
    .step-line.line-active:after{content:'';position:absolute;inset:0;width:38%;border-radius:999px;background:#15803d;animation:line-travel 1.15s ease-in-out infinite}
    @keyframes line-travel{from{transform:translateX(-110%)}to{transform:translateX(280%)}}
    .countdown-ring{position:relative;width:92px;height:92px}
    .countdown-ring svg{width:100%;height:100%;transform:rotate(-90deg)}
    .countdown-track,.countdown-progress{fill:none;stroke-width:7}
    .countdown-track{stroke:#e5e7eb}.countdown-progress{stroke:#0a4d33;stroke-linecap:round;transition:stroke-dashoffset .95s linear}
    .countdown-ring span{position:absolute;inset:0;display:grid;place-items:center;font-size:25px;font-weight:700;color:#043622}
</style>
@endpush
@push('scripts')
<script>
async function resetPengajuan() {
    if (!window.confirm('Hapus riwayat pengajuan simulasi dan berkasnya, lalu kembalikan status mahasiswa ke aktif?')) {
        return;
    }

    const button = document.querySelector('[data-reset-pengajuan]');
    if (button) {
        button.disabled = true;
        button.textContent = 'Mereset pengajuan…';
    }

    try {
        const response = await fetch(@json(route('mahasiswa.reset-pengajuan')), {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Reset pengajuan gagal.');
        }

        toast(result.message || 'Pengajuan simulasi berhasil direset.');
        window.setTimeout(() => window.location.reload(), 600);
    } catch (error) {
        toast(error.message || 'Tidak dapat menghubungi server untuk mereset pengajuan.');
        if (button) {
            button.disabled = false;
            button.textContent = 'Reset Pengajuan Simulasi';
        }
    }
}

async function mulaiCek(){
    const alasan=document.getElementById('alasan').value.trim();
    if(alasan.length<15){toast('Alasan cuti harus berisi minimal 15 karakter.');return}
    document.getElementById('alasanModal').close();
    document.getElementById('stepModal').showModal();
    const closeButton=document.getElementById('stepClose');
    closeButton.classList.add('hidden');
    const wait=ms=>new Promise(resolve=>setTimeout(resolve,ms));
    const akademik=@json($academicChecks);
    const tahap1=akademik.map(check=>check[0]);
    const tahap2=['Tagihan SPP / UKT','Tunggakan Perpustakaan','Tunggakan Laboratorium','Tunggakan Fakultas'];
    const track=document.getElementById('stepTrack');
    const render=(labels,done=-1,failed=-1,loading=-1)=>{
        track.innerHTML=`<div class="col-span-5 grid" style="grid-template-columns:repeat(${labels.length*2-1},minmax(0,1fr))">${labels.map((label,index)=>{
            const state=index===failed?'failed':index<=done?'completed':index===loading?'loading':'pending';
            const icon=state==='completed'?'<svg class="check-svg" viewBox="0 0 24 24" fill="none"><path d="m5 12 4 4 10-10" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>':state==='failed'?'×':state==='loading'?'<span class="spinner"></span>':'○';
            const node=`<div class="relative z-10 flex flex-col items-center"><span class="step-circle ${state}">${icon}</span><span class="mt-3 max-w-28 text-center text-[10px] leading-4 text-gray-500">${label}</span></div>`;
            const cell=`<div style="grid-column:${index*2+1}">${node}</div>`;
            return index===labels.length-1?cell:cell+`<div class="step-line ${index<done?'line-done':index===done&&loading===index+1?'line-active':''}" style="grid-column:${index*2+2};grid-row:1"></div>`;
        }).join('')}</div>`;
        document.getElementById('stepTitle').textContent=labels.length===5?'Pengecekan 5 syarat akademik':'Pengecekan tunggakan';
        document.getElementById('stepCaption').textContent=labels.length===5?'Tahap 1 · Akademik':'Tahap 2 · Administrasi';
    };
    const message=(text,success=false)=>{const el=document.getElementById('stepMessage');el.textContent=text;el.className=`mt-6 min-h-12 text-center text-sm leading-6 ${success?'text-green-800':'text-gray-600'}`};
    const stop=(text)=>{message(text);closeButton.classList.remove('hidden');closeButton.textContent='Tutup';closeButton.onclick=()=>{document.getElementById('stepModal').close();toast(text)}};
    const runStage=async(labels,checks)=>{
        for(let i=0;i<labels.length;i++){
            render(labels,i-1,-1,i);message(`Memeriksa: ${labels[i]}…`);await wait(700);
            if(!checks[i].ok){render(labels,i-1,i);message(checks[i].message||`Persyaratan “${labels[i]}” tidak terpenuhi.`);return i}
            render(labels,i);message(`${labels[i]} lolos.`,true);
            if(i<labels.length-1){render(labels,i,-1,i+1);message(`${labels[i]} lolos.`,true);await wait(5000)}
        }
        return -1;
    };
    const failedAcademic=await runStage(tahap1,akademik.map(([label,ok])=>({label,ok})));
    if(failedAcademic>=0)return stop(`Dilarang Cuti: ${tahap1[failedAcademic]} belum terpenuhi.`);

    message('Tahap 1 selesai. Pengecekan tunggakan dimulai setelah hitung mundur.');
    track.innerHTML='<div class="col-span-5 flex flex-col items-center py-2"><div class="countdown-ring"><svg viewBox="0 0 100 100"><circle class="countdown-track" cx="50" cy="50" r="43"></circle><circle id="countdownProgress" class="countdown-progress" cx="50" cy="50" r="43"></circle></svg><span id="countdownNumber">5</span></div><p class="mt-4 text-xs font-medium text-gray-500">Menuju tahap pengecekan tunggakan</p></div>';
    const circumference=2*Math.PI*43;const progress=document.getElementById('countdownProgress');const number=document.getElementById('countdownNumber');progress.style.strokeDasharray=circumference;progress.style.strokeDashoffset=0;
    for(let second=5;second>0;second--){number.textContent=second;progress.style.strokeDashoffset=circumference*(5-second)/5;await wait(1000)}
    number.textContent='0';progress.style.strokeDashoffset=circumference;

    let response;
    let result;
    try {
        response=await fetch('{{route('mahasiswa.cek-cuti')}}',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({alasan})});
        result=await response.json();
    } catch (error) {
        render(tahap2, -1, 0);
        return stop('Pengecekan tunggakan gagal terhubung ke server. Silakan periksa koneksi dan ajukan ulang.');
    }

    if (!Array.isArray(result.checks)) {
        render(tahap2, -1, result.index ?? 0);
        return stop(result.message || 'Pengecekan tunggakan gagal. Tidak ada pengajuan yang dibuat.');
    }

    const failedIndex=result.checks.findIndex(check=>!check.ok);
    const checksToAnimate=failedIndex>=0?result.checks.slice(0,failedIndex+1):result.checks;
    const labelsToAnimate=failedIndex>=0?tahap2.slice(0,failedIndex+1):tahap2;
    const failedDebt=await runStage(labelsToAnimate,checksToAnimate);
    if(failedDebt>=0)return stop(checksToAnimate[failedDebt].message||`Terdapat tunggakan ${labelsToAnimate[failedDebt]}.`);
    if(!response.ok||!result.ok)return stop(result.message||'Pengecekan gagal. Silakan ajukan kembali.');
    message('Semua syarat dan tunggakan aman. Pengajuan menunggu persetujuan DPA/Jurusan.',true);
    closeButton.classList.remove('hidden');closeButton.textContent='Selesai';closeButton.onclick=()=>location.reload();
}

document.getElementById('uploadForm').addEventListener('submit', async event => {
    event.preventDefault();
    const submitButton = event.currentTarget.querySelector('button[type="submit"], button:not([type])');
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = 'Mengirim berkas…';
    }

    try {
        const response = await fetch(@json($pengajuanAktif ? route('mahasiswa.berkas', $pengajuanAktif) : ''), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                'Accept': 'application/json'
            },
            body: new FormData(event.currentTarget)
        });
        const result = await response.json();
        if (!response.ok) {
            const detail = result.errors ? Object.values(result.errors).flat().join(' ') : result.message;
            toast(detail || 'Berkas gagal dikirim. Periksa format dan ukuran file.');
            return;
        }
        document.getElementById('uploadModal').close();
        toast(result.message || 'Berkas berhasil dikirim ke BAKK.');
        setTimeout(() => location.reload(), 700);
    } catch (error) {
        toast('Tidak dapat menghubungi server. Berkas belum berhasil dikirim.');
    } finally {
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = 'Kirim Berkas';
        }
    }
});

document.getElementById('aktifForm').addEventListener('submit', async event => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    await new Promise(resolve => setTimeout(resolve, 450));
    try {
        const response = await fetch('{{route('mahasiswa.aktif')}}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                'Accept': 'application/json'
            },
            body: new URLSearchParams(form)
        });
        const result = await response.json();
        if (!response.ok) return toast(result.message || 'Pengajuan tidak dapat diproses.');
        toast(result.message);
        setTimeout(() => location.href = result.url, 700);
    } catch (error) {
        toast('Tidak dapat menghubungi server. Silakan coba kembali.');
    }
});
</script>
@endpush