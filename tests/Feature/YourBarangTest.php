<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class YourBarangTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_registration_login_and_logout_keep_admin_privileges_server_side(): void
    {
        $this->get(route('reports.create'))->assertRedirect(route('login'));
        $this->get(route('register'))->assertOk();
        $this->post(route('register'), [
            'name' => 'Nadia Pencari',
            'email' => 'Nadia@example.com',
            'password' => 'sandi-aman',
            'password_confirmation' => 'sandi-aman',
            'role' => 'admin',
        ])->assertRedirect(route('reports.create'));

        $user = User::where('email', 'nadia@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->isAdmin());
        $this->assertTrue(Hash::check('sandi-aman', $user->password));
        $this->get(route('dashboard'))->assertOk()->assertSee('Nadia Pencari')->assertSee('Belum ada laporan.');
        $this->post(route('logout'))->assertRedirect(route('reports.index'));
        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->from(route('register'))->post(route('register'), [
            'name' => 'Akun lain',
            'email' => 'NADIA@example.com',
            'password' => 'sandi-lain',
            'password_confirmation' => 'sandi-lain',
        ])->assertRedirect(route('register'))->assertSessionHasErrors('email');

        $this->from(route('login'))->post(route('login'), [
            'email' => 'nadia@example.com',
            'password' => 'keliru',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => 'Nadia@example.com',
            'password' => 'sandi-aman',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_two_confirmations_on_the_latest_agreed_schedule_publish_both_reports_until_admin_archives(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 02:00:00', 'UTC'));
        Storage::fake('local');
        $finder = User::factory()->create();
        $claimant = User::factory()->create();
        $outsider = User::factory()->create();
        $found = $this->publish($finder, 'Botol biru temuan', Report::FOUND, [
            'private_details' => 'Tulisan rahasia di bawah botol',
            'photo' => $this->photo(),
            'status' => Report::COMPLETED,
            'user_id' => $outsider->id,
        ]);
        $lost = $this->publish($claimant, 'Botol biru hilang', Report::LOST);
        $this->assertSame($finder->id, $found->user_id);
        $this->assertSame(Report::ACTIVE, $found->status);
        $this->get(route('dashboard'))->assertSee($lost->title)->assertSee($found->title)
            ->assertViewHas('reports', fn ($reports) => $reports->total() === 1 && $reports->first()->is($lost));
        $this->get(route('reports.show', $found))->assertOk()->assertDontSee('Tulisan rahasia di bawah botol');
        $this->get(route('reports.photo', $found))->assertOk();

        $form = route('claims.store', $found);
        $this->post($form, [
            'lost_report_id' => $lost->id,
            'evidence' => 'Tulisan rahasia di bawah botol',
            'attachment' => $this->photo(),
        ])->assertRedirect();
        $claim = Claim::sole();
        $this->actingAs($outsider)->get(route('claims.show', $claim))->assertNotFound();
        $this->get(route('claims.attachment', $claim))->assertNotFound();
        $this->actingAs($finder)->get(route('claims.attachment', $claim))->assertOk();
        $this->get(route('claims.show', $claim))->assertSee('Tulisan rahasia di bawah botol');
        $this->post(route('claims.decide', $claim), ['decision' => 'approve'])->assertRedirect(route('claims.show', $claim));

        $this->post(route('handovers.store', $claim), [
            'scheduled_at' => '2026-11-30T10:00',
            'location' => 'Lobi Perpustakaan',
        ])->assertRedirect(route('claims.show', $claim));
        $first = $claim->handovers()->sole();
        $firstUrl = route('handovers.update', [$claim, $first]);
        $this->patch($firstUrl, ['action' => 'accept'])->assertForbidden();
        $this->patch($firstUrl, ['action' => 'confirm'])->assertConflict();
        $this->actingAs($claimant)->patch($firstUrl, ['action' => 'accept'])->assertRedirect();
        $this->actingAs($finder)->patch($firstUrl, ['action' => 'confirm'])->assertRedirect();
        $this->patch($firstUrl, ['action' => 'confirm'])->assertRedirect();
        $this->assertSame(Report::PENDING, $found->refresh()->status);
        $this->assertSame(Report::PENDING, $lost->refresh()->status);
        $this->get(route('reports.index'))->assertSee($found->title)->assertSee($lost->title);
        $this->get(route('reports.found'))->assertDontSee($found->title);

        $this->actingAs($claimant)->post(route('handovers.store', $claim), [
            'scheduled_at' => '2026-11-30T11:00',
            'location' => 'Lobi Gedung A',
        ])->assertRedirect();
        $this->assertNotNull($first->refresh()->cancelled_at);
        $this->patch($firstUrl, ['action' => 'confirm'])->assertConflict();
        $second = $claim->handovers()->firstOrFail();
        $secondUrl = route('handovers.update', [$claim, $second]);
        $this->assertNull($second->finder_confirmed_at);
        $this->actingAs($finder)->patch($secondUrl, ['action' => 'accept'])->assertRedirect();
        $this->actingAs($outsider)->patch($secondUrl, ['action' => 'confirm'])->assertNotFound();
        $this->actingAs($claimant)->patch($secondUrl, ['action' => 'confirm'])->assertRedirect();
        $this->assertSame(Report::PENDING, $found->refresh()->status);

        $this->travelTo(Carbon::parse('2026-11-30 04:05:00', 'UTC'));
        $this->actingAs($finder)->patch($secondUrl, ['action' => 'confirm'])->assertRedirect();
        $this->patch($secondUrl, ['action' => 'confirm'])->assertConflict();
        $this->assertTrue($second->refresh()->isComplete());
        $this->assertSame(Report::COMPLETED, $found->refresh()->status);
        $this->assertSame(Report::COMPLETED, $lost->refresh()->status);
        $this->assertDatabaseCount('reports', 2);
        $this->assertSame(1, $found->history()->where('status', Report::COMPLETED)->count());
        Auth::logout();
        $this->get(route('reports.index'))->assertOk()->assertDontSee($found->title)->assertDontSee($lost->title);
        $this->get(route('reports.found'))->assertOk()->assertSee($found->title)->assertSee($lost->title)
            ->assertSee('Sudah Ketemu')->assertSee('30/11/2026 11:05 WIB');
        $this->get(route('reports.show', $found))->assertOk()->assertSee('Sudah Ketemu');
        $this->actingAs($finder)->get(route('dashboard'))->assertSee('Serah terima selesai. Laporan tampil di Barang Ketemu.');
        $this->actingAs($claimant)->get(route('dashboard'))->assertSee('Serah terima selesai. Laporan tampil di Barang Ketemu.');

        $archive = route('admin.reports.archive', $found);
        $reason = 'Laporan sudah ditinjau oleh admin.';
        $this->get(route('admin.reports.index'))->assertForbidden();
        $this->patch($archive, ['reason' => $reason])->assertForbidden();
        $this->actingAs($finder)->patch($archive, ['reason' => $reason])->assertForbidden();
        $this->assertSame(Report::COMPLETED, $found->refresh()->status);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()->assertSee($found->title);
        $this->patch($archive, ['reason' => $reason])->assertRedirect(route('admin.reports.index'));
        $this->assertSame(Report::ARCHIVED, $found->refresh()->status);
        $this->assertDatabaseHas('status_events', ['report_id' => $found->id, 'status' => Report::ARCHIVED, 'actor_id' => $admin->id, 'reason' => $reason]);
        Storage::disk('local')->assertExists($found->photo);
        Auth::logout();
        $this->get(route('reports.found'))->assertDontSee($found->title)->assertSee($lost->title);
        $this->get(route('reports.show', $found))->assertNotFound();
        $this->get(route('reports.photo', $found))->assertNotFound();
        $this->actingAs($finder)->get(route('dashboard'))->assertSee($found->title)->assertSee(Report::ARCHIVED)->assertSee($reason);
    }

    public function test_automatic_archiving_requires_an_explicit_duration_and_keeps_history(): void
    {
        $this->travelTo(Carbon::parse('2026-11-01 10:00:00', 'UTC'));
        $owner = User::factory()->create();
        $older = $this->publish($owner, 'Laporan lama selesai', Report::FOUND);
        $older->changeStatus(Report::COMPLETED, $owner->id);
        $this->travel(10)->days();
        $newer = $this->publish($owner, 'Laporan baru selesai', Report::FOUND);
        $newer->changeStatus(Report::COMPLETED, $owner->id);
        $active = $this->publish($owner, 'Laporan masih aktif', Report::LOST);

        $this->artisan('yourbarang:archive-expired')->assertSuccessful();
        $this->assertSame(Report::COMPLETED, $older->refresh()->status);

        config(['yourbarang.archive_after_days' => 7]);
        $this->artisan('yourbarang:archive-expired')->assertSuccessful();
        $this->artisan('yourbarang:archive-expired')->assertSuccessful();
        $this->assertSame(Report::ARCHIVED, $older->refresh()->status);
        $this->assertSame(1, $older->history()->where('status', Report::ARCHIVED)->whereNull('actor_id')->count());
        $this->assertSame(Report::COMPLETED, $newer->refresh()->status);
        $this->assertSame(Report::ACTIVE, $active->refresh()->status);
    }

    public function test_cancelling_a_schedule_expires_its_confirmations_and_competing_claims_cannot_be_approved(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 02:00:00', 'UTC'));
        $finder = User::factory()->create();
        $claimant = User::factory()->create();
        $otherClaimant = User::factory()->create();
        $found = $this->publish($finder, 'Dompet hitam temuan', Report::FOUND);
        $form = route('claims.store', $found);

        $this->actingAs($claimant)->post($form, ['evidence' => 'Ada foto lama di dalam dompet.'])->assertRedirect();
        $this->actingAs($otherClaimant)->post($form, ['evidence' => 'Ada bekas jahitan pada sisi kanan.'])->assertRedirect();
        $claim = Claim::where('claimant_id', $claimant->id)->sole();
        $other = Claim::where('claimant_id', $otherClaimant->id)->sole();

        $this->actingAs($finder)->post(route('claims.decide', $claim), ['decision' => 'approve'])->assertRedirect();
        $this->post(route('claims.decide', $other), ['decision' => 'approve'])->assertConflict();
        $this->assertSame(Claim::PENDING, $other->refresh()->status);

        $proposal = ['scheduled_at' => '2026-11-30T10:00', 'location' => 'Lobi Perpustakaan'];
        $this->post(route('handovers.store', $claim), $proposal)->assertRedirect();
        $first = route('handovers.update', [$claim, $claim->handovers()->firstOrFail()]);
        $this->actingAs($claimant)->patch($first, ['action' => 'accept'])->assertRedirect();
        $this->patch($first, ['action' => 'confirm'])->assertRedirect();
        $this->actingAs($finder)->patch($first, ['action' => 'cancel'])->assertRedirect();
        $this->patch($first, ['action' => 'confirm'])->assertConflict();
        $this->assertSame(Report::PENDING, $found->refresh()->status);
        $this->get(route('claims.show', $claim))->assertSee('Riwayat jadwal')->assertSee('Dibatalkan');

        $this->post(route('handovers.store', $claim), $proposal)->assertRedirect();
        $second = route('handovers.update', [$claim, $claim->handovers()->firstOrFail()]);
        $this->actingAs($claimant)->patch($second, ['action' => 'accept'])->assertRedirect();
        $this->actingAs($finder)->patch($second, ['action' => 'confirm'])->assertRedirect();
        $this->assertSame(Report::PENDING, $found->refresh()->status);
        $this->actingAs($claimant)->patch($second, ['action' => 'confirm'])->assertRedirect();

        $this->assertSame(Report::COMPLETED, $found->refresh()->status);
        $this->assertSame(Claim::REJECTED, $other->refresh()->status);
        $this->actingAs($otherClaimant)->get(route('dashboard'))->assertSee('Barang sudah diserahkan.');
    }

    private function publish(User $owner, string $title, string $kind, array $extra = []): Report
    {
        $this->actingAs($owner)->post(route('reports.store'), $extra + [
            'kind' => $kind,
            'title' => $title,
            'description' => 'Barang dicatat di sekitar area kampus.',
            'category_id' => 2,
            'area_id' => 1,
            'occurred_on' => '2026-10-30',
        ])->assertRedirect();
        $report = $owner->reports()->where('title', $title)->sole();

        return $report;
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('barang.jpg', file_get_contents(database_path('seeders/demo/item-02.jpg')));
    }
}
