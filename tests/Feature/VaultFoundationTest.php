<?php

namespace Tests\Feature;

use App\Contracts\Storage\FileStorageInterface;
use App\Enums\ActivityAction;
use App\Enums\CredentialType;
use App\Enums\EntryType;
use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\Credential;
use App\Models\Entry;
use App\Models\Partner;
use App\Models\Space;
use App\Models\User;
use App\Services\ActivityLoggerService;
use App\Services\Storage\Adapters\S3FileStorageAdapter;
use App\Services\Storage\FileStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VaultFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_space_seeder_creates_five_default_spaces_and_supports_soft_deletes(): void
    {
        $this->seed();

        $this->assertDatabaseCount('spaces', 5);
        $this->assertDatabaseHas('users', ['email' => 'ahammedimtiaze78@gmail.com']);

        $stynero = Space::where('slug', 'stynero')->firstOrFail();
        $this->assertTrue($stynero->is_active);

        $stynero->delete();
        $this->assertSoftDeleted('spaces', ['id' => $stynero->id]);
    }

    public function test_partner_encrypts_nid_and_hides_it_from_serialization(): void
    {
        $space = Space::create(['name' => 'Test Space', 'color_code' => '#6366F1']);

        $partner = Partner::create([
            'space_id' => $space->id,
            'name' => 'Jane Doe',
            'role' => 'Co-Founder',
            'nid_or_voter_id' => '19901234567890123',
            'social_links' => ['linkedin' => 'https://linkedin.com/in/janedoe'],
        ]);

        $rawNid = DB::table('partners')->where('id', $partner->id)->value('nid_or_voter_id');
        $this->assertNotSame('19901234567890123', $rawNid);

        $fresh = $partner->fresh();
        $this->assertSame('19901234567890123', $fresh->nid_or_voter_id);
        $this->assertArrayNotHasKey('nid_or_voter_id', $fresh->toArray());
        $this->assertSame('https://linkedin.com/in/janedoe', $fresh->social_links['linkedin']);
    }

    public function test_credential_encrypts_secrets_and_links_to_space_and_entry(): void
    {
        $space = Space::create(['name' => 'ISSL', 'color_code' => '#10B981']);
        $entry = Entry::create([
            'space_id' => $space->id,
            'title' => 'Production Server',
            'type' => EntryType::Project,
            'metadata' => ['provider' => 'Hostinger'],
        ]);

        $credential = Credential::create([
            'space_id' => $space->id,
            'entry_id' => $entry->id,
            'label' => 'MySQL Prod',
            'credential_type' => CredentialType::Database,
            'host_or_url' => '127.0.0.1',
            'database_name' => 'vault_db',
            'username' => 'vault_user',
            'password' => 'super-secret-pass',
            'extra_data' => ['port' => 3306, 'ssl' => true],
        ]);

        $rawRow = DB::table('credentials')->where('id', $credential->id)->first();
        $this->assertNotSame('vault_user', $rawRow->username);
        $this->assertNotSame('super-secret-pass', $rawRow->password);
        $this->assertNotSame(json_encode(['port' => 3306, 'ssl' => true]), $rawRow->extra_data);

        $fresh = $credential->fresh();
        $this->assertSame('vault_user', $fresh->username);
        $this->assertSame('super-secret-pass', $fresh->password);
        $this->assertSame(['port' => 3306, 'ssl' => true], $fresh->extra_data);
        $this->assertArrayNotHasKey('password', $fresh->toArray());
        $this->assertTrue($fresh->entry->is($entry));
        $this->assertTrue($fresh->space->is($space));
    }

    public function test_polymorphic_attachments_work_across_models(): void
    {
        $space = Space::create(['name' => 'Courses', 'color_code' => '#F59E0B']);
        $entry = Entry::create([
            'space_id' => $space->id,
            'title' => 'Laravel Architecture',
            'type' => EntryType::Course,
        ]);

        $attachment = $entry->attachments()->create([
            'disk' => 'public',
            'path' => 'attachments/cert.pdf',
            'original_name' => 'cert.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'category' => 'certificate',
        ]);

        $this->assertInstanceOf(Attachment::class, $attachment);
        $this->assertTrue($attachment->attachable->is($entry));
        $this->assertCount(1, $entry->attachments);
    }

    public function test_file_storage_service_stores_deletes_and_switches_adapters_via_config(): void
    {
        Storage::fake('public');

        /** @var FileStorageInterface $storage */
        $storage = app(FileStorageInterface::class);
        $this->assertInstanceOf(FileStorageService::class, $storage);

        $file = UploadedFile::fake()->create('nid.pdf', 120, 'application/pdf');
        $stored = $storage->store($file, 'partners/1');

        $this->assertSame('public', $stored->disk);
        $this->assertTrue($storage->exists($stored->path));
        $this->assertTrue($storage->delete($stored->path));
        $this->assertFalse($storage->exists($stored->path));

        config(['filesystems.vault_disk' => 's3']);
        $s3Service = FileStorageService::makeFromConfig();
        $reflection = new \ReflectionProperty($s3Service, 'adapter');
        $this->assertInstanceOf(S3FileStorageAdapter::class, $reflection->getValue($s3Service));
    }

    public function test_activity_logger_records_credential_view(): void
    {
        $user = User::factory()->create();
        $space = Space::create(['name' => 'Merits Eye', 'color_code' => '#06B6D4']);
        $credential = Credential::create([
            'space_id' => $space->id,
            'label' => 'cPanel',
            'credential_type' => CredentialType::Hosting,
            'username' => 'cpuser',
            'password' => 'cppass',
        ]);

        $logger = app(ActivityLoggerService::class);
        $log = $logger->log(ActivityAction::ViewedCredential, $credential, userId: $user->id);

        $this->assertInstanceOf(ActivityLog::class, $log);
        $this->assertSame(ActivityAction::ViewedCredential, $log->action);
        $this->assertSame($space->id, $log->space_id);
        $this->assertTrue($log->subject->is($credential));
    }
}
