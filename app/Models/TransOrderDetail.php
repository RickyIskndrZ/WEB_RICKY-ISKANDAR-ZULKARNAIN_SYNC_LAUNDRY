<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ========================================================================
 * PENJAGA GUDANG RINCIAN NOTA (Model TransOrderDetail)
 * ========================================================================
 * File ini mengawasi tabel `trans_order_detail`.
 * Ini adalah "Anak Buah" dari TransOrder. Satu nota bisa punya banyak anak buah ini.
 * Contoh: 
 * Baris 1: Cuci Kering (3 Kg) -> Rp 21.000
 * Baris 2: Setrika (2 Kg) -> Rp 10.000
 */
class TransOrderDetail extends Model
{
    protected $table = 'trans_order_detail';
    
    // Daftar kolom yang diizinkan untuk diisi data
    protected $fillable = ['id_order', 'id_service', 'qty', 'subtotal', 'notes'];

    /**
     * RELASI 1: Siapa Induknya?
     * Karena ini adalah anak buah, dia harus tahu nota (TransOrder) mana yang memilikinya.
     */
    public function order()
    {
        return $this->belongsTo(TransOrder::class, 'id_order');
    }

    /**
     * RELASI 2: Jasa apa yang dipakai?
     * Rincian ini harus tahu dia merujuk ke jasa apa (Cuci Kering? Setrika? Selimut?)
     * Dengan begini kita bisa memanggil `$detail->service->service_name` di Blade!
     */
    public function service()
    {
        return $this->belongsTo(TypeOfService::class, 'id_service')->withTrashed();
    }
}
