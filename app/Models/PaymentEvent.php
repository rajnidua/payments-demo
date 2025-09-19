<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentEvent extends Model
{
    protected $fillable = ['event_id','type','payload','status','error'];
    protected $casts = ['payload' => 'array'];
}
