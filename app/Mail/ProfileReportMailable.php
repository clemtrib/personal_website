<?php

namespace App\Mail;

use App\Models\ProfileReport;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ProfileReportMailable extends Mailable
{
    use SerializesModels;

    public function __construct(public ProfileReport $report)
    {
        // Notification à l'admin : langue par défaut de la plateforme
        $this->locale(app(\App\Services\Locales::class)->defaultCode());
    }

    public function build()
    {
        return $this->subject(__('[Signalement] Profil :name', ['name' => $this->report->freelancer->name]))
            ->view('email.profile_report')
            ->with([
                'freelancerName'  => $this->report->freelancer->name,
                'freelancerSlug'  => $this->report->freelancer->slug,
                'reporterEmail'   => $this->report->reporter_email ?? 'Anonyme',
                'reason'          => $this->report->reason,
                'adminReportsUrl' => route('admin.reports'),
            ]);
    }
}
