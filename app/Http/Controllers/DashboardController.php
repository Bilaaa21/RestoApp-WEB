<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isOwner()) {
            return redirect()->route('owner.index');
        } elseif ($user->isChef()) {
            return redirect()->route('chef.index');
        } elseif ($user->isCashier()) {
            return redirect()->route('cashier.index');
        } elseif ($user->isWaiter()) {
            return redirect()->route('waiter.index');
        }

        return abort(403, 'Unauthorized action.');
    }
}
