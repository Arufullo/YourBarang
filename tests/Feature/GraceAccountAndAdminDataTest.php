<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class GraceAccountAndAdminDataTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_profile_and_activity_share_account_stats_and_keep_their_own_content(): void
    {
        $user = User::factory()->create(['name' => 'Anggota Kampus']);
        $report = Report::factory()->lost()->for($user, 'owner')->create(['title' => 'Dompet hilang milik saya']);
        Report::factory()->create();
        $this->actingAs($user);

        $profile = $this->get(route('profile.show'))->assertOk()
            ->assertSeeInOrder(['Anggota Kampus', 'Total Laporan', 'Barang Ketemu', 'Klaim Diajukan', 'Klaim Masuk', 'Navigasi akun', 'Ubah Nama Akun', 'Ubah Kata Sandi'])
            ->assertDontSee('Laporan Terbaru Saya')
            ->assertDontSee($report->title);
        $activity = $this->get(route('dashboard'))->assertOk()
            ->assertSeeInOrder(['Anggota Kampus', 'Total Laporan', 'Navigasi akun', 'Laporan Saya', $report->title])
            ->assertSee('Klaim dan Pengambilan')
            ->assertDontSee('Laporan Terbaru Saya')
            ->assertDontSee('Ubah Nama Akun');

        $this->assertSame(1, $profile->viewData('stats')['total_reports']);
        $this->assertSame($profile->viewData('stats'), $activity->viewData('stats'));
    }

    public function test_login_and_registration_offer_password_visibility(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('aria-controls="password"', false);
        $this->get(route('register'))->assertOk()->assertSee('aria-controls="password password_confirmation"', false);
    }

    public function test_admin_can_suspend_and_reactivate_a_user(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $credentials = ['email' => $member->email, 'password' => 'password'];
        $accountsUrl = route('admin.accounts.index');
        $statusUrl = route('admin.accounts.update', $member);

        $this->actingAs($admin)->get($accountsUrl)->assertOk()->assertSee($member->email);
        $this->from($accountsUrl)->patch($statusUrl, ['active' => '0'])->assertRedirect($accountsUrl);
        $this->assertFalse($member->fresh()->active);
        $this->patch(route('admin.accounts.update', $admin), ['active' => '0'])->assertForbidden();
        $otherAdmin = User::factory()->admin()->create();
        $this->patch(route('admin.accounts.update', $otherAdmin), ['active' => '0'])->assertRedirect($accountsUrl);
        $this->actingAs($otherAdmin->fresh())->get($accountsUrl)->assertRedirect(route('login'));

        $this->actingAs($member->fresh())->patch(route('profile.update'), ['name' => 'Nama baru'])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame($member->name, $member->fresh()->name);
        $this->from(route('login'))->post(route('login'), $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->get(route('reports.index'))->assertOk();

        $this->actingAs($admin)->from($accountsUrl)->patch($statusUrl, ['active' => '1'])->assertRedirect($accountsUrl);
        $this->assertTrue($member->fresh()->active);
        $this->post(route('logout'))->assertRedirect(route('reports.index'));
        $this->post(route('login'), $credentials)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($member);
    }

    public function test_regular_users_cannot_manage_accounts_or_lookup_data(): void
    {
        $member = User::factory()->create();
        $this->get(route('admin.accounts.index'))->assertRedirect(route('login'));
        $this->actingAs($member)->get(route('admin.accounts.index'))->assertForbidden();
        $this->patch(route('admin.accounts.update', $member), ['active' => '0'])->assertForbidden();
        $this->get(route('admin.lookups.index', 'kategori'))->assertForbidden();
        $this->post(route('admin.lookups.store', 'area'), ['name' => 'Lobi', 'active' => '1'])->assertForbidden();
        $this->patch(route('admin.lookups.update', ['kategori', Category::firstOrFail()]), ['name' => 'Lobi', 'active' => '0'])
            ->assertForbidden();
    }

    public function test_inactive_lookup_values_are_retained_on_existing_reports_but_unavailable_for_new_reports(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $this->actingAs($admin);

        foreach (['kategori' => Category::class, 'area' => Area::class] as $lookup => $model) {
            $list = route('admin.lookups.index', $lookup);
            $create = route('admin.lookups.store', $lookup);
            $data = ['name' => "Contoh $lookup", 'active' => '1'];

            $this->post($create, $data)->assertRedirect($list);
            $this->get($list)->assertOk()->assertSee($data['name']);
            $this->from($list)->post($create, $data)->assertSessionHasErrors('name');
            $record = $model::where('name', $data['name'])->sole();
            $this->get(route('admin.lookups.index', [$lookup, $record]))->assertOk()->assertSee($data['name']);
            $this->patch(route('admin.lookups.update', [$lookup, $record]), [
                'name' => "Lama $lookup",
                'active' => '0',
            ])->assertRedirect($list);
            $this->get($list)->assertSee("Lama $lookup");
        }

        $category = Category::where('name', 'Lama kategori')->sole();
        $area = Area::where('name', 'Lama area')->sole();
        $report = Report::factory()->lost()->for($owner, 'owner')->create([
            'category_id' => $category->id,
            'area_id' => $area->id,
        ]);
        $data = [
            'kind' => Report::LOST,
            'title' => 'Dompet lama',
            'description' => 'Dompet hitam hilang di kampus.',
            'occurred_on' => now('Asia/Jakarta')->toDateString(),
            'category_id' => $category->id,
            'area_id' => $area->id,
        ];

        $this->actingAs($owner)->get(route('reports.create'))->assertDontSee('Lama kategori')->assertDontSee('Lama area');
        $this->post(route('reports.store'), $data)->assertSessionHasErrors(['category_id', 'area_id']);
        $this->get(route('reports.edit', $report))->assertSee('Lama kategori')->assertSee('Lama area');
        $this->patch(route('reports.update', $report), $data)->assertRedirect(route('reports.show', $report));
        $this->get(route('reports.show', $report))->assertOk()->assertSee('Dompet lama');
    }
}
