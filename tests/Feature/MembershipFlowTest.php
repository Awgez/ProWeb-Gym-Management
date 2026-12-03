<?php

namespace Tests\Feature;

use App\Models\Checkin;
use App\Models\Membership;
use App\Models\MembershipPackage;
use App\Models\Payment;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MembershipFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;
    private MembershipPackage $pkg;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::create(['name' => 'Admin', 'email' => 'a@gym.com', 'password' => 'Password123', 'role' => 'admin', 'status' => 'active']);
        $this->member = User::create(['name' => 'Budi', 'email' => 'm@gym.com', 'password' => 'Password123', 'role' => 'member', 'status' => 'active']);
        $this->pkg = MembershipPackage::create(['name' => 'Basic', 'duration_months' => 1, 'price' => 250000, 'facilities' => "Gym\nLocker", 'is_active' => true]);
    }

    private function paidMembership(?User $user = null, ?MembershipPackage $pkg = null): Membership
    {
        $payment = Membership::enroll($user ?? $this->member, $pkg ?? $this->pkg);
        $payment->update(['status' => 'paid', 'paid_at' => now()]);
        $payment->membership->activate();

        return $payment->membership->fresh();
    }

    public function test_package_crud_and_delete_guard(): void
    {
        $this->actingAs($this->admin);
        $this->post('/packages', ['name' => 'Gold', 'duration_months' => 3, 'price' => 650000, 'facilities' => 'x', 'is_active' => 1])
            ->assertRedirect(route('packages.index'));
        $gold = MembershipPackage::where('name', 'Gold')->first();

        $this->put("/packages/{$gold->id}", ['name' => 'Gold', 'duration_months' => 3, 'price' => 700000])->assertRedirect();
        $this->assertSame(700000, $gold->fresh()->price);
        $this->assertFalse($gold->fresh()->is_active);   // checkbox tidak dikirim = tidak ditawarkan

        $this->post('/packages', ['name' => 'Bad', 'duration_months' => 5, 'price' => 1])->assertSessionHasErrors('duration_months');

        $this->paidMembership();                          // paket Basic sedang dipakai
        $this->delete("/packages/{$this->pkg->id}")->assertSessionHas('error');
        $this->assertNotSoftDeleted($this->pkg);

        $this->delete("/packages/{$gold->id}")->assertRedirect(route('packages.index'));
        $this->assertSoftDeleted($gold);
    }

    public function test_admin_enroll_creates_pending_membership_and_invoice(): void
    {
        $this->actingAs($this->admin)->post('/memberships', [
            'user_id' => $this->member->id, 'package_id' => $this->pkg->id, 'method' => 'transfer',
        ])->assertRedirect();

        $m = Membership::first();
        $this->assertSame('pending', $m->status);
        $p = Payment::first();
        $this->assertSame(250000, $p->amount);
        $this->assertMatchesRegularExpression('/^INV-\d{8}-\d{4}$/', $p->invoice_number);

        // tidak boleh dobel pending
        $this->post('/memberships', ['user_id' => $this->member->id, 'package_id' => $this->pkg->id, 'method' => 'transfer'])
            ->assertSessionHas('error');
        $this->assertSame(1, Membership::count());
    }

    public function test_full_payment_flow_activates_membership_with_auto_end_date(): void
    {
        // member beli
        $this->actingAs($this->member)->post("/member/packages/{$this->pkg->id}/buy")->assertRedirect();
        $payment = Payment::first();

        // upload bukti (salah tipe file ditolak)
        $this->post("/payments/{$payment->id}/proof", ['proof' => UploadedFile::fake()->create('x.exe', 10)])->assertSessionHasErrors('proof');
        $this->post("/payments/{$payment->id}/proof", ['proof' => UploadedFile::fake()->image('bukti.jpg')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists($payment->fresh()->proof_path);

        // member tidak boleh verifikasi
        $this->patch("/payments/{$payment->id}/verify", ['status' => 'paid'])->assertForbidden();

        // admin tolak -> wajib catatan
        $this->actingAs($this->admin);
        $this->patch("/payments/{$payment->id}/verify", ['status' => 'rejected'])->assertSessionHasErrors('note');
        $this->patch("/payments/{$payment->id}/verify", ['status' => 'rejected', 'note' => 'Buram']);
        $this->assertSame('rejected', $payment->fresh()->status);

        // member upload ulang -> kembali pending
        $this->actingAs($this->member)->post("/payments/{$payment->id}/proof", ['proof' => UploadedFile::fake()->image('b2.png')]);
        $this->assertSame('pending', $payment->fresh()->status);

        // admin lunas -> membership aktif, tanggal otomatis
        $this->actingAs($this->admin)->patch("/payments/{$payment->id}/verify", ['status' => 'paid']);
        $m = Membership::first();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('active', $m->status);
        $this->assertTrue($m->start_date->isToday());
        $this->assertTrue($m->end_date->equalTo(today()->addMonthsNoOverflow(1)));
        $this->assertSame('active', $m->display_status);

        // final: tidak bisa diverifikasi / dibatalkan lagi
        $this->patch("/payments/{$payment->id}/verify", ['status' => 'rejected', 'note' => 'x'])->assertSessionHas('error');
        $this->patch("/payments/{$payment->id}/cancel")->assertSessionHas('error');
    }

    public function test_payment_access_control_and_invoice(): void
    {
        $payment = Membership::enroll($this->member, $this->pkg);
        $other = User::create(['name' => 'Lain', 'email' => 'o@gym.com', 'password' => 'Password123', 'role' => 'member', 'status' => 'active']);

        $this->actingAs($other)->get("/payments/{$payment->id}")->assertForbidden();
        $this->get("/payments/{$payment->id}/invoice")->assertForbidden();
        $this->actingAs($this->member)->get("/payments/{$payment->id}/invoice")->assertOk()->assertSee($payment->invoice_number)->assertSee('Belum lunas');
        $this->actingAs($this->admin)->get('/payments')->assertOk()->assertSee($payment->invoice_number);
    }

    public function test_payment_method_cancel_and_delete_proof(): void
    {
        $this->actingAs($this->admin);
        $payment = Membership::enroll($this->member, $this->pkg);

        $this->patch("/payments/{$payment->id}/method", ['method' => 'cash'])->assertSessionHasNoErrors();
        $this->assertSame('cash', $payment->fresh()->method);

        $this->post("/payments/{$payment->id}/proof", ['proof' => UploadedFile::fake()->image('b.jpg')]);
        $path = $payment->fresh()->proof_path;
        $this->delete("/payments/{$payment->id}/proof");
        $this->assertNull($payment->fresh()->proof_path);
        Storage::disk('public')->assertMissing($path);

        // transfer tanpa bukti tidak bisa dilunasi
        $this->patch("/payments/{$payment->id}/method", ['method' => 'transfer']);
        $this->patch("/payments/{$payment->id}/verify", ['status' => 'paid'])->assertSessionHas('error');

        $this->patch("/payments/{$payment->id}/cancel");
        $this->assertSame('cancelled', $payment->fresh()->status);
        $this->assertSame('cancelled', $payment->membership->fresh()->status);
    }

    public function test_status_labels_renew_freeze_cancel(): void
    {
        $m = $this->paidMembership();
        $this->assertSame('active', $m->display_status);

        $m->update(['end_date' => today()->addDays(3)]);
        $this->assertSame('expiring', $m->fresh()->display_status);

        $m->update(['end_date' => today()->subDay()]);
        $this->assertSame('expired', $m->fresh()->display_status);

        // freeze: end_date bertambah sebanyak hari beku
        $m->update(['end_date' => today()->addDays(20)]);
        $this->actingAs($this->admin)->patch("/memberships/{$m->id}/freeze");
        $m->refresh();
        $this->assertSame('frozen', $m->status);
        $m->update(['frozen_at' => today()->subDays(5)]);
        $this->patch("/memberships/{$m->id}/unfreeze");
        $m->refresh();
        $this->assertSame('active', $m->status);
        $this->assertTrue($m->end_date->equalTo(today()->addDays(25)));

        // perpanjang -> membership baru pending, mulai setelah yang lama berakhir
        $this->post("/memberships/{$m->id}/renew")->assertRedirect();
        $renewal = Membership::where('status', 'pending')->first();
        $this->assertNotNull($renewal);
        $renewal->payments->first()->update(['status' => 'paid']);
        $renewal->activate();
        $this->assertTrue($renewal->fresh()->start_date->equalTo($m->end_date->copy()->addDay()));

        // batal
        $this->delete("/memberships/{$m->id}");
        $this->assertSame('cancelled', $m->fresh()->status);
    }

    public function test_checkin_rules_crud(): void
    {
        $this->actingAs($this->admin);

        // belum punya membership
        $this->post('/checkins', ['user_id' => $this->member->id])->assertSessionHas('error');
        $this->assertSame(0, Checkin::count());

        // pending belum cukup
        $payment = Membership::enroll($this->member, $this->pkg);
        $this->post('/checkins', ['user_id' => $this->member->id])->assertSessionHas('error');

        // aktif -> boleh, tapi tidak dobel di hari yang sama
        $payment->update(['status' => 'paid', 'paid_at' => now()]);
        $payment->membership->activate();
        $this->post('/checkins', ['user_id' => $this->member->id, 'note' => 'pagi'])->assertSessionHas('success');
        $this->post('/checkins', ['user_id' => $this->member->id])->assertSessionHas('error');
        $this->assertSame(1, Checkin::count());

        // koreksi & hapus
        $c = Checkin::first();
        $this->put("/checkins/{$c->id}", ['user_id' => $this->member->id, 'checked_in_at' => now()->subHour()->format('Y-m-d H:i'), 'note' => 'koreksi'])
            ->assertSessionHas('success');
        $this->assertSame('koreksi', $c->fresh()->note);
        $this->delete("/checkins/{$c->id}");
        $this->assertSame(0, Checkin::count());

        // member beku -> ditolak
        $payment->membership->freeze();
        $this->post('/checkins', ['user_id' => $this->member->id])->assertSessionHas('error');
    }

    public function test_booking_requires_active_membership(): void
    {
        $this->actingAs($this->member)->get('/member/classes')->assertOk();
        $class = \App\Models\GymClass::create([
            'name' => 'Yoga', 'category' => 'Yoga', 'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHour(),
            'quota' => 5, 'status' => 'open',
        ]);

        $this->post("/member/classes/{$class->id}/booking")->assertSessionHas('error');
        $this->assertSame(0, \App\Models\ClassBooking::count());

        $this->paidMembership();
        $this->post("/member/classes/{$class->id}/booking")->assertSessionHas('success');
        $this->assertSame(1, \App\Models\ClassBooking::count());
    }

    public function test_reports_dashboard_and_pages_render(): void
    {
        $this->paidMembership();
        $this->actingAs($this->admin);
        Checkin::create(['user_id' => $this->member->id, 'checked_in_at' => now(), 'recorded_by' => $this->admin->id]);

        foreach (['/admin/dashboard', '/reports', '/packages', '/packages/create', "/packages/{$this->pkg->id}/edit",
                  '/memberships', '/memberships/create', '/payments', '/checkins',
                  '/reports?from=' . today()->subDays(6)->toDateString() . '&to=' . today()->toDateString()] as $url) {
            $this->get($url)->assertOk();
        }

        // laporan: simpan, lihat, kedaluwarsa dihapus
        $this->post('/reports', ['type' => 'revenue', 'from' => today()->subDays(6)->toDateString(), 'to' => today()->toDateString()])
            ->assertSessionHas('success');
        $r = Report::first();
        $this->assertSame(250000, $r->data['summary']['revenue']);
        $this->get("/reports/{$r->id}")->assertOk()->assertSee('250.000');

        $old = Report::create(['type' => 'visits', 'period_start' => today(), 'period_end' => today(), 'data' => ['summary' => ['visits' => 0, 'unique_visitors' => 0, 'revenue' => 0, 'transactions' => 0], 'daily' => [], 'top_packages' => [], 'popular_classes' => []],
            'expires_at' => now()->subDay()]);
        $this->delete('/reports-expired');
        $this->assertNull(Report::find($old->id));
        $this->assertNotNull(Report::find($r->id));

        $this->post('/reports', ['type' => 'revenue', 'from' => '2026-01-10', 'to' => '2026-01-01'])->assertSessionHasErrors('to');

        // member: halaman member render & admin-only ditolak
        $this->actingAs($this->member);
        foreach (['/member/dashboard', '/member/packages', '/member/memberships', '/payments'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['/packages', '/memberships', '/checkins', '/reports'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_demo_seeder_runs(): void
    {
        $this->seed(\Database\Seeders\DemoDataSeeder::class);
        $this->assertGreaterThan(5, Payment::where('status', 'paid')->count());
        $this->assertGreaterThan(10, Checkin::count());
        $this->seed(\Database\Seeders\DemoDataSeeder::class);   // idempotent
        $this->assertSame(1, Payment::where('user_id', User::where('email', 'budi@gym.com')->value('id'))->count());
    }

    public function test_uploaded_images_render_with_current_host_and_class_edit_shows_photo(): void
    {
        // URL gambar memakai host yang sedang dipakai (bukan APP_URL), format path /storage/...
        $this->member->update(['profile_photo_path' => 'profile-photos/a.jpg']);
        $this->assertSame(asset('storage/profile-photos/a.jpg'), $this->member->fresh()->profile_photo_url);

        $payment = Membership::enroll($this->member, $this->pkg);
        $payment->update(['proof_path' => 'payment-proofs/b.png']);
        $this->assertSame(asset('storage/payment-proofs/b.png'), $payment->fresh()->proof_url);

        $class = \App\Models\GymClass::create([
            'name' => 'Yoga', 'category' => 'Yoga', 'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHour(),
            'quota' => 5, 'status' => 'open', 'photo' => 'classes/c.jpg',
        ]);
        $this->actingAs($this->admin)->get("/classes/{$class->id}/edit")
            ->assertOk()
            ->assertSee('storage/classes/c.jpg', false)
            ->assertDontSee('<<form', false);
    }

    public function test_oversized_upload_shows_clear_message(): void
    {
        $this->actingAs($this->member)->put('/profile', [
            'name' => 'Budi', 'email' => $this->member->email,
            'photo' => UploadedFile::fake()->image('besar.jpg')->size(3000),
        ])->assertSessionHasErrors(['photo' => 'Ukuran foto maksimal 2 MB.']);
    }
}
