<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ========================================================================
 * PENJAGA GUDANG NOTA INDUK (Model TransOrder)
 * ========================================================================
 * Model ini mewakili 1 baris data di tabel `trans_order`.
 * Setiap kali kasir membuat transaksi, satu objek TransOrder akan lahir.
 * Model ini juga merupakan Bos dari TransOrderDetail (Rincian) dan Customer (Pelanggan).
 */
class TransOrder extends Model
{
    // SoftDeletes membuat data tidak benar-benar terhapus secara permanen (masuk tong sampah dulu)
    use \Illuminate\Database\Eloquent\SoftDeletes;

    // Nama tabel di database MySQL yang dijaga oleh Model ini
    protected $table = 'trans_order';
    
    // Fillable: Daftar kolom yang Boleh Diisi (Mass Assignment).
    // Ini seperti benteng keamanan. Jika ada hacker mencoba menyisipkan kolom 'is_admin' dari form,
    // Laravel akan menolaknya karena tidak ada di daftar ini!
    protected $fillable = [
        'id_customer', 'order_code', 'order_date', 'order_end_date',
        'order_status', 'total', 'order_pay', 'order_change'
    ];

    /**
     * RELASI 1 (Kebalikan): Siapa Pemilik Nota Ini?
     * belongsTo() artinya "Milik Siapa".
     * Satu nota ini PASTI milik 1 Pelanggan.
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'id_customer')->withTrashed();
    }

    /**
     * RELASI 2 (Cabang): Apa Saja Rincian Cuciannya?
     * hasMany() artinya "Memiliki Banyak".
     * Satu nota ini BISA MEMILIKI BANYAK rincian (misal: Cuci Kering 1 Kg, Setrika 2 Kg).
     */
    public function details()
    {
        return $this->hasMany(TransOrderDetail::class, 'id_order');
    }

    /**
     * RELASI 3 (Cabang Tunggal): Diambil Kapan?
     * hasOne() artinya "Memiliki Satu".
     * Satu nota ini HANYA BISA DIAMBIL SATU KALI oleh pelanggannya.
     */
    public function pickup()
    {
        return $this->hasOne(TransLaundryPickup::class, 'id_order');
    }

    /**
     * ACCESSOR: Catatan (Note)
     * Mengambil catatan global pesanan dari detail layanan pertama.
     */
    public function getNoteAttribute(): string
    {
        $detail = $this->details->first();
        return (string) ($detail?->notes ?? '');
    }

    public function getTaxAttribute(): int
    {
        $sumSubtotal = $this->details->sum('subtotal');
        return (int) max(0, $this->total - $sumSubtotal);
    }
}
