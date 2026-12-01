<?php

namespace App\Mail;

use App\Models\PengajuanCuti;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SuratAkademikMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public PengajuanCuti $pengajuan,
        public string $jenis,
        private string $pdfBinary,
        private string $filename,
    ) {}

    public function envelope(): Envelope
    {
        $subjek = $this->jenis === 'cuti'
            ? 'Surat Izin Cuti Kuliah — '.$this->pengajuan->nomor_surat_cuti
            : 'Surat Izin Aktif Kuliah — '.$this->pengajuan->nomor_surat_aktif;

        return new Envelope(subject: $subjek);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.surat-akademik',
            with: [
                'pengajuan' => $this->pengajuan,
                'jenis' => $this->jenis,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn (): string => $this->pdfBinary, $this->filename)
                ->withMime('application/pdf'),
        ];
    }
}
