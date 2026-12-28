<?php
// ============================================================
//  app/helpers/OrderState.php — state machine status pesanan
//
//  Satu-satunya sumber aturan "status X boleh pindah ke Y oleh siapa".
//  Controller tidak lagi menulis kolom status sendiri-sendiri:
//
//      pending ─confirm_payment▶ confirmed ─start_work▶ in_progress ─send_to_client▶ client_review ─complete▶ completed
//      in_progress   ─request_revision (manager)▶ revision ─start_work▶ in_progress
//      client_review ─client_revision (klien)▶    revision
//      (semua status kecuali completed/cancelled) ─cancel▶ cancelled
//
//  completed & cancelled adalah status akhir. Setiap perpindahan ditulis
//  dengan penjaga "WHERE status = <status asal>", jadi dua orang yang
//  menyimpan bersamaan tidak bisa saling menimpa diam-diam.
// ============================================================

final class OrderState
{
    /** event => [status asal yang sah, status tujuan, role yang boleh memicu] */
    public const EVENTS = [
        'confirm_payment'  => [['pending'],                                    'confirmed',   ['finance', 'admin', 'owner']],
        'start_work'       => [['confirmed', 'revision'],                      'in_progress', ['designer', 'manager', 'admin', 'owner']],
        'request_revision' => [['in_progress'],                                'revision',    ['manager', 'admin', 'owner']],
        'send_to_client'   => [['in_progress'],                                'client_review', ['manager', 'admin', 'owner']],
        // Klien menyetujui; staf boleh menyelesaikan bila persetujuan klien datang lewat WhatsApp.
        'complete'         => [['client_review'],                              'completed',   ['client', 'manager', 'admin', 'owner']],
        'client_revision'  => [['client_review'],                              'revision',    ['client']],
        'cancel'           => [['pending', 'confirmed', 'in_progress', 'revision', 'client_review'], 'cancelled', ['manager', 'admin', 'owner']],
    ];

    /**
     * Event yang boleh dipilih lewat dropdown status di form edit.
     * Pembayaran hanya dikonfirmasi lewat halaman finance; manager menyelesaikan
     * pesanan lewat tombol Setujui setelah meninjau hasil, bukan dropdown.
     */
    private const FORM_EVENTS = [
        'manager' => ['start_work', 'request_revision', 'cancel'],
        'admin'   => ['start_work', 'request_revision', 'send_to_client', 'complete', 'cancel'],
        'owner'   => ['start_work', 'request_revision', 'send_to_client', 'complete', 'cancel'],
    ];

    /** Event yang memindahkan $from ke $to, atau null bila tidak ada jalurnya. */
    public static function eventFor(string $from, string $to): ?string
    {
        foreach (self::EVENTS as $event => [$sources, $target]) {
            if ($target === $to && in_array($from, $sources, true)) {
                return $event;
            }
        }
        return null;
    }

    public static function allows(string $event, string $from, string $role): bool
    {
        [$sources, , $roles] = self::EVENTS[$event] ?? [[], null, []];
        return in_array($from, $sources, true) && in_array($role, $roles, true);
    }

    /** Semua status tujuan yang secara aturan bisa dicapai dari $from (tanpa melihat role). */
    public static function nextStates(string $from): array
    {
        $next = [];
        foreach (self::EVENTS as [$sources, $target]) {
            if (in_array($from, $sources, true)) {
                $next[] = $target;
            }
        }
        return $next;
    }

    /** Pilihan dropdown status untuk $role: status sekarang + tujuan yang sah lewat form. */
    public static function formOptions(string $role, string $current): array
    {
        $options = [$current];
        foreach (self::FORM_EVENTS[$role] ?? [] as $event) {
            if (self::allows($event, $current, $role)) {
                $options[] = self::EVENTS[$event][1];
            }
        }
        return $options;
    }

    /** Pesan error bila $role tidak boleh mengubah $from → $to lewat form; null bila sah (atau tidak berubah). */
    public static function formError(string $role, string $from, string $to): ?string
    {
        if ($from === $to) {
            return null;
        }
        if (!in_array($to, ORDER_STATUSES, true)) {
            return 'Status tidak valid.';
        }
        if (in_array($to, self::formOptions($role, $from), true)) {
            return null;
        }

        $fromLabel = ORDER_STATUS_LABELS[$from] ?? $from;
        $toLabel   = ORDER_STATUS_LABELS[$to] ?? $to;
        return match (true) {
            self::nextStates($from) === [] => "Pesanan berstatus \"$fromLabel\" sudah final dan tidak bisa diubah lagi.",
            $to === 'confirmed'            => '"Siap dikerjakan" hanya bisa diatur finance setelah pembayaran dikonfirmasi.',
            $to === 'completed'            => '"Selesai" diberikan setelah klien menyetujui hasil.',
            $to === 'client_review'        => 'Kirim ke klien lewat tombol Setujui setelah hasil ditinjau.',
            default                        => "Status tidak bisa dipindah dari \"$fromLabel\" ke \"$toLabel\".",
        };
    }

    /**
     * Jalankan $event pada pesanan $id secara atomik.
     * Mengembalikan status asal bila berhasil, null bila status pesanan saat ini
     * tidak mengizinkan event tersebut (mis. sudah diubah orang lain duluan).
     */
    public static function apply(PDO $db, int $id, string $event, string $role): ?string
    {
        [$sources, $target, $roles] = self::EVENTS[$event];
        if (!in_array($role, $roles, true)) {
            return null;
        }

        $db->beginTransaction();
        try {
            $row = $db->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
            $row->execute([$id]);
            $from = $row->fetchColumn();

            if ($from === false || !in_array($from, $sources, true)) {
                $db->rollBack();
                return null;
            }

            $db->prepare('UPDATE orders SET status = ?, review_reminded_at = NULL, updated_at = NOW() WHERE id = ?')->execute([$target, $id]);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        logAudit('order', $id, 'status_change', ['event' => $event, 'status' => $target], ['status' => $from]);
        return $from;
    }

    /**
     * Simpan form edit pesanan (kolom lain + status) dengan penjaga konkurensi:
     * hanya tersimpan bila status di DB masih sama dengan yang dilihat pengguna.
     */
    public static function saveForm(PDO $db, int $id, string $expectedStatus, array $columns): bool
    {
        $set = [];
        foreach (array_keys($columns) as $col) {
            $set[] = "$col = :$col";
        }
        if (($columns['status'] ?? $expectedStatus) !== $expectedStatus) {
            $set[] = 'review_reminded_at = NULL';
        }
        $stmt = $db->prepare('UPDATE orders SET ' . implode(', ', $set) . ', updated_at = NOW() WHERE id = :id AND status = :expected');
        $stmt->execute($columns + ['id' => $id, 'expected' => $expectedStatus]);
        if ($stmt->rowCount() === 1) {
            return true;
        }

        // 0 baris bisa berarti "tidak ada yang berubah" atau "status sudah diubah orang lain".
        $now = $db->prepare('SELECT status FROM orders WHERE id = ?');
        $now->execute([$id]);
        return $now->fetchColumn() === $expectedStatus;
    }
}
