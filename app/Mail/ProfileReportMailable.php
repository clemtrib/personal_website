<?php

namespace App\Mail;

use App\Models\ProfileReport;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ProfileReportMailable extends Mailable
{
    use SerializesModels;

    public function __construct(public ProfileReport $report) {}

    public function build()
    {
        return $this->subject('[Signalement] Profil ' . $this->report->freelancer->name)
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
