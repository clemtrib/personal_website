<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SupportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Support', [
            'messages' => SupportMessage::orderByDesc('created_at')->get(),
        ]);
    }

    public function markRead(SupportMessage $supportMessage): RedirectResponse
    {
        $supportMessage->update(['read_at' => now()]);
        return back();
    }
}
