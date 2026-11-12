<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManageHomeController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $kosts = $request->user()->kosts()->with('subscriptions')->orderBy('name')->get();

        if ($kosts->count() === 1) {
            return redirect()->route('manage.kosts.show', $kosts->first());
        }

        return view('manage.home', ['kosts' => $kosts]);
    }
}
