<?php

namespace App\Http\Controllers;

use App\Models\Intern;

class InternVerificationController extends Controller
{
    public function show(string $token)
    {
        $intern = Intern::where('verification_token', $token)
            ->whereNotNull('published_at')
            ->first();

        return view('intern.verify', compact('intern'));
    }
}
