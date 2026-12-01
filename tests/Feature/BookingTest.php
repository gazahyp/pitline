<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use DatabaseTransactions;

    private function user(string $role = 'user'): User
    {
        $u = User::create(['name' => 'Tes '.$role, 'email' => $role.uniqid().'@example.test', 'password' => 'rahasia123']);
        $u->role = $role;
        $u->save();

        return $u;
    }

    private function shop(): Shop
    {
        return Shop::create([
            'name' => 'Bengkel Tes '.uniqid(),
            'area' => 'Batam Centre',
            'address' => 'Jl. Tes No. 1',
            'rating' => 4.8,
            'reviews' => 10,
            'distance_km' => 1.5,
            'hours' => '08.00–17.00',
            'image' => 'shop1.jpg',
            'tags' => ['Honda', 'Yamaha'],
            'is_active' => true,
        ]);
    }

    public function test_user_can_book_and_cancel_and_double_slot_is_blocked(): void
    {
        $u = $this->user();
        $shop = $this->shop();
        $data = ['shop_id' => $shop->id, 'date' => today()->addDay()->toDateString(), 'time' => '09:30', 'services' => ['rutin', 'oli'], 'motor' => 'Beat', 'plate' => 'bp 1 a'];

        $this->actingAs($u)->post('/bookings', $data)->assertRedirect();
        $b = Booking::where('user_id', $u->id)->firstOrFail();
        $this->assertSame(85000, $b->total);
        $this->assertSame('BP 1 A', $b->plate);

        $this->actingAs($this->user())->post('/bookings', $data)->assertSessionHas('toast');
        $this->assertSame(1, Booking::whereDate('date', $data['date'])->where('shop_id', $shop->id)->where('time', '09:30')->count());

        $this->actingAs($u)->get('/akun')->assertOk()->assertSee($b->code);
        $this->actingAs($u)->patch("/bookings/{$b->id}/cancel")->assertRedirect();
        $this->assertSame('cancelled', $b->fresh()->status);

        // slot yang dibatalkan boleh dipesan lagi
        $this->actingAs($this->user())->post('/bookings', $data)->assertRedirect();
    }

    public function test_user_can_edit_confirmed_booking_and_slot_conflicts_are_checked(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $shop = $this->shop();
        $day1 = today()->addDay()->toDateString();
        $day2 = today()->addDays(2)->toDateString();

        $this->actingAs($owner)->post('/bookings', [
            'shop_id' => $shop->id, 'date' => $day1, 'time' => '09:30',
            'services' => ['rutin'], 'motor' => 'Yamaha NMAX', 'plate' => 'bp 1234',
        ])->assertRedirect();
        $booking = Booking::where('user_id', $owner->id)->firstOrFail();

        // Booking lain di bengkel yang sama pada slot berbeda
        $this->actingAs($other)->post('/bookings', [
            'shop_id' => $shop->id, 'date' => $day2, 'time' => '11:30',
            'services' => ['oli'], 'motor' => 'Vario', 'plate' => 'BP 9999 XX',
        ])->assertRedirect();

        // Slot milik sendiri diabaikan saat edit, slot milik orang lain tetap terblokir
        $slots = $this->actingAs($owner)->getJson("/shops/{$shop->id}/slots?ignore={$booking->id}")->assertOk()->json();
        $this->assertNotContains("{$day1} 09:30", $slots);
        $this->assertContains("{$day2} 11:30", $slots);

        // Halaman /akun menampilkan tombol Edit untuk booking confirmed
        $this->actingAs($owner)->get('/akun')->assertOk()->assertSee('data-edit-booking', false);

        // Tidak boleh pindah ke slot yang sudah diambil orang lain
        $this->actingAs($owner)->patch("/bookings/{$booking->id}", [
            'date' => $day2, 'time' => '11:30',
            'services' => ['cvt'], 'motor' => 'Beat', 'plate' => 'bp 5678 ab',
        ])->assertSessionHas('toast');
        $this->assertSame('09:30', $booking->fresh()->time);

        // Berhasil ubah jadwal, layanan, motor, dan plat nomor
        $this->actingAs($owner)->patch("/bookings/{$booking->id}", [
            'date' => $day2, 'time' => '14:30',
            'services' => ['cvt', 'oli'], 'motor' => 'Honda Beat 2022', 'plate' => 'bp 5678 ab',
        ])->assertRedirect(route('account'))->assertSessionHas('toast');

        $booking->refresh();
        $this->assertSame($day2, $booking->date->toDateString());
        $this->assertSame('14:30', $booking->time);
        $this->assertSame(['cvt', 'oli'], $booking->services);
        $this->assertSame(95000, $booking->total);
        $this->assertSame('Honda Beat 2022', $booking->motor);
        $this->assertSame('BP 5678 AB', $booking->plate);

        // Pengguna lain tidak bisa mengedit
        $this->actingAs($other)->patch("/bookings/{$booking->id}", [
            'date' => $day2, 'time' => '15:30',
            'services' => ['oli'], 'motor' => 'Vario', 'plate' => 'BP 1111',
        ])->assertForbidden();

        // Booking yang sudah dikerjakan/selesai/batal tidak bisa diedit
        $booking->update(['status' => 'done']);
        $this->actingAs($owner)->patch("/bookings/{$booking->id}", [
            'date' => $day2, 'time' => '15:30',
            'services' => ['oli'], 'motor' => 'Vario', 'plate' => 'BP 1111',
        ])->assertStatus(422);
    }

    public function test_booking_payment_methods_create_edit_display_and_filter(): void
    {
        $user = $this->user();
        $admin = $this->user('admin');
        $shop = $this->shop();
        $day = today()->addDay()->toDateString();

        // Metode pembayaran tidak valid ditolak
        $this->actingAs($user)->post('/bookings', [
            'shop_id' => $shop->id, 'date' => $day, 'time' => '09:30',
            'services' => ['rutin'], 'motor' => 'Beat', 'plate' => 'BP 1010 AA',
            'payment_method' => 'crypto',
        ])->assertSessionHasErrors('payment_method');

        // Buat booking dengan QRIS -> langsung diarahkan ke halaman bayar
        $resp = $this->actingAs($user)->post('/bookings', [
            'shop_id' => $shop->id, 'date' => $day, 'time' => '09:30',
            'services' => ['rutin'], 'motor' => 'Beat', 'plate' => 'BP 1010 AA',
            'payment_method' => 'qris',
        ]);

        $booking = Booking::where('user_id', $user->id)->firstOrFail();
        $resp->assertRedirect(route('bookings.pay', $booking));
        $this->assertSame('qris', $booking->payment_method);
        $this->assertSame('unpaid', $booking->payment_status);

        $this->actingAs($user)->get('/akun')->assertOk()->assertSee('Belum bayar')->assertSee(route('bookings.pay', $booking));
        $this->actingAs($user)->get("/bookings/{$booking->id}/bayar")->assertOk()->assertSee('QRIS')->assertSee('Kode QRIS untuk booking');
        $this->actingAs($user)->get("/bookings/{$booking->id}/tiket")->assertOk()->assertSee('Pembayaran: QRIS');

        // Ubah ke Debit
        $this->actingAs($user)->patch("/bookings/{$booking->id}", [
            'date' => $day, 'time' => '09:30',
            'services' => ['rutin'], 'motor' => 'Beat', 'plate' => 'BP 1010 AA',
            'payment_method' => 'debit',
        ])->assertRedirect(route('account'));

        $this->assertSame('debit', $booking->fresh()->payment_method);
        $this->actingAs($user)->get("/bookings/{$booking->id}/tiket")->assertOk()->assertSee('Pembayaran: Debit');

        // Filter di admin bookings
        $this->actingAs($admin)->get('/admin/bookings?payment_method=debit')->assertOk()->assertSee($booking->code);
        $this->actingAs($admin)->get("/admin/bookings?q={$booking->code}&payment_method=cash")->assertOk()->assertSee('Tidak ada booking yang cocok.');
    }

    public function test_payment_page_qris_debit_and_cash_checkout(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $shop = $this->shop();
        $day = today()->addDay()->toDateString();

        // Booking 1: bayar lewat Debit (validasi kartu & mask 4 digit)
        $this->actingAs($owner)->post('/bookings', [
            'shop_id' => $shop->id, 'date' => $day, 'time' => '09:30',
            'services' => ['rutin'], 'motor' => 'NMAX', 'plate' => 'BP 2020 BB',
            'payment_method' => 'debit',
        ]);
        $b1 = Booking::where('user_id', $owner->id)->latest('id')->firstOrFail();

        // Orang lain tidak bisa buka/bayar booking milik owner
        $this->actingAs($other)->get("/bookings/{$b1->id}/bayar")->assertForbidden();
        $this->actingAs($other)->post("/bookings/{$b1->id}/bayar", ['payment_method' => 'cash'])->assertForbidden();

        // Debit tanpa nomor kartu yang valid ditolak
        $this->actingAs($owner)->post("/bookings/{$b1->id}/bayar", [
            'payment_method' => 'debit',
            'card_holder' => 'Gaza',
            'card_number' => '123',
            'card_exp' => '08/29',
            'card_cvv' => '123',
        ])->assertSessionHasErrors('card_number');

        // Debit valid -> status Lunas, referensi hanya 4 digit terakhir
        $this->actingAs($owner)->post("/bookings/{$b1->id}/bayar", [
            'payment_method' => 'debit',
            'card_holder' => 'Gaza',
            'card_number' => '4532 8810 2234 5678',
            'card_exp' => '08/29',
            'card_cvv' => '123',
        ])->assertRedirect(route('account'));

        $b1->refresh();
        $this->assertTrue($b1->isPaid());
        $this->assertSame('DEBIT-****5678', $b1->payment_ref);
        $this->actingAs($owner)->get("/bookings/{$b1->id}/bayar")->assertOk()->assertSee('Pembayaran Lunas')->assertSee('DEBIT-****5678');

        // Booking 2: pilih Cash -> tetap Belum bayar sampai dikonfirmasi admin; masih bisa beralih ke QRIS
        $this->actingAs($owner)->post('/bookings', [
            'shop_id' => $shop->id, 'date' => $day, 'time' => '10:30',
            'services' => ['oli'], 'motor' => 'Beat', 'plate' => 'BP 3030 CC',
            'payment_method' => 'qris',
        ]);
        $b2 = Booking::where('user_id', $owner->id)->latest('id')->firstOrFail();
        $this->actingAs($owner)->post("/bookings/{$b2->id}/bayar", ['payment_method' => 'cash'])->assertRedirect(route('account'));
        $b2->refresh();
        $this->assertFalse($b2->isPaid());
        $this->assertSame('cash', $b2->payment_method);
        $this->assertNull($b2->paid_at);

        // Admin menandai pembayaran Cash menjadi Lunas
        $admin = $this->user('admin');
        $this->actingAs($admin)->patch("/admin/bookings/{$b2->id}", ['payment_status' => 'paid'])->assertRedirect();
        $b2->refresh();
        $this->assertTrue($b2->isPaid());
        $this->assertSame('CASH-KASIR', $b2->payment_ref);

        // Booking 3: bayar lewat QRIS -> langsung Lunas
        $this->actingAs($owner)->post('/bookings', [
            'shop_id' => $shop->id, 'date' => $day, 'time' => '11:30',
            'services' => ['oli'], 'motor' => 'Vario', 'plate' => 'BP 4040 DD',
            'payment_method' => 'cash',
        ]);
        $b3 = Booking::where('user_id', $owner->id)->latest('id')->firstOrFail();
        $this->actingAs($owner)->post("/bookings/{$b3->id}/bayar", ['payment_method' => 'qris'])->assertRedirect(route('account'));
        $b3->refresh();
        $this->assertTrue($b3->isPaid());
        $this->assertSame('qris', $b3->payment_method);
        $this->assertStringStartsWith('QRIS-', $b3->payment_ref);
    }

    public function test_admin_receives_notification_when_user_books_and_can_mark_read(): void
    {
        $customer = $this->user();
        $admin = $this->user('admin');
        $shop = $this->shop();
        $day = today()->addDay()->toDateString();

        $this->actingAs($customer)->post('/bookings', [
            'shop_id' => $shop->id, 'date' => $day, 'time' => '09:30',
            'services' => ['rutin'], 'motor' => 'Yamaha Aerox', 'plate' => 'BP 7777 ZZ',
            'payment_method' => 'qris',
        ])->assertRedirect();

        $booking = Booking::where('user_id', $customer->id)->firstOrFail();

        // Pelanggan biasa tidak boleh akses endpoint notifikasi admin
        $this->actingAs($customer)->getJson('/admin/notifications')->assertForbidden();

        // Admin menerima notifikasi di database & endpoint JSON
        $res = $this->actingAs($admin)->getJson('/admin/notifications')->assertOk()->json();
        $this->assertSame(1, $res['unread']);
        $this->assertSame($booking->code, $res['items'][0]['code']);
        $this->assertTrue($res['items'][0]['unread']);

        // Dashboard admin menampilkan badge & item notifikasi
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee($booking->code)->assertSee($customer->name);

        // Tandai satu dibaca
        $notifId = $res['items'][0]['id'];
        $this->actingAs($admin)->postJson("/admin/notifications/{$notifId}/read")->assertOk();
        $this->assertSame(0, $this->actingAs($admin)->getJson('/admin/notifications')->json('unread'));

        // Booking baru kedua lalu tandai semua dibaca
        $this->actingAs($customer)->post('/bookings', [
            'shop_id' => $shop->id, 'date' => $day, 'time' => '10:30',
            'services' => ['oli'], 'motor' => 'Beat', 'plate' => 'BP 8888 ZZ',
            'payment_method' => 'cash',
        ])->assertRedirect();
        $this->assertSame(1, $this->actingAs($admin)->getJson('/admin/notifications')->json('unread'));

        $this->actingAs($admin)->postJson('/admin/notifications/read')->assertOk();
        $this->assertSame(0, $this->actingAs($admin)->getJson('/admin/notifications')->json('unread'));
    }

    public function test_home_view_differs_between_guest_and_authenticated_user(): void
    {
        $user = $this->user();
        $shop = $this->shop();
        $day = today()->addDay()->toDateString();

        // Tamu melihat tampilan ringkas: 3 bengkel preview, foto bengkel, cara kerja, tanpa filter area
        $this->get('/')->assertOk()
            ->assertSee('Masuk untuk booking')
            ->assertSee('Cara kerja')
            ->assertDontSee('id="filters"', false)
            ->assertDontSee('Halo, '.$user->firstName());

        // User login tanpa booking melihat sapaan personal, filter semua bengkel, tanpa section cara kerja tamu
        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('Halo, '.$user->firstName())
            ->assertSee('SIAP BOOKING')
            ->assertSee('id="filters"', false)
            ->assertDontSee('Cara kerja');

        // User login dengan booking aktif & belum bayar melihat tiket asli + banner bayar
        $this->actingAs($user)->post('/bookings', [
            'shop_id' => $shop->id, 'date' => $day, 'time' => '09:30',
            'services' => ['rutin'], 'motor' => 'Honda PCX', 'plate' => 'BP 1122 CC',
            'payment_method' => 'qris',
        ]);
        $booking = Booking::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee($booking->code)
            ->assertSee($shop->name)
            ->assertSee('Bayar sekarang');
    }

    public function test_register_and_login_with_email(): void
    {
        $email = 'baru'.uniqid().'@example.test';
        $this->post('/daftar', ['name' => 'Budi Santoso', 'email' => $email, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertSame('user', User::where('email', $email)->value('role'));

        $this->post('/logout');
        $this->post('/login', ['email' => $email, 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $email, 'password' => 'rahasia123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_unified_login_redirects_admin_to_dashboard_and_user_to_home(): void
    {
        $admin = $this->user('admin');
        $user = $this->user();

        // pengguna biasa diarahkan ke beranda
        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])->assertRedirect('/');
        $this->post('/logout');

        // admin masuk lewat /login yang sama lalu langsung diarahkan ke panel admin
        $this->post('/login', ['email' => $admin->email, 'password' => 'rahasia123'])->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk()->assertSee('Booking hari ini');
    }

    public function test_non_admin_cannot_open_admin_pages(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/login')->assertNotFound();
        $this->actingAs($this->user())->get('/admin/shops')->assertForbidden();
    }

    public function test_admin_crud_shops_bookings_users(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);

        foreach (['/admin', '/admin/shops', '/admin/shops/create', '/admin/bookings', '/admin/users'] as $url) {
            $this->get($url)->assertOk();
        }

        // Bengkel: create, update, delete
        $this->post('/admin/shops', [
            'name' => 'Bengkel Tes', 'area' => 'Sekupang', 'address' => 'Jl. Tes 1', 'rating' => 4.5, 'reviews' => 3,
            'distance_km' => 2, 'hours' => '08.00–17.00', 'tags' => 'Honda, Ban', 'is_active' => 1,
            'image' => UploadedFile::fake()->image('bengkel.jpg', 800, 600),
        ])->assertRedirect(route('admin.shops.index'));
        $shop = Shop::where('name', 'Bengkel Tes')->firstOrFail();
        $this->assertSame(['Honda', 'Ban'], $shop->tags);
        $this->get("/admin/shops/{$shop->id}/edit")->assertOk();
        $this->put("/admin/shops/{$shop->id}", $shop->only('name', 'address', 'rating', 'reviews', 'distance_km', 'hours') + ['area' => 'Tiban', 'tags' => 'Yamaha'])->assertRedirect();
        $this->assertSame('Tiban', $shop->fresh()->area);
        $this->assertFalse($shop->fresh()->is_active);
        @unlink(public_path('images/'.$shop->image));
        $this->delete("/admin/shops/{$shop->id}")->assertRedirect();
        $this->assertNull(Shop::find($shop->id));

        // Booking: ubah status, hapus
        $u = $this->user();
        $b = $u->bookings()->create(['code' => 'BKN-T'.rand(1000, 9999), 'shop_id' => 1, 'date' => today(), 'time' => '08:30', 'services' => ['oli'], 'total' => 20000, 'motor' => 'Vario', 'plate' => 'BP 2 B']);
        $this->patch("/admin/bookings/{$b->id}", ['status' => 'done'])->assertRedirect();
        $this->assertSame('done', $b->fresh()->status);
        $this->get('/admin/bookings?status=done')->assertSee($b->code);
        $this->delete("/admin/bookings/{$b->id}")->assertRedirect();
        $this->assertNull(Booking::find($b->id));

        // Pengguna: jadikan admin, hapus; tidak bisa ubah diri sendiri
        $this->patch("/admin/users/{$u->id}", ['role' => 'admin'])->assertRedirect();
        $this->assertTrue($u->fresh()->isAdmin());
        $this->patch("/admin/users/{$admin->id}", ['role' => 'user'])->assertStatus(422);
        $this->delete("/admin/users/{$u->id}")->assertRedirect();
        $this->assertNull(User::find($u->id));
    }
}
