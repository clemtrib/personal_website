<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LandingContentController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/LandingContentEdit', [
            'content' => LandingContent::first(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'badge_text'        => ['required', 'string', 'max:255'],
            'hero_title_line2'  => ['required', 'string', 'max:255'],
            'hero_description'  => ['required', 'string', 'max:1000'],
            'cta_text'          => ['required', 'string', 'max:255'],
            'card1_title'       => ['required', 'string', 'max:255'],
            'card1_description' => ['required', 'string', 'max:1000'],
            'card2_title'       => ['required', 'string', 'max:255'],
            'card2_description' => ['required', 'string', 'max:1000'],
            'card3_title'       => ['required', 'string', 'max:255'],
            'card3_description' => ['required', 'string', 'max:1000'],
            'pricing_title'     => ['required', 'string', 'max:255'],
            'pricing_subtitle'  => ['required', 'string', 'max:255'],
        ]);

        LandingContent::first()->update($validated);

        return back()->with('success', __('Page d\'accueil mise à jour.'));
    }
}
