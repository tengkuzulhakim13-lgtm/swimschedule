<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Instructor;
use Illuminate\Http\Request;

/**
 * Base for instructor pages. Every page works only on the signed-in user's own instructor
 * profile; no route takes an instructor id. An instructor account without a profile gets 403.
 */
abstract class InstructorPageController extends Controller
{
    protected function instructor(Request $request): Instructor
    {
        return $request->user()->instructor ?? abort(403, 'This account has no instructor profile.');
    }
}
