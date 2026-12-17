<?php

namespace App\Console\Commands;

use App\Models\Division;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ImportUsersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:users {file=users.csv : Path ke file CSV daftar akun}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import akun pengguna dari file CSV ke database secara idempoten';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $fileArg = $this->argument('file');
        $filePath = $this->resolveFilePath($fileArg);

        if ($filePath === null) {
            $this->error("File CSV tidak ditemukan: {$fileArg}");
            return self::FAILURE;
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            $this->error("Gagal membuka file CSV: {$filePath}");
            return self::FAILURE;
        }

        try {
            $header = fgetcsv($handle);
            if ($header === false || empty($header)) {
                $this->error('File CSV kosong atau tidak memiliki header.');
                return self::FAILURE;
            }

            // Hapus UTF-8 BOM jika ada dan normalkan nama kolom
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            $columns = array_map(fn ($col) => strtolower(trim((string) $col)), $header);

            if (!in_array('username', $columns, true) || !in_array('password', $columns, true)) {
                $this->error('Header CSV wajib memiliki minimal kolom username dan password.');
                return self::FAILURE;
            }

            $createdCount = 0;
            $updatedCount = 0;
            $skippedCount = 0;
            $lineNumber = 1;

            while (($row = fgetcsv($handle)) !== false) {
                $lineNumber++;

                // Lewati baris kosong
                if ($row === [null] || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $data = $this->mapRowToAssoc($columns, $row);
                $username = trim((string) ($data['username'] ?? ''));
                $password = (string) ($data['password'] ?? '');
                $role = strtolower(trim((string) ($data['role'] ?? 'user')));

                if ($username === '' || trim($password) === '') {
                    $this->warn("Baris {$lineNumber} dilewati: username atau password kosong.");
                    $skippedCount++;
                    continue;
                }

                if (!in_array($role, ['admin', 'user'], true)) {
                    $this->warn("Baris {$lineNumber} dilewati: role '{$role}' tidak valid (harus admin/user).");
                    $skippedCount++;
                    continue;
                }

                $divisionId = $this->resolveDivisionId($data);

                $user = User::updateOrCreate(
                    ['username' => $username],
                    [
                        'password' => Hash::make($password),
                        'role' => $role,
                        'division_id' => $divisionId,
                        'is_default_password' => true,
                    ]
                );

                if ($user->wasRecentlyCreated) {
                    $createdCount++;
                } else {
                    $updatedCount++;
                }
            }

            $totalImported = $createdCount + $updatedCount;
            $this->info("Import selesai dari {$filePath}: {$totalImported} akun berhasil diimpor ({$createdCount} baru, {$updatedCount} diperbarui, {$skippedCount} dilewati).");

            return self::SUCCESS;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Cari path file CSV secara langsung atau relatif terhadap base_path().
     */
    private function resolveFilePath(string $fileArg): ?string
    {
        if (is_file($fileArg)) {
            return $fileArg;
        }

        $baseCandidate = base_path($fileArg);
        if (is_file($baseCandidate)) {
            return $baseCandidate;
        }

        return null;
    }

    /**
     * Petakan satu baris CSV menjadi array asosiatif sesuai header.
     */
    private function mapRowToAssoc(array $columns, array $row): array
    {
        $assoc = [];
        foreach ($columns as $index => $colName) {
            if ($colName === '') {
                continue;
            }
            $assoc[$colName] = $row[$index] ?? null;
        }

        return $assoc;
    }

    /**
     * Tentukan division_id dari kolom 'division' (nama teks) atau 'division_id'.
     */
    private function resolveDivisionId(array $data): ?int
    {
        if (array_key_exists('division', $data) && trim((string) $data['division']) !== '') {
            $divisionName = trim((string) $data['division']);
            $division = Division::firstOrCreate(['name' => $divisionName]);
            return $division->id;
        }

        if (array_key_exists('division_id', $data) && trim((string) $data['division_id']) !== '') {
            $rawDivisionId = trim((string) $data['division_id']);
            if (ctype_digit($rawDivisionId)) {
                return Division::find((int) $rawDivisionId)?->id;
            }
            $division = Division::firstOrCreate(['name' => $rawDivisionId]);
            return $division->id;
        }

        return null;
    }
}
