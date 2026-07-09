<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ========================================================================
 * PENJAGA GUDANG BUKU TAMU (Model Customer)
 * ========================================================================
 * Model ini khusus mengelola tabel `customer`.
 * Menyimpan data statis seperti Nama, Nomor HP, dan Alamat pelanggan.
 */
class Customer extends Model
{
    // Jika pelanggan dihapus, jangan dibuang dari database. Masukkan ke tong sampah sementara (Soft Delete).
    // Ini penting agar riwayat transaksi lama tidak error karena kehilangan nama pelanggan!
    use \Illuminate\Database\Eloquent\SoftDeletes;

    protected $table = 'customer';
    
    // Hanya 3 kolom ini yang boleh diisi dari form input HTML.
    protected $fillable = ['customer_name', 'phone', 'address'];

    /**
     * RELASI: Siapa saja pelanggan ini?
     * hasMany() artinya "Memiliki Banyak".
     * Satu pelanggan (Budi) bisa memiliki puluhan cucian (TransOrder) di masa depan.
     * Dengan fungsi ini, kita bisa memanggil `$budi->orders` untuk melihat semua riwayat cuciannya!
     */
    public function orders()
    {
        return $this->hasMany(TransOrder::class, 'id_customer');
    }
}
