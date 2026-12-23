<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LegalPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LegalPageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/LegalPages', [
            'pages' => LegalPage::all(['id', 'slug', 'title', 'updated_at']),
        ]);
    }

    public function edit(LegalPage $legalPage): Response
    {
        return Inertia::render('admin/LegalPageEdit', [
            'page' => $legalPage,
        ]);
    }

    public function update(Request $request, LegalPage $legalPage): RedirectResponse
    {
        $validated = $request->validate([
            'title'   => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
        ]);

        $legalPage->update($validated);

        return back()->with('success', __('Page mise à jour.'));
    }
}
