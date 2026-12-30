<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AccountController extends Controller
{
    /** "Change password" modal. */
    public function password(): View
    {
        return view('account.password');
    }
}
