<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_creates_photographed_reports_for_each_member_and_refreshes_older_demo_data(): void
    {
        Storage::fake('local');
        $reporter = User::factory()->create([
            'email' => 'anggota1@yourbarang.test',
            'password' => 'SandiDemoYangDiubah!',
        ]);
        $oldReport = Report::factory()->for($reporter, 'owner')->lost()->create([
            'title' => 'Dompet hitam hilang',
            'description' => 'Deskripsi yang sudah diubah pemilik.',
        ]);
        $this->seed();
        $found = $reporter->reports()->where('kind', Report::FOUND)->sole();
        $found->update(['photo' => 'reports/foto-pilihan-pemilik.jpg']);
        Storage::disk('local')->put('reports/foto-pilihan-pemilik.jpg', file_get_contents(database_path('seeders/demo/item-02.jpg')));

        $this->seed();

        $this->assertDatabaseCount('users', 6);
        $this->assertSame(5, User::where('role', 'user')->count());
        $admin = User::where('role', 'admin')->sole();
        $this->assertSame('admin.demo@yourbarang.test', $admin->email);
        $this->assertTrue(Hash::check('DemoBarang123!', $admin->password));
        $this->assertTrue(Hash::check('SandiDemoYangDiubah!', $reporter->refresh()->password));
        $this->assertDatabaseCount('reports', 10);
        $this->assertDatabaseCount('status_events', 10);
        $this->assertSame('Deskripsi yang sudah diubah pemilik.', $oldReport->refresh()->description);
        $this->assertSame('demo/item-01.jpg', $oldReport->photo);
        $this->assertSame('reports/foto-pilihan-pemilik.jpg', $found->refresh()->photo);
        foreach (User::where('role', 'user')->with('reports')->get() as $member) {
            $this->assertSame([Report::LOST, Report::FOUND], $member->reports->sortBy('id')->pluck('kind')->all());
            foreach ($member->reports as $report) {
                $this->assertSame(Report::ACTIVE, $report->status);
                Storage::disk('local')->assertExists($report->photo);
            }
        }

        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk();
        $this->get(route('reports.index'))->assertOk()->assertSee('Dompet hitam hilang')->assertSee('Botol biru ditemukan');
        $this->get(route('reports.photo', $oldReport))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }
}
