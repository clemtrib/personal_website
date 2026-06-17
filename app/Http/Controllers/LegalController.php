<?php

namespace App\Http\Controllers;

use App\Models\LegalPage;
use Inertia\Inertia;

class LegalController extends Controller
{
    public function terms()
    {
        $page = LegalPage::where('slug', 'terms')->first();
        return Inertia::render('Legal/Terms', ['page' => $page]);
    }

    public function privacy()
    {
        $page = LegalPage::where('slug', 'privacy')->first();
        return Inertia::render('Legal/Privacy', ['page' => $page]);
    }
}
