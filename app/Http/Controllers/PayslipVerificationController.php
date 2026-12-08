<?php

namespace App\Http\Controllers;

use App\Models\Payslip;

class PayslipVerificationController extends Controller
{
    public function show(string $token)
    {
        $slip = Payslip::where('verification_token', $token)
            ->where('status', 'published')
            ->first();

        return view('payslip.verify', compact('slip'));
    }
}
