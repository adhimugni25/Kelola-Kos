<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use Illuminate\View\View;

class KostController extends Controller
{
    public function index(): View
    {
        return view('admin.kosts.index', [
            'kosts' => Kost::query()
                ->with(['managers', 'subscriptions'])
                ->orderBy('name')
                ->get(),
        ]);
    }
}
