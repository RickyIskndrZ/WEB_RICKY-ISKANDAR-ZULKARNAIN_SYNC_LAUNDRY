<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TypeOfService extends Model
{
    use \Illuminate\Database\Eloquent\SoftDeletes;

    protected $table = 'type_of_service';
    protected $fillable = ['service_name', 'price', 'description'];

    public function orderDetails()
    {
        return $this->hasMany(TransOrderDetail::class, 'id_service');
    }
}
