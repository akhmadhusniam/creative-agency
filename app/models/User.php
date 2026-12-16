<?php
// ============================================================
//  app/models/User.php
// ============================================================

class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        // Try inserting with new role/department columns first (after migration)
        // Falls back to old columns if migration hasn't been run yet
        try {
            $stmt = $this->db->prepare('
                INSERT INTO users (name, email, password, phone, role, department, verify_token)
                VALUES (:name, :email, :password, :phone, :role, :department, :verify_token)
            ');
            $stmt->execute([
                'name'         => $data['name'],
                'email'        => $data['email'],
                'password'     => $data['password'],
                'phone'        => $data['phone'] ?? null,
                'role'         => $data['role'] ?? 'client',
                'department'   => $data['department'] ?? null,
                'verify_token' => $data['verify_token'] ?? null,
            ]);
        } catch (\PDOException $e) {
            // Fallback: schema migration not run yet - use old column set
            if (strpos($e->getMessage(), 'Unknown column') !== false) {
                $stmt = $this->db->prepare('
                    INSERT INTO users (name, email, password, phone, verify_token)
                    VALUES (:name, :email, :password, :phone, :verify_token)
                ');
                $stmt->execute([
                    'name'         => $data['name'],
                    'email'        => $data['email'],
                    'password'     => $data['password'],
                    'phone'        => $data['phone'] ?? null,
                    'verify_token' => $data['verify_token'] ?? null,
                ]);
            } else {
                throw $e;
            }
        }
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [];
        foreach ($data as $col => $val) {
            $fields[] = "$col = :$col";
            $params[$col] = $val;
        }
        $params['id'] = $id;
        $sql  = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function setResetToken(int $id, string $token, string $expires): void
    {
        $this->update($id, [
            'reset_token'   => $token,
            'reset_expires' => $expires,
        ]);
    }

    public function verifyEmail(string $token): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM users WHERE verify_token = ? AND is_verified = 0'
        );
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        if (!$user) return false;

        return $this->update($user['id'], [
            'is_verified'  => 1,
            'verify_token' => null,
        ]);
    }

    /**
     * Cari user berdasarkan reset_token yang masih berlaku (belum expired).
     */
    public function findByValidResetToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM users WHERE reset_token = ? AND reset_expires IS NOT NULL AND reset_expires > NOW()'
        );
        $stmt->execute([$token]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Set password baru dan bersihkan token reset agar tidak bisa dipakai ulang.
     */
    public function resetPassword(int $id, string $hashedPassword): bool
    {
        return $this->update($id, [
            'password'      => $hashedPassword,
            'is_verified'   => 1, // link reset dikirim ke email ini, jadi kepemilikannya terbukti
            'verify_token'  => null,
            'reset_token'   => null,
            'reset_expires' => null,
            'failed_logins' => 0,
            'locked_until'  => null,
        ]);
    }

    // ========== BATAS PERCOBAAN LOGIN ==========

    public const MAX_FAILED_LOGINS = 5;
    public const LOCK_MINUTES      = 15;

    /** Akun sedang dikunci karena terlalu banyak percobaan gagal? (dibandingkan di DB agar zona waktu konsisten) */
    public function isLocked(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT locked_until > NOW() FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    /** Catat satu kegagalan (password atau kode 2FA); kunci akun saat mencapai batas. */
    public function recordFailedLogin(int $id): void
    {
        // locked_until dihitung dari nilai failed_logins sebelum ditambah.
        $this->db->prepare('
            UPDATE users SET
                locked_until  = IF(failed_logins + 1 >= ?, NOW() + INTERVAL ? MINUTE, locked_until),
                failed_logins = LEAST(failed_logins + 1, 255)
            WHERE id = ?
        ')->execute([self::MAX_FAILED_LOGINS, self::LOCK_MINUTES, $id]);
    }

    public function clearFailedLogins(int $id): void
    {
        $this->update($id, ['failed_logins' => 0, 'locked_until' => null]);
    }

    // ========== ROLE & STAFF MANAGEMENT ==========

    /**
     * Get user dengan role tertentu
     */
    public function findByRole(string $role): array
    {
        $stmt = $this->db->prepare('
            SELECT id, name, email, phone, department, is_active, hire_date
            FROM users
            WHERE role = ? AND is_active = 1
            ORDER BY name
        ');
        $stmt->execute([$role]);
        return $stmt->fetchAll() ?? [];
    }

    /**
     * Update user role
     */
    public function updateRole(int $id, string $role, ?string $department = null): bool
    {
        $data = ['role' => $role];
        if ($department !== null) {
            $data['department'] = $department;
        }
        return $this->update($id, $data);
    }

    /**
     * Deactivate user (suspend)
     */
    public function deactivate(int $id): bool
    {
        return $this->update($id, ['is_active' => 0]);
    }

    /**
     * Activate user (unsuspend)
     */
    public function activate(int $id): bool
    {
        return $this->update($id, ['is_active' => 1]);
    }

    /**
     * Apakah user ada, aktif, dan memiliki role tertentu (mis. designer untuk di-assign order)?
     */
    public function isActiveWithRole(int $id, string $role): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE id = ? AND role = ? AND is_active = 1');
        $stmt->execute([$id, $role]);
        return (bool) $stmt->fetchColumn();
    }

    // ========== TWO-FACTOR AUTHENTICATION (2FA) ==========

    /**
     * Aktifkan 2FA: simpan secret + kode recovery ter-hash.
     */
    public function setTwoFactor(int $id, string $secret, string $recoveryJson): bool
    {
        return $this->update($id, [
            'twofa_secret'   => $secret,
            'twofa_enabled'  => 1,
            'twofa_recovery' => $recoveryJson,
        ]);
    }

    /**
     * Matikan 2FA dan bersihkan data terkait.
     */
    public function clearTwoFactor(int $id): bool
    {
        return $this->update($id, [
            'twofa_secret'   => null,
            'twofa_enabled'  => 0,
            'twofa_recovery' => null,
        ]);
    }

    /**
     * Tandai time-slice TOTP sebagai terpakai. False bila slice ini (atau yang lebih baru)
     * sudah pernah dipakai — kode yang sama tidak bisa dipakai ulang, juga saat dua request bersamaan.
     */
    public function claimTwoFactorSlice(int $id, int $slice): bool
    {
        $stmt = $this->db->prepare('
            UPDATE users SET twofa_last_slice = ?
            WHERE id = ? AND (twofa_last_slice IS NULL OR twofa_last_slice < ?)
        ');
        $stmt->execute([$slice, $id, $slice]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Perbarui daftar kode recovery (setelah satu kode dipakai).
     */
    public function updateRecoveryCodes(int $id, string $recoveryJson): bool
    {
        return $this->update($id, ['twofa_recovery' => $recoveryJson]);
    }

    /**
     * Apakah 2FA aktif untuk user ini?
     */
    public function isTwoFactorEnabled(array $user): bool
    {
        return !empty($user['twofa_enabled']) && !empty($user['twofa_secret']);
    }
}
