<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Handover;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GyanCompletionAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_status_dashboards_are_placed_between_search_and_count_and_filter_correctly(): void
    {
        $lost = Report::factory()->lost()->create(['title' => 'Dompet Hilang Test']);
        $found = Report::factory()->found()->create(['title' => 'Kunci Temuan Test']);
        $completed = Report::factory()->found()->create([
            'title' => 'Botol Selesai Test',
            'status' => Report::COMPLETED,
            'status_updated_at' => now()->subDay(),
        ]);

        $homeHtml = $this->get(route('reports.index'))->assertOk()->getContent();
        $searchEnd = strpos($homeHtml, 'class="report-search"');
        $tabsPos = strpos($homeHtml, 'class="status-dashboard-tabs"');
        $countPos = strpos($homeHtml, 'class="report-result-count"');
        $this->assertNotFalse($searchEnd);
        $this->assertNotFalse($tabsPos);
        $this->assertNotFalse($countPos);
        $this->assertTrue($searchEnd < $tabsPos && $tabsPos < $countPos);

        $this->get(route('reports.dashboard.lost'))
            ->assertOk()
            ->assertSee('Dashboard Hilang')
            ->assertSee($lost->title)
            ->assertDontSee($found->title)
            ->assertDontSee($completed->title);

        $this->get(route('reports.dashboard.found'))
            ->assertOk()
            ->assertSee('Dashboard Temuan')
            ->assertSee($found->title)
            ->assertDontSee($lost->title)
            ->assertDontSee($completed->title);

        $this->get(route('reports.found'))
            ->assertOk()
            ->assertSee('Barang Ketemu')
            ->assertSee($completed->title)
            ->assertSee('Selesai')
            ->assertDontSee($lost->title)
            ->assertDontSee($found->title);
    }

    public function test_completed_reports_in_barang_ketemu_are_auto_deleted_after_three_days(): void
    {
        $expired = Report::factory()->found()->create([
            'title' => 'Laporan Kedaluwarsa 3 Hari',
            'status' => Report::COMPLETED,
            'status_updated_at' => now()->subDays(3)->subMinute(),
        ]);
        $claim = Claim::factory()->for($expired, 'foundReport')->create(['status' => Claim::APPROVED]);
        Handover::factory()->for($claim)->create([
            'finder_confirmed_at' => now()->subDays(3)->subMinute(),
            'claimant_confirmed_at' => now()->subDays(3)->subMinute(),
        ]);

        $fresh = Report::factory()->found()->create([
            'title' => 'Laporan Masih Baru Selesai',
            'status' => Report::COMPLETED,
            'status_updated_at' => now()->subDays(2),
        ]);

        $this->get(route('reports.found'))
            ->assertOk()
            ->assertDontSee($expired->title)
            ->assertSee($fresh->title);

        $this->assertDatabaseMissing('reports', ['id' => $expired->id]);
        $this->assertDatabaseMissing('claims', ['id' => $claim->id]);
        $this->assertDatabaseHas('reports', ['id' => $fresh->id]);
    }

    public function test_two_party_verification_from_saran_pasangan_automatically_moves_both_to_barang_ketemu(): void
    {
        $finder = User::factory()->create();
        $seeker = User::factory()->create();
        $category = Category::firstOrFail();
        $area = Area::firstOrFail();

        $lost = Report::factory()->lost()->for($seeker, 'owner')->create([
            'title' => 'Dompet Hitam Saran',
            'category_id' => $category->id,
            'area_id' => $area->id,
            'occurred_on' => now('Asia/Jakarta')->subDays(2)->toDateString(),
        ]);
        $found = Report::factory()->found()->for($finder, 'owner')->create([
            'title' => 'Dompet Hitam Ditemukan',
            'category_id' => $category->id,
            'area_id' => $area->id,
            'occurred_on' => now('Asia/Jakarta')->subDay()->toDateString(),
        ]);

        // Both appear in Saran Pasangan without prior report_links or claims
        $this->actingAs($finder)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($lost->title)
            ->assertSee('Verifikasi Ketemu');

        // First party verifies via Saran Pasangan -> stays open
        $this->actingAs($finder)
            ->post(route('reports.complete', $found), [
                'paired_report_id' => $lost->id,
                'from_suggestion' => 1,
            ])
            ->assertRedirect(route('dashboard').'#saran');

        $this->assertSame(Report::ACTIVE, $found->fresh()->status);
        $this->assertNotNull($found->fresh()->completion_requested_at);

        // Second party verifies -> both automatically move to Barang Ketemu (Selesai)
        $this->actingAs($seeker)
            ->post(route('reports.complete', $lost), [
                'paired_report_id' => $found->id,
                'from_suggestion' => 1,
            ])
            ->assertRedirect(route('dashboard').'#saran');

        $this->assertSame(Report::COMPLETED, $found->fresh()->status);
        $this->assertSame(Report::COMPLETED, $lost->fresh()->status);

        $this->get(route('reports.found'))
            ->assertOk()
            ->assertSee($found->title)
            ->assertSee($lost->title);
    }

    public function test_two_party_verification_without_explicit_link_works_via_saran_pasangan_match(): void
    {
        $finder = User::factory()->create();
        $seeker = User::factory()->create();
        $category = Category::firstOrFail();
        $area = Area::firstOrFail();

        $lost = Report::factory()->lost()->for($seeker, 'owner')->create([
            'title' => 'Kunci Motor Saran Langsung',
            'category_id' => $category->id,
            'area_id' => $area->id,
            'occurred_on' => now('Asia/Jakarta')->subDays(2)->toDateString(),
        ]);
        $found = Report::factory()->found()->for($finder, 'owner')->create([
            'title' => 'Kunci Motor Temuan Langsung',
            'category_id' => $category->id,
            'area_id' => $area->id,
            'occurred_on' => now('Asia/Jakarta')->subDay()->toDateString(),
        ]);

        $this->actingAs($finder)->post(route('reports.complete', $found))->assertRedirect(route('reports.show', $found));
        $this->assertSame(Report::ACTIVE, $found->fresh()->status);

        $this->actingAs($seeker)->post(route('reports.complete', $lost))->assertRedirect(route('reports.show', $lost));
        $this->assertSame(Report::COMPLETED, $found->fresh()->status);
        $this->assertSame(Report::COMPLETED, $lost->fresh()->status);
    }

    public function test_single_party_verification_requires_admin_approval_to_enter_barang_ketemu(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $report = Report::factory()->lost()->for($user, 'owner')->create(['title' => 'Payung Satu Pihak']);

        $this->actingAs($user)
            ->post(route('reports.complete', $report), ['note' => 'Barang sudah ketemu sendiri.'])
            ->assertRedirect(route('reports.show', $report));

        $this->assertSame(Report::ACTIVE, $report->fresh()->status);
        $this->get(route('reports.found'))->assertDontSee($report->title);

        $this->actingAs($user)->get(route('admin.completions.index'))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.completions.approve', $report))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.completions.index'))
            ->assertOk()
            ->assertSee($report->title);

        $this->actingAs($admin)
            ->patch(route('admin.completions.approve', $report), ['note' => 'Sudah dicek admin.'])
            ->assertRedirect(route('admin.completions.index'));

        $this->assertSame(Report::COMPLETED, $report->fresh()->status);
        $this->get(route('reports.found'))->assertSee($report->title);
    }

    public function test_claimant_can_dispute_rejected_claim_and_admin_can_resolve_it(): void
    {
        $finder = User::factory()->create();
        $claimant = User::factory()->create();
        $outsider = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $found = Report::factory()->found()->for($finder, 'owner')->create();
        $claim = Claim::factory()->for($found, 'foundReport')->for($claimant, 'claimant')->create([
            'status' => Claim::REJECTED,
            'reason' => 'Warna tidak cocok.',
        ]);

        $this->actingAs($outsider)->post(route('claims.dispute', $claim), ['reason' => 'Sengketa tidak sah'])->assertNotFound();

        $this->actingAs($claimant)
            ->post(route('claims.dispute', $claim), ['reason' => 'Saya punya foto bukti tambahan yang jelas.'])
            ->assertRedirect(route('claims.show', $claim));

        $this->assertSame(Claim::UNDER_REVIEW, $claim->fresh()->status);

        $this->actingAs($admin)
            ->get(route('admin.disputes.index'))
            ->assertOk()
            ->assertSee($found->title);

        $this->actingAs($admin)
            ->patch(route('admin.disputes.resolve', $claim), [
                'decision' => 'return',
                'reason' => 'Bukti tambahan layak diperiksa ulang oleh penemu.',
            ])
            ->assertRedirect(route('admin.disputes.index'));

        $this->assertSame(Claim::PENDING, $claim->fresh()->status);
    }

    public function test_claimant_cannot_submit_duplicate_claim_while_previous_claim_is_under_review(): void
    {
        $finder = User::factory()->create();
        $claimant = User::factory()->create();
        $found = Report::factory()->found()->for($finder, 'owner')->create();

        Claim::factory()->for($found, 'foundReport')->for($claimant, 'claimant')->create([
            'status' => Claim::UNDER_REVIEW,
            'reason' => 'Bukti kurang lengkap.',
            'dispute_reason' => 'Saya mengajukan peninjauan ulang.',
        ]);

        $this->actingAs($claimant)
            ->post(route('claims.store', $found), [
                'evidence' => 'Mencoba mengirim klaim ganda saat sengketa masih berjalan.',
            ])
            ->assertConflict();

        $this->assertSame(1, Claim::where('found_report_id', $found->id)->where('claimant_id', $claimant->id)->count());
    }

    public function test_completing_handover_also_rejects_competing_claims_under_review(): void
    {
        $finder = User::factory()->create();
        $winner = User::factory()->create();
        $rival = User::factory()->create();
        $found = Report::factory()->found()->for($finder, 'owner')->create(['status' => Report::PENDING]);

        $approvedClaim = Claim::factory()->for($found, 'foundReport')->for($winner, 'claimant')->create([
            'status' => Claim::APPROVED,
            'reason' => null,
        ]);
        $disputedRival = Claim::factory()->for($found, 'foundReport')->for($rival, 'claimant')->create([
            'status' => Claim::UNDER_REVIEW,
            'reason' => 'Bukti kurang cocok.',
            'dispute_reason' => 'Saya yakin ini barang saya.',
        ]);
        $schedule = Handover::factory()->for($approvedClaim)->create([
            'proposer_id' => $finder->id,
            'accepted_at' => now(),
            'finder_confirmed_at' => now(),
            'claimant_confirmed_at' => null,
        ]);

        $this->actingAs($winner)
            ->patch(route('handovers.update', [$approvedClaim, $schedule]), ['action' => 'confirm'])
            ->assertRedirect(route('claims.show', $approvedClaim));

        $this->assertSame(Report::COMPLETED, $found->fresh()->status);
        $this->assertSame(Claim::REJECTED, $disputedRival->fresh()->status);
        $this->assertSame('Barang sudah diserahkan.', $disputedRival->fresh()->reason);
    }

    public function test_resolving_rejected_claim_dispute_does_not_release_report_held_by_another_approved_claim(): void
    {
        $finder = User::factory()->create();
        $approvedClaimant = User::factory()->create();
        $rejectedClaimant = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $found = Report::factory()->found()->for($finder, 'owner')->create(['status' => Report::PENDING]);
        Claim::factory()->for($found, 'foundReport')->for($approvedClaimant, 'claimant')->create([
            'status' => Claim::APPROVED,
            'reason' => null,
        ]);
        $disputedRejected = Claim::factory()->for($found, 'foundReport')->for($rejectedClaimant, 'claimant')->create([
            'status' => Claim::UNDER_REVIEW,
            'reason' => 'Ciri tidak sesuai.',
            'dispute_reason' => 'Mohon ditinjau ulang oleh admin.',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.disputes.resolve', $disputedRejected), [
                'decision' => 'reject',
                'reason' => 'Bukti tetap tidak sesuai dengan barang temuan.',
            ])
            ->assertRedirect(route('admin.disputes.index'));

        $this->assertSame(Claim::REJECTED, $disputedRejected->fresh()->status);
        $this->assertSame(Report::PENDING, $found->fresh()->status);
    }

    public function test_single_handover_confirmation_does_not_trigger_admin_completion_queue(): void
    {
        $finder = User::factory()->create();
        $claimant = User::factory()->create();
        $found = Report::factory()->found()->for($finder, 'owner')->create(['status' => Report::PENDING]);

        $claim = Claim::factory()->for($found, 'foundReport')->for($claimant, 'claimant')->create([
            'status' => Claim::APPROVED,
            'reason' => null,
        ]);
        $schedule = Handover::factory()->for($claim)->create([
            'proposer_id' => $finder->id,
            'accepted_at' => now(),
            'finder_confirmed_at' => null,
            'claimant_confirmed_at' => null,
        ]);

        $this->actingAs($finder)
            ->patch(route('handovers.update', [$claim, $schedule]), ['action' => 'confirm'])
            ->assertRedirect(route('claims.show', $claim));

        $found->refresh();
        $this->assertSame(Report::PENDING, $found->status);
        $this->assertNull($found->completion_requested_at);
    }

    public function test_lost_report_owner_can_open_claim_from_linked_found_report_with_preselected_lost_report(): void
    {
        $finder = User::factory()->create();
        $seeker = User::factory()->create();
        $lost = Report::factory()->lost()->for($seeker, 'owner')->create(['title' => 'Dompet Hilang Tautan']);
        $found = Report::factory()->found()->for($finder, 'owner')->create(['title' => 'Dompet Temuan Tautan']);
        $found->linkTo($lost);

        $expectedUrl = route('claims.create', [$found, 'laporan_hilang' => $lost->id]);

        $this->actingAs($seeker)
            ->get(route('reports.show', $lost))
            ->assertOk()
            ->assertSee($expectedUrl, false);

        $this->actingAs($seeker)
            ->get($expectedUrl)
            ->assertOk()
            ->assertSee('value="'.$lost->id.'" selected', false);
    }

    public function test_admin_reviewing_disputed_claim_sees_private_messages_readonly_history_attachment_and_full_navigation(): void
    {
        $finder = User::factory()->create();
        $claimant = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $found = Report::factory()->found()->for($finder, 'owner')->create();
        $claim = Claim::factory()->for($found, 'foundReport')->for($claimant, 'claimant')->create([
            'status' => Claim::UNDER_REVIEW,
            'attachment' => 'claims/bukti.jpg',
            'reason' => 'Bukti awal belum meyakinkan.',
            'dispute_reason' => 'Saya lampirkan foto tambahan.',
            'disputed_by' => $claimant->id,
            'disputed_at' => now(),
        ]);

        \App\Models\Message::factory()->create([
            'sender_id' => $claimant->id,
            'recipient_id' => $finder->id,
            'claim_id' => $claim->id,
            'report_id' => null,
            'body' => 'Ini isi percakapan privat untuk peninjauan admin.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.disputes.index'))
            ->assertOk()
            ->assertSee('Lihat lampiran bukti privat')
            ->assertSee('Akun')
            ->assertSee('Kategori')
            ->assertSee('Area');

        $this->actingAs($admin)
            ->get(route('claims.show', $claim))
            ->assertOk()
            ->assertSee('Riwayat Klaim')
            ->assertSee('Sengketa diajukan')
            ->assertSee('Percakapan Privat (Peninjauan Admin)')
            ->assertSee('Ini isi percakapan privat untuk peninjauan admin.')
            ->assertDontSee('Kirim pesan');
    }

    public function test_user_can_view_and_update_account_profile_and_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Gyan Awal',
            'password' => 'PasswordLama123!',
        ]);
        Report::factory()->lost()->for($user, 'owner')->create(['title' => 'Laporan Profil Saya']);

        $this->get(route('profile.show'))->assertRedirect(route('login'));

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Profil Akun')
            ->assertSee($user->email)
            ->assertSee('Ubah Nama Akun')
            ->assertSee('Ubah Kata Sandi');

        $this->get(route('dashboard'))->assertOk()->assertSee('Laporan Profil Saya');

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'Muhammad Gyan Kaushal'])
            ->assertRedirect(route('profile.show'));

        $this->assertSame('Muhammad Gyan Kaushal', $user->fresh()->name);

        // Wrong current password should fail
        $this->actingAs($user)
            ->patch(route('profile.password'), [
                'current_password' => 'SalahPassword!',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ])
            ->assertSessionHasErrors('current_password');

        // Correct current password should update
        $this->actingAs($user)
            ->patch(route('profile.password'), [
                'current_password' => 'PasswordLama123!',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ])
            ->assertRedirect(route('profile.show'));

        $this->assertTrue(Hash::check('PasswordBaru123!', $user->fresh()->password));
    }
}
