<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Otp extends Model
{
    protected $fillable = ['user_id','code','expires_at','used'];
    protected $dates = ['expires_at'];

    public function isExpired(){
        return $this->expires_at->lt(now());
    }
}
