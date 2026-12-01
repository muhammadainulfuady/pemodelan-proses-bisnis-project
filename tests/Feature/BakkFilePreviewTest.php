<?php

namespace Tests\Feature;

use App\Models\BerkasCuti;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Symfony\Component\HttpFoundation\File\File;
use Tests\TestCase;

class BakkFilePreviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('berkas_cuti', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pengajuan_cuti_id');
            $table->string('jenis_berkas');
            $table->string('file_path');
            $table->string('status_verifikasi')->default('menunggu');
            $table->timestamps();
        });
    }

    public function test_bakk_preview_serves_a_public_disk_file_without_a_public_storage_symlink(): void
    {
        $berkas = new BerkasCuti([
            'pengajuan_cuti_id' => 1,
            'jenis_berkas' => 'Scan KTM',
            'file_path' => 'berkas/contoh.png',
            'status_verifikasi' => 'menunggu',
        ]);
        $berkas->save();

        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('exists')->once()->with('berkas/contoh.png')->andReturn(true);
        $disk->shouldReceive('path')->once()->with('berkas/contoh.png')->andReturn(__FILE__);
        Storage::shouldReceive('disk')->once()->with('public')->andReturn($disk);

        $response = $this->get(route('bakk.berkas.preview', ['berkas' => $berkas->id]));

        $response->assertOk();
        $response->assertHeader('Content-Type', (new File(__FILE__))->getMimeType().'; charset=utf-8');
        $response->assertHeader('Content-Disposition', 'inline; filename="BakkFilePreviewTest.php"');
    }

    public function test_bakk_preview_returns_404_when_the_uploaded_file_is_missing(): void
    {
        $berkas = new BerkasCuti([
            'pengajuan_cuti_id' => 1,
            'jenis_berkas' => 'Scan KTM',
            'file_path' => 'berkas/hilang.png',
            'status_verifikasi' => 'menunggu',
        ]);
        $berkas->save();

        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('exists')->once()->with('berkas/hilang.png')->andReturn(false);

        Storage::shouldReceive('disk')->once()->with('public')->andReturn($disk);

        $this->get(route('bakk.berkas.preview', ['berkas' => $berkas->id]))->assertNotFound();
    }
}