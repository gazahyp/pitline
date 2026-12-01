<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $guarded = [];

    public const SERVICES = [
        'rutin' => ['Servis rutin', 65000],
        'oli' => ['Ganti oli', 20000],
        'cvt' => ['Servis CVT', 75000],
        'rem' => ['Kampas rem', 35000],
        'injeksi' => ['Bersih injeksi', 90000],
    ];

    /** status => [label, kelas chip] */
    public const STATUSES = [
        'pending' => ['Menunggu konfirmasi', 'pending'],
        'confirmed' => ['Terkonfirmasi', 'ok'],
        'in_progress' => ['Dikerjakan', 'warn'],
        'done' => ['Selesai', 'done'],
        'cancelled' => ['Dibatalkan', 'bad'],
    ];

    /** metode pembayaran => [label, keterangan] */
    public const PAYMENT_METHODS = [
        'cash' => ['Cash', 'Bayar tunai di kasir'],
        'qris' => ['QRIS', 'Scan QR saat selesai'],
        'debit' => ['Debit', 'Kartu debit EDC'],
    ];

    /** status pembayaran => [label, kelas chip] */
    public const PAYMENT_STATUSES = [
        'unpaid' => ['Belum bayar', 'warn'],
        'paid' => ['Lunas', 'ok'],
    ];

    public function paymentLabel(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method ?? 'cash'][0] ?? (string) $this->payment_method;
    }

    public function paymentDescription(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method ?? 'cash'][1] ?? '';
    }

    public function paymentStatusLabel(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status ?? 'unpaid'][0] ?? (string) $this->payment_status;
    }

    public function paymentStatusClass(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status ?? 'unpaid'][1] ?? 'warn';
    }

    public function isPaid(): bool
    {
        return ($this->payment_status ?? 'unpaid') === 'paid';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function statusClass(): string
    {
        return self::STATUSES[$this->status][1] ?? '';
    }

    public function serviceNames(): string
    {
        return collect($this->services)->map(fn ($k) => self::SERVICES[$k][0] ?? $k)->join(', ');
    }

    /** @return array<int, array{key: string, label: string, price: int}> */
    public function serviceItems(): array
    {
        return collect($this->services)->map(fn ($k) => [
            'key' => $k,
            'label' => self::SERVICES[$k][0] ?? $k,
            'price' => self::SERVICES[$k][1] ?? 0,
        ])->all();
    }

    public const TIMES = ['08:30', '09:30', '10:30', '11:30', '13:30', '14:30', '15:30', '16:30'];

    protected function casts(): array
    {
        return ['services' => 'array', 'date' => 'date', 'paid_at' => 'datetime'];
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
