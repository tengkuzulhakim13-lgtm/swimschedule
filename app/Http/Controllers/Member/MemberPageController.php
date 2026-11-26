<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\Request;

/**
 * Base for member ("User") pages. Every page works only on the signed-in user's own member
 * profile and its swimmers; no route takes a member id. An account without a profile gets 403.
 */
abstract class MemberPageController extends Controller
{
    protected function member(Request $request): Member
    {
        return $request->user()->member ?? abort(403, 'This account has no member profile.');
    }
}
