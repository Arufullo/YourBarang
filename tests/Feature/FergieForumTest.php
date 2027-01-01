<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Comment;
use App\Models\Complaint;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ForumResponse;
use App\Notifications\ReportFound;
use App\Notifications\SuggestionMatchFound;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FergieForumTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_moderation_updates_suggestions_and_keeps_the_live_chat_entry(): void
    {
        $lost = Report::factory()->lost()->create(['category_id' => 2, 'area_id' => 2, 'occurred_on' => '2026-11-20']);
        $found = Report::factory()->found()->create([
            'title' => 'Botol cocok untuk saran', 'category_id' => 2, 'area_id' => 2, 'occurred_on' => '2026-11-21', 'hidden_at' => now(),
        ]);
        $admin = User::factory()->admin()->create();
        $reason = 'Konten telah diperiksa oleh moderator.';
        $complaint = Complaint::create(['report_id' => $found->id, 'reporter_id' => $lost->user_id, 'reason' => $reason]);
        $complaint->forceFill(['hidden_at' => now(), 'hidden_by' => $admin->id, 'hide_reason' => $reason])->save();
        $this->actingAs($lost->owner)->get(route('dashboard', ['urutan_saran' => 'kemiripan']))
            ->assertOk()->assertDontSee($found->title);
        $this->assertSame(0, $lost->owner->notifications()->where('type', SuggestionMatchFound::class)->count());

        $this->actingAs($admin)->patch(route('admin.moderation.update', $complaint), [
            'action' => 'restore', 'reason' => $reason,
        ])->assertRedirect();
        $this->actingAs($lost->owner)->get(route('dashboard', ['urutan_saran' => 'kemiripan']))
            ->assertOk()->assertSee($found->title)->assertSee(route('reports.messages', $found));
        $this->get(route('reports.messages', $found))->assertOk()->assertSee('data-live-chat', false);
        $this->assertSame(1, $lost->owner->notifications()->where('type', SuggestionMatchFound::class)->count());
    }

    public function test_public_grid_combines_filters_and_can_include_completed_reports(): void
    {
        Report::factory()->found()->create([
            'title' => 'Barang aktif pembanding', 'description' => 'Memiliki tulisan penanda unik.', 'category_id' => 3, 'area_id' => 1,
        ]);
        $match = Report::factory()->found()->create([
            'title' => 'Barang selesai yang dicari', 'description' => 'Memiliki tulisan penanda unik.', 'category_id' => 3, 'area_id' => 1,
            'occurred_on' => '2026-11-20', 'status' => Report::COMPLETED,
        ]);
        Report::factory()->found()->create([
            'title' => 'Barang selesai beda area', 'description' => 'Memiliki tulisan penanda unik.', 'category_id' => 3, 'area_id' => 2,
            'occurred_on' => '2026-11-20', 'status' => Report::COMPLETED,
        ]);

        $this->get(route('reports.index'))->assertOk()->assertSee('Barang aktif pembanding')->assertDontSee($match->title);
        $this->get(route('reports.index', [
            'q' => 'penanda unik', 'kind' => Report::FOUND, 'status' => Report::COMPLETED, 'category_id' => 3,
            'area_id' => 1, 'from' => '2026-11-20', 'to' => '2026-11-20',
        ]))->assertOk()->assertSee($match->title)->assertDontSee('Barang aktif pembanding')->assertDontSee('Barang selesai beda area');
    }

    public function test_owner_edits_without_changing_type_and_archives_only_without_a_running_claim(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $report = Report::factory()->found()->for($owner, 'owner')->create();
        $payload = [
            'title' => 'Judul temuan diperbarui', 'description' => 'Barang ditemukan di perpustakaan.',
            'category_id' => 1, 'area_id' => 1, 'occurred_on' => now('Asia/Jakarta')->toDateString(),
        ];

        $this->actingAs($outsider)->patch(route('reports.update', $report), $payload)->assertForbidden();
        $this->actingAs($owner)->get(route('reports.edit', $report))->assertOk()->assertSee('Ubah Laporan');
        $this->patch(route('reports.update', $report), $payload + ['kind' => Report::LOST])->assertSessionHasErrors('kind');
        $photo = UploadedFile::fake()->createWithContent('edit.jpg', file_get_contents(database_path('seeders/demo/item-02.jpg')));
        $this->patch(route('reports.update', $report), $payload + ['photo' => $photo])
            ->assertRedirect(route('reports.show', $report));
        $this->assertSame(Report::FOUND, $report->refresh()->kind);
        $this->assertSame('Judul temuan diperbarui', $report->title);
        Storage::disk('local')->assertExists($report->photo);

        $claim = Claim::factory()->for($report, 'foundReport')->create();
        $archive = ['reason' => 'Barang sudah dikembalikan melalui petugas.'];
        $this->patch(route('reports.archive', $report), $archive)->assertConflict();
        $claim->forceFill(['status' => Claim::REJECTED])->save();
        $this->patch(route('reports.archive', $report), $archive)->assertRedirect(route('dashboard'));
        $this->assertSame(Report::ARCHIVED, $report->refresh()->status);
        $this->assertSame($archive['reason'], $report->history()->firstOrFail()->reason);
        $this->get(route('dashboard'))->assertOk()->assertSee(route('reports.show', $report));
        $this->get(route('reports.show', $report))->assertOk()->assertSee($archive['reason'])->assertDontSee('Kirim Komentar');
        $this->actingAs($outsider)->get(route('reports.show', $report))->assertNotFound();
    }

    public function test_public_discussion_and_links_keep_reports_separate(): void
    {
        $found = Report::factory()->found()->create();
        $lost = Report::factory()->lost()->create(['title' => 'Barang hilang yang tertaut']);
        $visitor = User::factory()->create();
        $reply = 'Balasan dari pemilik laporan.';
        $comment = 'Komentar tentang barang kampus.';
        $route = route('reports.comments.store', $found);

        $this->post($route, ['body' => $comment])->assertRedirect(route('login'));
        $this->actingAs($lost->owner)->post($route, ['body' => $comment])->assertRedirect();
        $parent = Comment::sole();
        $this->actingAs($found->owner)->post($route, ['body' => $reply, 'parent_id' => $parent->id])->assertRedirect();
        $this->assertSame(1, $lost->owner->notifications()->where('type', ForumResponse::class)->count());
        $this->post(route('reports.comments.store', $lost), ['body' => $reply, 'parent_id' => $parent->id])->assertNotFound();

        $linkRoute = route('reports.links.store', $found);
        $this->actingAs($visitor)->post($linkRoute, ['own_report_id' => $lost->id])->assertNotFound();
        $this->actingAs($lost->owner)->post($linkRoute, ['own_report_id' => $lost->id])->assertRedirect();
        $this->post($linkRoute, ['own_report_id' => $lost->id])->assertRedirect();
        $this->assertDatabaseCount('report_links', 1);
        $this->assertSame(Report::ACTIVE, $lost->refresh()->status);
        $this->assertSame(Report::ACTIVE, $found->refresh()->status);
        $this->actingAs($visitor)->get(route('reports.show', $found))->assertOk()
            ->assertSeeInOrder([$comment, $reply])->assertSee($lost->title);
    }

    public function test_finder_can_publish_and_automatically_link_a_new_found_report(): void
    {
        $lost = Report::factory()->lost()->create();
        $finder = User::factory()->create(['password' => 'kata-sandi-penemu']);
        $detail = route('reports.show', $lost);
        $entry = route('reports.links', $lost);
        $create = route('reports.create', ['laporan_hilang' => $lost->id]);
        $unread = route('notifications.unreadCount');

        $this->get($detail)->assertOk()->assertSee('Buat atau tautkan laporan Temuan (opsional)')->assertSee($entry);
        $this->getJson($unread)->assertUnauthorized();
        $this->get($entry)->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $finder->email, 'password' => 'kata-sandi-penemu'])->assertRedirect($entry);
        $this->get($entry)->assertRedirect($detail.'#tautan');
        $this->get($detail)->assertOk()->assertSee($create);
        $this->get($create)->assertOk()->assertSee('Buat Laporan Temuan')->assertSee($lost->title);
        $payload = [
            'laporan_hilang' => $lost->id,
            'title' => 'Botol temuan dekat pintu',
            'description' => 'Barang ditemukan di dekat pintu masuk perpustakaan.',
            'category_id' => $lost->category_id, 'area_id' => $lost->area_id,
            'occurred_on' => $lost->occurred_on->toDateString(),
        ];
        $this->post(route('reports.store'), $payload + ['kind' => Report::LOST])->assertSessionHasErrors('kind');
        $response = $this->post(route('reports.store'), $payload + ['kind' => Report::FOUND]);
        $found = $finder->reports()->sole();
        $response->assertRedirect(route('reports.show', $found));
        $this->assertDatabaseHas('report_links', ['lost_report_id' => $lost->id, 'found_report_id' => $found->id, 'user_id' => $finder->id]);
        $this->assertSame(Report::ACTIVE, $found->status);
        $this->assertSame(Report::ACTIVE, $lost->refresh()->status);
        $this->get($detail)->assertOk()->assertSee($found->title);

        $notification = $lost->owner->notifications()->where('type', ForumResponse::class)->sole();
        $this->actingAs($lost->owner)->get($detail)->assertOk()->assertSee('Aktivitas Saya')
            ->assertSee(route('dashboard').'#notifications')->assertDontSee('Saya Menemukan Barang Ini');
        $this->getJson($unread)->assertOk()
            ->assertJsonPath('count', $lost->owner->unreadNotifications()->count());
        $this->post(route('notifications.readAll'))->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);
        $this->getJson($unread)->assertOk()->assertExactJson(['count' => 0]);
    }

    public function test_finder_can_notify_the_owner_without_creating_a_report_or_message(): void
    {
        $lost = Report::factory()->lost()->create();
        $finder = User::factory()->create(['name' => 'Penemu barang', 'password' => 'kata-sandi-penemu']);
        $outsider = User::factory()->create();
        $entry = route('reports.foundNotice', $lost);
        $store = route('reports.foundNotice.store', $lost);
        $detail = route('reports.show', $lost);
        $target = $detail.'#aksi-temuan';
        $contact = route('reports.messages', [$lost, $finder]);

        $this->get($detail)->assertOk()->assertSeeInOrder([$entry, 'Saya Menemukan Barang Ini', 'Kirim Pesan']);
        $this->postJson($store)->assertUnauthorized();
        $this->get($entry)->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $finder->email, 'password' => 'kata-sandi-penemu'])->assertRedirect($entry);
        $this->get($entry)->assertRedirect($target);
        $this->assertDatabaseCount('notifications', 0);
        $this->post($store)->assertRedirect($target);
        $this->post($store)->assertRedirect($target);
        $this->get($detail)->assertOk()->assertSee('Pemilik sudah diberi tahu.')->assertSee('Kirim Pesan');
        $this->assertDatabaseCount('reports', 1);
        $this->assertDatabaseCount('report_links', 0);
        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(Report::ACTIVE, $lost->refresh()->status);

        $notice = $lost->owner->unreadNotifications()->where('type', ReportFound::class)->sole();
        $this->assertSame($finder->id, $notice->data['finder_id']);
        $this->actingAs($lost->owner)->post($store)->assertNotFound();
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('Penemu barang memberi tahu bahwa ia menemukan barang Anda.')->assertSee($contact);
        $this->get($contact)->assertOk()->assertSee('Belum ada pesan');
        $this->get(route('reports.messages', [$lost, $outsider]))->assertNotFound();
        $this->postJson(route('messages.store'), [
            'report_id' => $lost->id, 'recipient_id' => $finder->id, 'body' => 'Terima kasih. Di mana saya bisa mengambilnya?',
        ])->assertCreated();

        $lost->changeStatus(Report::COMPLETED, $lost->user_id);
        $this->actingAs($outsider)->post($store)->assertNotFound();
    }

    public function test_existing_found_reports_can_be_linked_and_closed_reports_cannot_start_a_new_find(): void
    {
        $lost = Report::factory()->lost()->create();
        $found = Report::factory()->found()->create();
        $create = route('reports.create', ['laporan_hilang' => $lost->id]);
        $detail = route('reports.show', $lost);
        $this->actingAs($found->owner)->get($detail)->assertOk()->assertSee('Pilih laporan Temuan milik Anda')->assertSee($found->title);
        $this->post(route('reports.links.store', $lost), ['own_report_id' => $found->id])->assertRedirect($detail.'#tautan');
        $this->assertDatabaseCount('report_links', 1);
        $lost->changeStatus(Report::COMPLETED, $lost->user_id);

        $this->get($detail)->assertOk()->assertDontSee('Saya Menemukan Barang Ini');
        $this->get($create)->assertNotFound();
        $this->post(route('reports.store'), [
            'laporan_hilang' => $lost->id, 'kind' => Report::FOUND,
            'title' => 'Botol temuan lain', 'description' => 'Barang ditemukan di dekat pintu perpustakaan.',
            'category_id' => $found->category_id, 'area_id' => $found->area_id,
            'occurred_on' => $found->occurred_on->toDateString(),
        ])->assertConflict();
        $this->assertDatabaseCount('reports', 2);
        $this->assertDatabaseCount('report_links', 1);
    }

    public function test_report_and_claim_conversations_are_separated_and_limited_to_their_participants(): void
    {
        $found = Report::factory()->found()->create();
        $claim = Claim::factory()->for($found, 'foundReport')->create();
        $outsider = User::factory()->create();
        $fromReport = 'Pesan khusus dari halaman laporan.';
        $fromClaim = 'Pesan khusus dari halaman klaim.';
        $answer = 'Balasan privat dari penemu.';

        $this->actingAs($claim->claimant)->get(route('reports.messages', $found))->assertOk()->assertSee('Pesan Privat');
        $this->post(route('messages.store'), [
            'recipient_id' => $found->user_id, 'report_id' => $found->id, 'body' => $fromReport,
        ])->assertRedirect();
        $this->post(route('messages.store'), [
            'recipient_id' => $found->user_id, 'claim_id' => $claim->id, 'body' => $fromClaim,
        ])->assertRedirect();
        $this->get(route('claims.show', $claim))->assertOk()->assertSee($fromClaim)->assertDontSee($fromReport);

        $this->actingAs($found->owner)->get(route('reports.messages', [$found, $claim->claimant]))->assertOk()
            ->assertSee($fromReport)->assertDontSee($fromClaim);
        $this->post(route('messages.store'), [
            'recipient_id' => $claim->claimant_id, 'report_id' => $found->id, 'body' => $answer,
        ])->assertRedirect();

        $this->actingAs($outsider)->get(route('reports.messages', [$found, $claim->claimant]))->assertNotFound();
        $this->get(route('claims.show', $claim))->assertNotFound();
        $this->get(route('dashboard'))->assertOk()->assertDontSee($fromReport)->assertDontSee($fromClaim);
        $this->actingAs($claim->claimant)->get(route('reports.messages', $found))->assertOk()->assertSee($answer);

        $found->changeStatus(Report::ARCHIVED, $found->user_id);
        $this->get(route('reports.messages', $found))->assertNotFound();
        $this->post(route('messages.store'), [
            'recipient_id' => $found->user_id, 'report_id' => $found->id, 'body' => 'Laporan sudah diarsipkan.',
        ])->assertNotFound();
    }

    public function test_discussion_links_open_the_page_of_a_reply(): void
    {
        $report = Report::factory()->found()->create();
        $participant = User::factory()->create();
        for ($index = 1; $index <= 16; $index++) {
            $parent = Comment::create(['report_id' => $report->id, 'user_id' => $participant->id, 'body' => 'Komentar '.$index]);
        }

        $reply = 'Balasan pada halaman kedua.';
        $response = $this->actingAs($report->owner)->post(route('reports.comments.store', $report), [
            'body' => $reply, 'parent_id' => $parent->id,
        ])->assertRedirect();
        $target = $response->headers->get('Location');
        $this->assertSame($target, $participant->notifications()->sole()->data['url']);
        $this->get(route('reports.show', $report))->assertOk()->assertDontSee($reply);
        $this->get($target)->assertOk()->assertSeeInOrder(['Komentar 16', $reply]);
    }

    public function test_admin_hides_and_restores_report_and_comments_with_recorded_reasons(): void
    {
        Storage::fake('local');
        $guest = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $report = Report::factory()->found()->create(['title' => 'Laporan yang akan dimoderasi', 'photo' => 'demo/barang.jpg']);
        Storage::disk('local')->put($report->photo, file_get_contents(database_path('seeders/demo/item-02.jpg')));
        $public = route('reports.show', $report);
        $this->actingAs($guest)->post(route('reports.comments.store', $report), ['body' => 'Komentar yang akan dimoderasi.'])->assertRedirect();
        $comment = Comment::sole();
        $this->post(route('reports.comments.store', $report), ['body' => 'Balasan dari komentar tersebut.', 'parent_id' => $comment->id])->assertRedirect();

        foreach ([$comment->id, null] as $target) {
            $this->post(route('reports.complaints.store', $report), [
                'comment_id' => $target, 'reason' => 'Mohon diperiksa karena tidak sesuai aturan forum.',
            ])->assertRedirect();
            $complaint = Complaint::where('comment_id', $target)->sole();
            $decision = route('admin.moderation.update', $complaint);
            $hide = ['action' => 'hide', 'reason' => 'Konten melanggar aturan forum.'];
            $this->patch($decision, $hide)->assertForbidden();
            $this->actingAs($admin)->get(route('admin.moderation.index'))->assertOk()->assertSee($report->title);
            $this->get(route('admin.moderation.show', $complaint))->assertOk()->assertSee($complaint->reason);
            $this->patch($decision, ['action' => 'hide'])->assertSessionHasErrors('reason');
            $this->patch($decision, $hide)->assertRedirect();
            $this->assertSame($admin->id, $complaint->refresh()->hidden_by);
            $this->assertSame($hide['reason'], $complaint->hide_reason);
            $this->actingAs($guest);
            if ($target === null) {
                $this->get(route('reports.index'))->assertOk()->assertDontSee($report->title);
                $this->get($public)->assertNotFound();
                $this->get(route('reports.photo', $report))->assertNotFound();
            } else {
                $this->get($public)->assertOk()->assertDontSee($comment->body)->assertDontSee('Balasan dari komentar tersebut.');
            }

            $restore = ['action' => 'restore', 'reason' => 'Tinjauan selesai, konten boleh tampil lagi.'];
            $this->actingAs($admin)->patch($decision, $restore)->assertRedirect();
            $this->assertSame($restore['reason'], $complaint->refresh()->restore_reason);
            $this->get(route('admin.moderation.show', $complaint))->assertOk()
                ->assertSeeInOrder([$admin->name, $hide['reason'], $admin->name, $restore['reason']]);
            $this->actingAs($guest)->get($public)->assertOk()->assertSee($comment->body);
        }
        $this->assertSame(Report::ACTIVE, $report->refresh()->status);
    }
}
