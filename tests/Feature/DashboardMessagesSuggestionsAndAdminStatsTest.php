<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use App\Notifications\MessageReceived;
use App\Notifications\SuggestionMatchFound;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardMessagesSuggestionsAndAdminStatsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_notification_preview_is_private_and_supports_marking_notifications_without_navigation(): void
    {
        $sender = User::factory()->create(['name' => 'Pengirim']);
        $recipient = User::factory()->create();
        $preview = route('notifications.preview');
        $this->getJson($preview)->assertUnauthorized();

        for ($number = 1; $number <= 9; $number++) {
            $this->travel(1)->second();
            $message = Message::create([
                'sender_id' => $sender->id,
                'recipient_id' => $recipient->id,
                'body' => "Notifikasi contoh [$number].",
            ]);
            $recipient->notify(new MessageReceived($message, $sender->name));
        }

        $latest = $recipient->notifications()->firstOrFail();
        $read = route('notifications.read', $latest->id);
        $this->actingAs($sender)->get($preview)->assertOk()->assertDontSee('Notifikasi contoh');
        $this->patchJson($read)->assertNotFound();
        $this->actingAs($recipient)->get($preview)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-notification-preview="9"', false)
            ->assertSeeInOrder(['Notifikasi contoh [9].', 'Notifikasi contoh [2].'])
            ->assertDontSee('Notifikasi contoh [1].');
        $this->patchJson($read)->assertNoContent();
        $this->get($preview)->assertOk()->assertSee('data-notification-preview="8"', false);
        $this->postJson(route('notifications.readAll'))->assertNoContent();
        $this->get($preview)->assertOk()->assertSee('data-notification-preview="0"', false);
    }

    public function test_dashboard_messages_and_read_notifications_flow(): void
    {
        $sender = User::factory()->create(['name' => 'Ahid Pengirim']);
        $recipient = User::factory()->create(['name' => 'Nadia Penerima']);
        $outsider = User::factory()->create();

        $this->actingAs($sender)->post(route('messages.store'), [
            'recipient_id' => $recipient->id,
            'body' => 'Halo, apakah botol minum ini milik Anda?',
        ])->assertRedirect();

        $message = Message::sole();
        $this->assertSame($sender->id, $message->sender_id);
        $this->assertSame($recipient->id, $message->recipient_id);
        $this->assertNull($message->read_at);

        $this->actingAs($outsider)->patch(route('messages.read', $message))->assertNotFound();

        $this->actingAs($recipient)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ahid Pengirim')
            ->assertSee('Halo, apakah botol minum ini milik Anda?')
            ->assertSee('Pesan baru dari Ahid Pengirim')
            ->assertSee('1 baru');

        $this->patch(route('messages.read', $message))->assertRedirect();
        $this->assertNotNull($message->refresh()->read_at);

        $notification = $recipient->notifications()->where('type', MessageReceived::class)->sole();
        $this->patch(route('notifications.read', $notification->id))->assertRedirect();
        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_dashboard_suggestions_follow_b9_and_notify_once_for_same_area(): void
    {
        $this->travelTo(Carbon::parse('2026-11-05 03:00:00', 'UTC'));
        $loser = User::factory()->create();
        $finderSameArea = User::factory()->create();
        $finderOtherArea = User::factory()->create();
        $finderTooLate = User::factory()->create();

        $lost = $this->publish($loser, 'Kunci motor hilang', Report::LOST, [
            'category_id' => 3,
            'area_id' => 1,
            'occurred_on' => '2026-10-25',
        ]);

        $foundOtherArea = $this->publish($finderOtherArea, 'Kunci area lain', Report::FOUND, [
            'category_id' => 3,
            'area_id' => 2,
            'occurred_on' => '2026-10-26',
        ]);

        $foundSameArea = $this->publish($finderSameArea, 'Kunci area sama', Report::FOUND, [
            'category_id' => 3,
            'area_id' => 1,
            'occurred_on' => '2026-10-28',
        ]);

        $foundTooLate = $this->publish($finderTooLate, 'Kunci terlalu lama', Report::FOUND, [
            'category_id' => 3,
            'area_id' => 1,
            'occurred_on' => '2026-11-04',
        ]);

        $this->actingAs($loser)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder([$foundSameArea->title, $foundOtherArea->title])
            ->assertDontSee($foundTooLate->title)
            ->assertSee('Area sama')
            ->assertSee('selisih 3 hari')
            ->assertSee('Saran pasangan laporan di area sama');

        $this->assertSame(1, $loser->notifications()->where('type', SuggestionMatchFound::class)->count());
        $this->assertSame(1, $finderSameArea->notifications()->where('type', SuggestionMatchFound::class)->count());
        $this->assertSame(0, $finderOtherArea->notifications()->where('type', SuggestionMatchFound::class)->count());
        $this->assertDatabaseCount('notified_suggestions', 2);

        $this->post(route('notifications.readAll'))->assertRedirect();
        $this->assertSame(0, $loser->unreadNotifications()->count());

        $this->assertNotNull($lost->id);
    }

    public function test_admin_panel_displays_forum_statistics(): void
    {
        $user = User::factory()->create();
        $claimant = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->publish($user, 'Dompet aktif', Report::LOST);
        $completed = $this->publish($user, 'Payung selesai', Report::FOUND);
        $completed->changeStatus(Report::COMPLETED, $user->id);

        $foundForClaim = $this->publish($user, 'Botol untuk klaim', Report::FOUND);
        $this->actingAs($claimant)->post(route('claims.store', $foundForClaim), [
            'evidence' => 'Stiker biru di bagian bawah botol.',
        ])->assertRedirect();

        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Laporan Aktif')
            ->assertSee('Laporan Selesai')
            ->assertSee('Klaim')
            ->assertSee('Pengaduan');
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

        return $owner->reports()->where('title', $title)->sole();
    }
}
