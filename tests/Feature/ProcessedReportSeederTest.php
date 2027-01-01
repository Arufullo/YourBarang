<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Handover;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\ProcessedReportSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class ProcessedReportSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeded_workflows_have_consistent_statuses_and_can_be_opened(): void
    {
        $this->freezeTime();
        $this->seed(ProcessedReportSeeder::class);

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('reports', 12);
        $this->assertDatabaseCount('claims', 6);
        $this->assertDatabaseCount('handovers', 4);
        $this->assertDatabaseCount('messages', 12);
        $this->assertSame(4, Report::where('status', Report::ACTIVE)->count());
        $this->assertSame(4, Report::where('status', Report::PENDING)->count());
        $this->assertSame(2, Report::where('status', Report::COMPLETED)->count());
        $this->assertSame(2, Report::where('status', Report::ARCHIVED)->count());
        $this->assertSame(1, Claim::where('status', Claim::PENDING)->count());
        $this->assertSame(1, Claim::where('status', Claim::REJECTED)->whereNotNull('reason')->count());

        $completed = Report::where('kind', Report::FOUND)->where('status', Report::COMPLETED)->sole();
        $claim = Claim::where('found_report_id', $completed->id)->sole();
        $this->assertTrue($claim->latestHandover->isComplete());
        $this->assertSame(Report::COMPLETED, $claim->lostReport->status);
        $this->assertSame([Report::ACTIVE, Report::PENDING, Report::COMPLETED], $completed->history()->reorder('id')->pluck('status')->all());
        $this->assertSame(1, Handover::whereNotNull('finder_confirmed_at')->whereNull('claimant_confirmed_at')->count());
        $this->assertSame(6, Message::whereNull('read_at')->count());
        $this->assertSame(6, DB::table('notifications')->whereNotNull('read_at')->count());

        $admin = User::where('email', 'admin.demo@yourbarang.test')->sole();
        $finder = User::where('email', 'penemu.demo@yourbarang.test')->sole();
        $claimant = User::where('email', 'pencari.demo@yourbarang.test')->sole();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('DemoBarang123!', $admin->password));
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()->assertSee($completed->title);
        $this->actingAs($finder)->get(route('dashboard'))->assertOk()->assertSee('Saran Pasangan');
        $this->actingAs($claimant)->get(route('dashboard'))->assertOk()->assertSee('Terima kasih. Silakan cek perkembangan klaim');
        $this->get(route('claims.show', $claim))->assertOk();
        $this->get(route('reports.found'))->assertOk()->assertSee($completed->title);
        $archived = Report::where('status', Report::ARCHIVED)->firstOrFail();
        $this->actingAs($archived->owner)->get(route('reports.show', $archived))->assertOk()->assertSee('Riwayat Status');
        $this->actingAs($admin)->get(route('reports.show', $archived))->assertNotFound();
        $this->assertSame([Report::ACTIVE, Report::PENDING, Report::COMPLETED, Report::ARCHIVED], $archived->history()->reorder('id')->pluck('status')->all());
    }

    public function test_rerunning_the_seeder_preserves_existing_data_and_does_not_duplicate_records(): void
    {
        $existing = Report::factory()->create(['title' => 'Laporan pengguna yang harus dipertahankan']);
        $this->seed(ProcessedReportSeeder::class);
        $finder = User::where('email', 'penemu.demo@yourbarang.test')->sole();
        $finder->update(['name' => 'Nama diubah pengguna', 'password' => 'SandiBaru123!']);
        $notificationsCount = DB::table('notifications')->count();
        $historyCount = DB::table('status_events')->count();

        $this->seed(ProcessedReportSeeder::class);

        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('reports', 13);
        $this->assertDatabaseCount('claims', 6);
        $this->assertDatabaseCount('handovers', 4);
        $this->assertDatabaseCount('messages', 12);
        $this->assertDatabaseCount('notifications', $notificationsCount);
        $this->assertDatabaseCount('status_events', $historyCount);
        $this->assertSame('Nama diubah pengguna', $finder->refresh()->name);
        $this->assertTrue(Hash::check('SandiBaru123!', $finder->password));
        $this->assertSame('Laporan pengguna yang harus dipertahankan', $existing->refresh()->title);
    }

    public function test_factories_create_related_participants_and_approved_handover(): void
    {
        $handover = Handover::factory()->create();
        $message = Message::factory()->create();

        $this->assertSame(Claim::APPROVED, $handover->claim->status);
        $this->assertSame(Report::PENDING, $handover->claim->foundReport->status);
        $this->assertSame($handover->claim->foundReport->user_id, $handover->proposer_id);
        $this->assertNull($handover->accepted_at);
        $this->assertFalse($handover->isComplete());
        $this->assertSame($message->claim->claimant_id, $message->sender_id);
        $this->assertSame($message->claim->foundReport->user_id, $message->recipient_id);
        $this->assertSame($message->claim->found_report_id, $message->report_id);
    }

    public function test_demo_seeder_refuses_production_before_writing_any_data(): void
    {
        $this->assertDatabaseCount('users', 0);
        app()->instance('env', 'production');

        try {
            app(ProcessedReportSeeder::class)->run();
            $this->fail('Seeder demo seharusnya menolak lingkungan produksi.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Data proses demo hanya untuk lingkungan lokal atau pengujian.', $exception->getMessage());
            $this->assertDatabaseCount('users', 0);
        } finally {
            app()->instance('env', 'testing');
        }
    }
}
