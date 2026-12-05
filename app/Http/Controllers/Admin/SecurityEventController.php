<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecurityEventController extends Controller
{
    public function index(Request $request): View
    {
        $query = SecurityEvent::with(['user', 'actor'])->latest('id');
        if ($request->filled('type') && array_key_exists($request->type, SecurityEvent::LABELS)) {
            $query->where('type', $request->type);
        }
        if ($request->filled('email')) {
            $query->where('email', 'like', '%'.$request->string('email').'%');
        }

        return view('admin.security-events.index', ['events' => $query->paginate(50)->withQueryString()]);
    }
}
