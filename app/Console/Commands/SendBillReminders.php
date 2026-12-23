<?php

namespace App\Console\Commands;

use App\Mail\BillReminderMailable;
use App\Models\Bill;
use App\Models\User;
use App\Services\BillPdfService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendBillReminders extends Command
{
    protected $signature = 'bills:send-reminders';
    protected $description = 'Envoie les relances automatiques pour les factures impayées';

    public function handle(BillPdfService $pdfService): void
    {
        $users = User::whereNotNull('reminder_delay_1')->get();

        foreach ($users as $user) {
            $bills = Bill::query()
                ->where('user_id', $user->id)
                ->where('payment_status', Bill::STATUS_UNPAID) // pas de relance si paiement partiel
                ->where('is_cancelled', false)
                ->where('is_send', true)
                ->whereNotNull('sent_at')
                ->whereHas('customer', fn($q) => $q->where('auto_reminder', true))
                ->with('customer')
                ->get();

            foreach ($bills as $bill) {
                $customer = $bill->customer;
                $language = $customer->communication_language ?? 'fr';
                $message = $language === 'en'
                    ? ($user->reminder_message_en ?? '')
                    : ($user->reminder_message_fr ?? '');

                // 1re relance
                if (
                    is_null($bill->first_reminder_sent_at)
                    && $user->reminder_delay_1
                    && now()->gte($bill->sent_at->copy()->addDays($user->reminder_delay_1))
                ) {
                    $this->sendReminder($bill, $customer, $user, $pdfService, 1, $language, $message);
                    continue;
                }

                // 2e relance
                if (
                    !is_null($bill->first_reminder_sent_at)
                    && is_null($bill->second_reminder_sent_at)
                    && $user->reminder_delay_2
                    && now()->gte($bill->first_reminder_sent_at->copy()->addDays($user->reminder_delay_2))
                ) {
                    $this->sendReminder($bill, $customer, $user, $pdfService, 2, $language, $message);
                }
            }
        }

        $this->info('Relances envoyées.');
    }

    private function sendReminder(Bill $bill, $customer, User $user, BillPdfService $pdfService, int $reminderNumber, string $language, string $message): void
    {
        try {
            $pdfPath = $pdfService->generate($bill);
            $r = Mail::to($customer->email);
            if ($customer->emails_cc) {
                $r->cc(explode(';', $customer->emails_cc));
            }
            if (config('site.billing.email')) {
                $r->bcc(config('site.billing.email'));
            }
            $r->send(new BillReminderMailable($bill, $pdfPath, $reminderNumber, $language, $message));

            if ($reminderNumber === 1) {
                $bill->first_reminder_sent_at = now();
            } else {
                $bill->second_reminder_sent_at = now();
            }
            $bill->save();

            Log::info("Relance #{$reminderNumber} envoyée pour la facture #{$bill->id} (user #{$user->id})");
        } catch (\Exception $e) {
            Log::error("Erreur relance #{$reminderNumber} facture #{$bill->id}: {$e->getMessage()}");
        }
    }
}
