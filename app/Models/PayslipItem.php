<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayslipItem extends Model
{
    protected $fillable = ['payslip_id', 'type', 'name', 'amount', 'sort_order'];

    public function payslip()
    {
        return $this->belongsTo(Payslip::class);
    }
}
