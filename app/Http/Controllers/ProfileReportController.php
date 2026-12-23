<?php

namespace App\Http\Controllers;

use App\Mail\ProfileReportMailable;
use App\Models\ProfileReport;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class ProfileReportController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $freelancer = User::where('slug', $slug)->where('profile_visible', true)->firstOrFail();

        if (!$this->verifyCaptcha($request)) {
            return back()->withErrors(['reason' => __('Échec de la vérification reCAPTCHA. Veuillez réessayer.')]);
        }

        $validated = $request->validate([
            'reporter_email' => ['nullable', 'email', 'max:255'],
            'reason'         => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $report = ProfileReport::create([
            'freelancer_user_id' => $freelancer->id,
            'reporter_email'     => $validated['reporter_email'] ?? null,
            'reason'             => $validated['reason'],
            'status'             => 'pending',
        ]);

        Mail::to(config('mail.from.address'))->send(new ProfileReportMailable($report->load('freelancer')));

        return back()->with('report_sent', true);
    }

    public function index(): Response
    {
        $reports = ProfileReport::with('freelancer:id,name,slug,profile_visible')
            ->orderByRaw("FIELD(status, 'pending', 'reviewed', 'dismissed')")
            ->orderByDesc('created_at')
            ->paginate(20);

        return Inertia::render('admin/Reports', [
            'reports' => $reports,
            'pending_count' => ProfileReport::where('status', 'pending')->count(),
        ]);
    }

    public function update(Request $request, ProfileReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:reviewed,dismissed'],
        ]);

        $report->update(['status' => $validated['status']]);

        return back();
    }

    public function hide(ProfileReport $report): RedirectResponse
    {
        $report->freelancer->update(['profile_visible' => false]);

        $report->update(['status' => 'reviewed']);

        return back()->with('hidden_name', $report->freelancer->name);
    }
}
