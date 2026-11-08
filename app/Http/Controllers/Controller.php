<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;

class Controller extends BaseController
{
    /**
     * The signed-in user. The routes using this are behind the auth middleware.
     */
    protected function currentUser(): User
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            abort(401);
        }

        return $user;
    }
}
