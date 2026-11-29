<?php

declare(strict_types=1);

class NotificationService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function sendPortal(int $userId, ?int $pengajuanId, string $judul, string $pesan): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO notifikasi_dan_email (user_id, pengajuan_id, kanal, judul, pesan) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $pengajuanId, 'PORTAL', $judul, $pesan]);
    }

    public function sendSimulatedEmail(int $userId, ?int $pengajuanId, string $emailTujuan, string $judul, string $pesan): void
    {
        $isi = "Kepada: {$emailTujuan}\n\n{$pesan}";
        $stmt = $this->db->prepare(
            'INSERT INTO notifikasi_dan_email (user_id, pengajuan_id, kanal, judul, pesan) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $pengajuanId, 'EMAIL_SIMULASI', $judul, $isi]);
    }

    public function notifyRole(string $role, ?int $pengajuanId, string $judul, string $pesan): void
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE role = ?');
        $stmt->execute([$role]);
        foreach ($stmt->fetchAll() as $row) {
            $this->sendPortal((int) $row['id'], $pengajuanId, $judul, $pesan);
        }
    }

    public function getUnreadCount(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM notifikasi_dan_email WHERE user_id = ? AND kanal = ? AND is_read = 0'
        );
        $stmt->execute([$userId, 'PORTAL']);
        return (int) $stmt->fetchColumn();
    }

    public function getPortalNotifications(int $userId, int $limit = 15): array
    {
        $stmt = $this->db->prepare(
            'SELECT n.*, p.kode_pengajuan
             FROM notifikasi_dan_email n
             LEFT JOIN pengajuan_cuti p ON p.id = n.pengajuan_id
             WHERE n.user_id = ? AND n.kanal = ?
             ORDER BY n.created_at DESC, n.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, 'PORTAL', PDO::PARAM_STR);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function markAllRead(int $userId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE notifikasi_dan_email SET is_read = 1 WHERE user_id = ? AND kanal = ?'
        );
        $stmt->execute([$userId, 'PORTAL']);
    }
}
