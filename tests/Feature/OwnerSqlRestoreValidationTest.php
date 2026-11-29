<?php

namespace Tests\Feature;

use App\Services\Backup\RestoreService;
use App\Services\Backup\BackupArchiveCipher;
use App\Services\Backup\OffsiteBackupService;
use App\Services\Security\SecurityLogService;
use App\Models\User;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use PDO;
use Tests\TestCase;

class OwnerSqlRestoreValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_offsite_upload_is_rejected_when_disabled(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'offsite-disabled-');
        file_put_contents($file, 'encrypted backup payload');
        Setting::set('offsite_backup_enabled', '0', 'backup');

        try {
            $result = app(OffsiteBackupService::class)->uploadToOffsite($file);

            $this->assertFalse($result['success']);
            $this->assertSame('Offsite backup is disabled in Backup Settings.', $result['message']);
        } finally {
            @unlink($file);
        }
    }

    public function test_scheduled_backup_keeps_new_archive_and_prunes_only_expired_owner_archives(): void
    {
        $originalStorage = storage_path();
        $scratch = sys_get_temp_dir().DIRECTORY_SEPARATOR.'owner-retention-'.bin2hex(random_bytes(8));
        $directory = $scratch.'/app/backups';
        mkdir($directory, 0700, true);

        try {
            $this->app->useStoragePath($scratch);
            Setting::set('backup_retention_days', '30', 'backup');
            Setting::set('offsite_backup_enabled', '1', 'backup');
            Setting::set('offsite_backup_disk', 's3', 'backup');
            $owner = User::factory()->create(['role' => 'owner', 'status' => 'active']);
            $offsite = Storage::fake('s3');
            $expired = $directory.'/somitysoft_database_backup_2026_01_01_030000_abcdef01.sql.enc';
            $recent = $directory.'/somitysoft_database_backup_2026_01_02_030000_abcdef02.sql.enc';
            $unrelated = $directory.'/external.sql';
            foreach ([$expired, $recent, $unrelated] as $path) {
                file_put_contents($path, 'fixture');
            }
            touch($expired, now()->subDays(31)->timestamp);
            touch($unrelated, now()->subDays(31)->timestamp);

            $this->artisan('owner:backup-snapshot')->assertSuccessful();

            $this->assertFileDoesNotExist($expired);
            $this->assertFileExists($recent);
            $this->assertFileExists($unrelated);
            $this->assertCount(2, glob($directory.'/*.sql.enc'));
            $copies = $offsite->allFiles('backups');
            $this->assertCount(1, $copies);
            $this->assertSame(
                hash_file('sha256', $directory.'/'.basename($copies[0])),
                hash('sha256', $offsite->get($copies[0]))
            );
            $this->assertDatabaseHas('security_audit_logs', ['event_type' => 'backup_retention_pruned']);

            $download = $offsite->readStream($copies[0]);
            $sql = tmpfile();
            try {
                app(BackupArchiveCipher::class)->decrypt($download, $sql);
                rewind($sql);
                $restored = new PDO('sqlite::memory:');
                $restored->exec(stream_get_contents($sql));
                $query = $restored->prepare('SELECT email FROM users WHERE id = ?');
                $query->execute([$owner->id]);
                $this->assertSame($owner->email, $query->fetchColumn());
            } finally {
                fclose($download);
                fclose($sql);
            }
        } finally {
            $this->app->useStoragePath($originalStorage);
            foreach (glob($directory.'/*') as $path) {
                unlink($path);
            }
            rmdir($directory);
        }
    }

    public function test_generated_sql_snapshot_restores_owner_data(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'status' => 'active', 'name' => "Owner's \\ backup"]);
        $originalStorage = storage_path();
        $scratch = sys_get_temp_dir().DIRECTORY_SEPARATOR.'owner-restore-'.bin2hex(random_bytes(8));
        $archive = null;

        try {
            $this->app->useStoragePath($scratch);
            $this->actingAs($owner)->post(route('owner.security-backup.trigger'), [
                'backup_type' => 'database',
            ])->assertSessionHas('success');

            $archives = glob($scratch.'/app/backups/*.sql.enc');
            $this->assertCount(1, $archives);
            $archive = $archives[0];
            $restored = new PDO('sqlite::memory:');
            $ciphertext = file_get_contents($archive);
            $this->assertStringNotContainsString('CREATE TABLE', $ciphertext);
            $source = fopen($archive, 'rb');
            $plain = tmpfile();
            try {
                app(BackupArchiveCipher::class)->decrypt($source, $plain);
                rewind($plain);
                $restored->exec(stream_get_contents($plain));
            } finally {
                fclose($source);
                fclose($plain);
            }
            $statement = $restored->prepare('SELECT name FROM users WHERE id = ?');
            $statement->execute([$owner->id]);
            $this->assertSame($owner->name, $statement->fetchColumn());

            $validation = route('owner.security-backup.test-restore', basename($archive));
            $this->post($validation)->assertSessionHas('success');
            $this->artisan('backup:test-restore', ['file' => basename($archive)])->assertSuccessful();
            file_put_contents($archive, 'invalid encrypted archive');
            $this->post($validation)->assertSessionHas('error');
            $this->artisan('backup:test-restore', ['file' => basename($archive)])->assertFailed();
        } finally {
            $this->app->useStoragePath($originalStorage);
            if ($archive !== null) {
                unlink($archive);
            }
            foreach ([$scratch.'/app/backups', $scratch.'/app', $scratch] as $directory) {
                if (is_dir($directory)) {
                    rmdir($directory);
                }
            }
        }
    }

    public function test_stream_archive_round_trips_large_payload_and_reads_legacy_format(): void
    {
        $sql = tmpfile();
        $archive = tmpfile();
        $restored = tmpfile();
        $chunk = str_repeat('SQL fixture data', 16384);

        try {
            for ($i = 0; $i < 40; $i++) {
                fwrite($sql, $chunk);
            }
            rewind($sql);
            $cipher = app(BackupArchiveCipher::class);
            $cipher->encrypt($sql, $archive);
            rewind($archive);
            $cipher->decrypt($archive, $restored);
            $this->assertSame(
                hash_file('sha256', stream_get_meta_data($sql)['uri']),
                hash_file('sha256', stream_get_meta_data($restored)['uri'])
            );

            rewind($archive);
            ftruncate($archive, 0);
            fwrite($archive, Crypt::encryptString('legacy SQL'));
            rewind($archive);
            rewind($restored);
            ftruncate($restored, 0);
            $cipher->decrypt($archive, $restored);
            rewind($restored);
            $this->assertSame('legacy SQL', stream_get_contents($restored));
        } finally {
            fclose($sql);
            fclose($archive);
            fclose($restored);
        }
    }

    public function test_sql_dump_validation_checks_structure_and_expected_checksum(): void
    {
        $file = tmpfile();
        $this->assertIsResource($file);

        try {
            $sql = "-- SomitySoft SaaS\nCREATE TABLE sample (id INTEGER);\n"
                .str_repeat("INSERT INTO sample VALUES (1);\n", 6)
                ."-- Dump completed\n";
            fwrite($file, $sql);
            fflush($file);
            $path = stream_get_meta_data($file)['uri'];

            $this->mock(SecurityLogService::class, function ($audit): void {
                $audit->shouldReceive('logRestoreTestEvent')->withArgs(fn ($name, $passed) => $passed === true)->once();
                $audit->shouldReceive('logRestoreTestEvent')->withArgs(fn ($name, $passed) => $passed === false)->once();
            });

            $service = app(RestoreService::class);
            $valid = $service->testRestore($path, hash('sha256', $sql));
            $this->assertTrue($valid['passed']);
            $this->assertSame(['sample'], $valid['tables']);
            $this->assertSame(6, $valid['insert_statements']);

            $invalid = $service->testRestore($path, hash('sha256', $sql.'changed'));
            $this->assertFalse($invalid['passed']);
            $this->assertSame(['Backup checksum verification failed.'], $invalid['errors']);
        } finally {
            fclose($file);
        }
    }
}
