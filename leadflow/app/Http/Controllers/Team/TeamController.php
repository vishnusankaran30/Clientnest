<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        // Always start from the admin's company, so other companies never appear.
        $company = $request->user()->company;

        return view('team.index', [
            'users' => $company->users()->orderBy('name')->paginate(15),
            'invitations' => $company->invitations()->latest()->get(),
        ]);
    }
}
