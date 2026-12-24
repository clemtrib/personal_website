<?php

namespace App\Console\Commands;

use App\Models\Bill;
use App\Models\User;
use App\Services\BillPdfService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Supprime définitivement les comptes fermés depuis plus de User::RETENTION_YEARS ans.
 * La suppression cascade sur les clients, factures, paiements et documents (clés étrangères).
 */
class PurgeDeletedAccounts extends Command
{
    protected $signature = 'accounts:purge-deleted {--dry-run : Affiche les comptes concernés sans rien supprimer}';

    protected $description = 'Purge les comptes supprimés dont la durée de conservation légale est écoulée';

    public function handle(BillPdfService $pdf): int
    {
        $users = User::onlyTrashed()
            ->where('deleted_at', '<', now()->subYears(User::RETENTION_YEARS))
            ->get();

        foreach ($users as $user) {
            if ($this->option('dry-run')) {
                $this->line("Compte #{$user->id} (supprimé le {$user->deleted_at->toDateString()})");
                continue;
            }

            Storage::disk('local')->deleteDirectory('contracts/'.$user->id);
            Bill::where('user_id', $user->id)->each(fn (Bill $bill) => $pdf->invalidate($bill));
            $user->forceDelete();
        }

        $this->info(($this->option('dry-run') ? 'À purger : ' : 'Comptes purgés : ').$users->count());

        return self::SUCCESS;
    }
}
