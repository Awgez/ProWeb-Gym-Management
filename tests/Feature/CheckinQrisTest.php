<?php

namespace Tests\Feature;

use App\Models\Checkin;
use App\Models\Membership;
use App\Models\MembershipPackage;
use App\Models\User;
use App\Support\Qris;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckinQrisTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;
    private MembershipPackage $pkg;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'a@gym.com', 'password' => 'Password123', 'role' => 'admin', 'status' => 'active']);
        $this->member = User::create(['name' => 'Budi', 'email' => 'm@gym.com', 'password' => 'Password123', 'role' => 'member', 'status' => 'active']);
        $this->pkg = MembershipPackage::create(['name' => 'Basic', 'duration_months' => 1, 'price' => 250000, 'facilities' => 'Gym', 'is_active' => true]);
    }

    private function activate(?User $user = null): Membership
    {
        $payment = Membership::enroll($user ?? $this->member, $this->pkg);
        $payment->update(['status' => 'paid', 'paid_at' => now()]);
        $payment->membership->activate();

        return $payment->membership->fresh();
    }

    // ---------------------------------------------------------------- QRIS

    public function test_crc16_matches_reference_vector(): void
    {
        // Vektor uji standar CRC-16/CCITT-FALSE
        $this->assertSame('29B1', Qris::crc16('123456789'));
    }

    public function test_dynamic_qris_has_amount_dynamic_flag_and_valid_crc(): void
    {
        $payload = Qris::dynamic(250000);

        $this->assertStringContainsString('010212', $payload);          // dinamis
        $this->assertStringContainsString('5406250000', $payload);      // nominal
        $this->assertStringContainsString('5802ID', $payload);

        // CRC pada 4 karakter terakhir harus cocok dengan isi sebelumnya
        $this->assertSame(Qris::crc16(substr($payload, 0, -4)), substr($payload, -4));
        $this->assertStringContainsString('6304' . substr($payload, -4), $payload);

        $static = Qris::staticPayload();
        $this->assertStringContainsString('010211', $static);
        $this->assertSame(Qris::crc16(substr($static, 0, -4)), substr($static, -4));
    }

    public function test_dynamic_qris_uses_real_merchant_payload_when_configured(): void
    {
        // QRIS statis contoh (struktur sama dengan QRIS asli)
        $body = '00020101021126370013ID.CO.QRIS.WWW0215ID10200000000010303UME51440014ID.CO.QRIS.WWW0215ID10200000000010303UME5204581253033605802ID5910TOKO UJICOBA6007BATAM61052944463';
        $static = $body . '04' . Qris::crc16($body . '6304');
        config(['gym.qris.payload' => $static]);

        $dynamic = Qris::dynamic(75000);
        $this->assertStringContainsString('TOKO UJICOBA', $dynamic);
        $this->assertStringContainsString('540575000', $dynamic);
        $this->assertSame(Qris::crc16(substr($dynamic, 0, -4)), substr($dynamic, -4));
        $this->assertFalse(Qris::isDemo());
    }

    public function test_payment_page_shows_qris_for_open_payment_only(): void
    {
        $payment = Membership::enroll($this->member, $this->pkg);

        $this->actingAs($this->member)->get("/payments/{$payment->id}")
            ->assertOk()
            ->assertSee('payQris', false)
            ->assertSee('data-qr="' . e(Qris::dynamic((int) $payment->amount)) . '"', false)
            ->assertSee('Mode demo');

        $payment->update(['status' => 'paid', 'paid_at' => now()]);
        $this->actingAs($this->member)->get("/payments/{$payment->id}")
            ->assertOk()->assertDontSee('payQris', false);
    }

    // ---------------------------------------------------------------- Check-in

    public function test_member_checkin_page_shows_qr_code(): void
    {
        $this->actingAs($this->member)->get('/member/checkin')
            ->assertOk()
            ->assertSee($this->member->checkinCode())
            ->assertSee('Belum bisa check-in');   // belum punya membership
    }

    public function test_member_can_self_checkin_once_per_day(): void
    {
        $m = $this->activate();
        $this->actingAs($this->member);

        $this->post('/member/checkin')->assertSessionHas('success');
        $c = Checkin::first();
        $this->assertSame('self', $c->source);
        $this->assertSame($m->id, $c->membership_id);

        $this->post('/member/checkin')->assertSessionHas('error', 'Kamu sudah check-in hari ini.');
        $this->assertSame(1, Checkin::count());
    }

    public function test_self_checkin_rejected_without_active_membership_and_when_disabled(): void
    {
        $this->actingAs($this->member)->post('/member/checkin')->assertSessionHas('error');
        $this->assertSame(0, Checkin::count());

        $this->activate();
        config(['gym.self_checkin' => false]);
        $this->post('/member/checkin')->assertForbidden();
    }

    public function test_admin_scan_with_member_code(): void
    {
        $this->activate();
        $this->actingAs($this->admin);

        $this->post('/checkins/scan', ['code' => $this->member->checkinCode()])->assertSessionHas('success');
        $c = Checkin::first();
        $this->assertSame('scan', $c->source);
        $this->assertSame($this->admin->id, $c->recorded_by);

        $this->post('/checkins/scan', ['code' => strtolower($this->member->checkinCode())])
            ->assertSessionHas('error');                           // sudah check-in hari ini
        $this->post('/checkins/scan', ['code' => 'GYM-999-AAAAAAAA'])->assertSessionHas('error');
        $this->post('/checkins/scan', ['code' => ''])->assertSessionHasErrors('code');
        $this->assertSame(1, Checkin::count());
    }

    public function test_code_changes_daily_and_is_tamper_proof(): void
    {
        $today = $this->member->checkinCode();
        $yesterday = $this->member->checkinCode(today()->subDay());
        $this->assertNotSame($today, $yesterday);
        $this->assertSame($this->member->id, User::findByCheckinCode($today)->id);
        $this->assertNull(User::findByCheckinCode($yesterday));

        // kode member lain dengan tanda tangan salah
        $this->assertNull(User::findByCheckinCode("GYM-{$this->member->id}-DEADBEEF"));
        // admin bukan member -> tidak bisa check-in dengan kodenya
        $this->assertNull(User::findByCheckinCode($this->admin->checkinCode()));
    }

    public function test_only_members_see_member_checkin_and_only_admin_can_scan(): void
    {
        $this->actingAs($this->admin)->get('/member/checkin')->assertForbidden();
        $this->actingAs($this->member)->post('/checkins/scan', ['code' => 'x'])->assertForbidden();
    }
}
