<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LiveChatTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const TIMELINE = ['Accept' => 'application/json', 'X-Chat-Timeline' => '1'];

    private const INBOX = ['Accept' => 'application/json', 'X-Chat-Inbox' => '1'];

    public function test_new_message_is_in_the_live_inbox_and_notification_and_opens_the_correct_chat(): void
    {
        $found = Report::factory()->found()->create();
        $sender = User::factory()->create(['name' => 'Anggota Pengirim']);
        $outsider = User::factory()->create();
        $body = 'Pesan live pertama.';

        $this->actingAs($sender)->postJson(route('messages.store'), [
            'recipient_id' => $found->user_id, 'report_id' => $found->id, 'body' => $body,
        ])->assertCreated();
        $message = Message::sole();
        $open = route('messages.open', $message);
        $thread = route('reports.messages', [$found, $sender]);
        $this->actingAs($found->owner)->get(route('dashboard'), self::INBOX)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee($body)->assertSee($open)->assertSee('Buka Chat')
            ->assertSee('Pesan baru dari Anggota Pengirim')->assertDontSee('Laporan Saya');
        $this->get($open)->assertRedirect($thread);
        $this->get($thread, self::TIMELINE)->assertOk()->assertSee($body)->assertDontSee('Kembali ke laporan');

        $reply = 'Balasan live dari pemilik.';
        $this->postJson(route('messages.store'), [
            'recipient_id' => $sender->id, 'report_id' => $found->id, 'body' => $reply,
        ])->assertCreated();
        $this->get(route('dashboard'), self::INBOX)->assertOk()->assertSee('1 percakapan')->assertSee($reply)->assertSee('1 belum dibaca');
        $this->get($thread, self::TIMELINE)->assertOk()->assertSeeInOrder([$body, $reply]);
        $this->patchJson(route('messages.read', $message))->assertNoContent();
        $readAt = $message->refresh()->read_at;
        $this->assertNotNull($readAt);
        $this->travel(1)->minute();
        $this->patchJson(route('messages.read', $message))->assertNoContent();
        $this->assertTrue($message->fresh()->read_at->equalTo($readAt));
        $this->actingAs($sender)->get(route('reports.messages', $found), self::TIMELINE)->assertOk()->assertSee('Dibaca');
        $this->actingAs($outsider)->get($open)->assertNotFound();
        $this->get($thread, self::TIMELINE)->assertNotFound();
        $this->get(route('dashboard'), self::INBOX)->assertOk()->assertDontSee($body);
    }

    public function test_claim_and_legacy_direct_messages_open_separate_live_conversations(): void
    {
        $found = Report::factory()->found()->create();
        $claim = Claim::factory()->for($found, 'foundReport')->create();
        $sender = $claim->claimant;
        $direct = 'Pesan langsung dari versi sebelumnya.';
        $claimBody = 'Pesan privat pada klaim.';
        $this->actingAs($sender);
        $this->postJson(route('messages.store'), ['recipient_id' => $found->user_id, 'body' => $direct])->assertCreated();
        $this->postJson(route('messages.store'), [
            'recipient_id' => $found->user_id, 'claim_id' => $claim->id, 'body' => $claimBody,
        ])->assertCreated();

        $this->actingAs($found->owner);
        $directUrl = route('messages.direct', $sender);
        $this->get(route('messages.open', Message::whereNull('claim_id')->sole()))->assertRedirect($directUrl);
        $this->get($directUrl, self::TIMELINE)->assertOk()->assertSee($direct)->assertDontSee($claimBody);
        $claimUrl = route('claims.show', $claim);
        $this->get(route('messages.open', Message::where('claim_id', $claim->id)->sole()))->assertRedirect($claimUrl.'#percakapan');
        $this->get($claimUrl, self::TIMELINE)->assertOk()->assertSee($claimBody)->assertDontSee($direct);
    }
}
