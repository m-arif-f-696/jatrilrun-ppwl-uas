<?php

namespace App\Services\Notification;

use App\Enums\NotificationType;

final class NotificationMessage
{
    /**
     * @return array{title: string, message: string}
     */
    public static function for(NotificationType $type, array $data = []): array
    {
        return match ($type) {
            NotificationType::PAYMENT_SUBMITTED => [
                'title' => 'Bukti pembayaran baru',
                'message' => sprintf('%s mengirim bukti pembayaran untuk event %s pada kategori %s.', $data['runner'], $data['event'], $data['category']),
            ],
            NotificationType::PAYMENT_VERIFIED => [
                'title' => 'Pembayaran diverifikasi',
                'message' => sprintf('Pembayaran Anda untuk %s telah diverifikasi.', $data['event']),
            ],
            NotificationType::PAYMENT_REJECTED => [
                'title' => 'Pembayaran ditolak',
                'message' => sprintf('Pembayaran Anda untuk %s ditolak%s.', $data['event'], ! empty($data['reason']) ? ': '.$data['reason'] : ''),
            ],
            NotificationType::TRANSACTION_EXPIRED => [
                'title' => 'Transaksi kedaluwarsa',
                'message' => sprintf('Transaksi untuk %s telah kedaluwarsa dan tidak dapat diproses.', $data['event']),
            ],
            NotificationType::REFUND_REQUESTED => [
                'title' => 'Pengajuan refund baru',
                'message' => sprintf('%s mengajukan refund untuk %s%s.', $data['runner'], $data['event'], isset($data['amount']) ? ' sebesar '.$data['amount'] : ''),
            ],
            NotificationType::REFUND_APPROVED => [
                'title' => 'Refund disetujui',
                'message' => sprintf('Refund untuk %s disetujui. Dana akan segera diproses.', $data['event']),
            ],
            NotificationType::REFUND_REJECTED => [
                'title' => 'Refund ditolak',
                'message' => sprintf('Refund untuk %s ditolak%s.', $data['event'], ! empty($data['reason']) ? ': '.$data['reason'] : ''),
            ],
            NotificationType::REFUND_TRANSFERRED => [
                'title' => 'Refund telah ditransfer',
                'message' => sprintf('Refund untuk %s telah ditransfer.', $data['event']),
            ],
            NotificationType::CHANGE_REQUEST_APPROVED => [
                'title' => 'Perubahan kategori disetujui',
                'message' => sprintf('Perubahan kategori Anda pada %s telah disetujui.', $data['event']),
            ],
            NotificationType::CHANGE_REQUEST_REJECTED => [
                'title' => 'Perubahan kategori ditolak',
                'message' => sprintf('Perubahan kategori Anda pada %s ditolak%s.', $data['event'], ! empty($data['reason']) ? ': '.$data['reason'] : ''),
            ],
            NotificationType::EVENT_REMINDER => [
                'title' => 'Pengingat event',
                'message' => sprintf('%s dimulai pada %s di %s.%s', $data['event'], $data['start'], $data['location'], ! empty($data['bib']) ? ' Nomor bib Anda: '.$data['bib'].'.' : ''),
            ],
            NotificationType::EVENT_CANCELLED => [
                'title' => 'Event dibatalkan',
                'message' => sprintf('Event %s dibatalkan. Informasi pengembalian dana akan menyusul.', $data['event']),
            ],
        };
    }
}
