<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserIndexRequest;
use App\Services\Admin\UserDirectory;
use Illuminate\Contracts\View\View;

/** User management (Figma A1): instructors and members only. */
class UserController extends Controller
{
    public function index(UserIndexRequest $request, UserDirectory $directory): View
    {
        return view('admin.users.index', [
            'users' => $directory->search($request->validated()),
            'pendingCount' => $directory->pendingCount(),
            'role' => $request->validated('role'),
            'search' => $request->validated('search'),
        ]);
    }
}
