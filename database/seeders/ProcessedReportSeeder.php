<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Handover;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ClaimUpdate;
use App\Notifications\MessageReceived;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ProcessedReportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Data proses demo hanya untuk lingkungan lokal atau pengujian.');
        }

        DB::transaction(function (): void {
            $admin = User::firstOrCreate(['email' => 'admin.demo@yourbarang.test'], [
                'name' => 'Admin Demo', 'password' => 'DemoBarang123!', 'role' => 'admin',
            ]);
            $finder = User::firstOrCreate(['email' => 'penemu.demo@yourbarang.test'], [
                'name' => 'Penemu Demo', 'password' => 'DemoBarang123!',
            ]);
            $claimant = User::firstOrCreate(['email' => 'pencari.demo@yourbarang.test'], [
                'name' => 'Pencari Demo', 'password' => 'DemoBarang123!',
            ]);
            $finder = User::lockForUpdate()->findOrFail($finder->id);
            $category = Category::where('active', true)->firstOrFail();
            $area = Area::where('active', true)->firstOrFail();

            $scenarios = [
                'menunggu' => 'Dompet menunggu pemeriksaan',
                'ditolak' => 'Dompet dengan klaim ditolak',
                'jadwal' => 'Dompet dengan jadwal disepakati',
                'satu-konfirmasi' => 'Dompet menunggu konfirmasi penerima',
                'selesai' => 'Dompet selesai diserahkan',
                'arsip' => 'Dompet selesai dan diarsipkan',
            ];

            foreach ($scenarios as $stage => $title) {
                $title = '[Demo Proses] '.$title;
                if ($finder->reports()->where('title', $title)->exists()) {
                    continue;
                }

                $attributes = [
                    'title' => $title,
                    'category_id' => $category->id,
                    'area_id' => $area->id,
                    'occurred_on' => now('Asia/Jakarta')->subDays(3)->toDateString(),
                ];
                $lost = Report::factory()->lost()->for($claimant, 'owner')->create($attributes);
                $found = Report::factory()->found()->for($finder, 'owner')->create($attributes + [
                    'private_details' => 'Stiker nama Pencari Demo di bagian dalam.',
                ]);
                $factory = Claim::factory()->for($found, 'foundReport')->for($lost, 'lostReport')->for($claimant, 'claimant');
                $claim = match ($stage) {
                    'menunggu' => $factory->create(),
                    'ditolak' => $factory->rejected()->create(),
                    default => $factory->approved()->create(),
                };

                if ($claim->status === Claim::APPROVED) {
                    $schedule = Handover::factory()->for($claim, 'claim');
                    if (in_array($stage, ['selesai', 'arsip'], true)) {
                        $schedule->completed()->create();
                    } else {
                        $schedule->accepted()->create([
                            'finder_confirmed_at' => $stage === 'satu-konfirmasi' ? now() : null,
                        ]);
                    }
                }

                if ($stage === 'arsip') {
                    foreach ([$lost, $found] as $report) {
                        $report->changeStatus(Report::ARCHIVED, $admin->id, 'Data demo: laporan selesai diarsipkan oleh admin.');
                    }
                }

                foreach ([$finder, $claimant] as $recipient) {
                    $recipient->notify(new ClaimUpdate($claim->id, $title, 'Status contoh: '.$stage.'.'));
                }
                $message = Message::factory()->create(['claim_id' => $claim->id, 'read_at' => now()]);
                $reply = Message::factory()->create([
                    'claim_id' => $claim->id,
                    'sender_id' => $finder->id,
                    'recipient_id' => $claimant->id,
                    'body' => 'Terima kasih. Silakan cek perkembangan klaim dan jadwal di dashboard.',
                ]);
                $notification = new MessageReceived($message, $claimant->name);
                $notification->id = (string) Str::uuid();
                $finder->notify($notification);
                $finder->notifications()->findOrFail($notification->id)->markAsRead();
                $claimant->notify(new MessageReceived($reply, $finder->name));
            }
        });
    }
}
