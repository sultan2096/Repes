<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

/**
 * Sauvegarde automatisée quotidienne avec politique de rétention :
 * conserve les 7 derniers jours, plus une sauvegarde hebdomadaire
 * (dimanche) conservée 4 semaines.
 */
class BackupDatabase extends Command
{
    protected $signature = 'repes:backup {--keep-daily=7 : Nombre de sauvegardes quotidiennes conservees}';

    protected $description = 'Sauvegarde la base de données et applique la politique de rétention';

    public function handle(BackupService $service): int
    {
        $result = $service->generate();
        $this->info("Sauvegarde créée : {$result['file']} ({$result['rows']} lignes, {$result['tables']} tables)");

        $this->applyRetention($service, (int) $this->option('keep-daily'));

        return self::SUCCESS;
    }

    private function applyRetention(BackupService $service, int $keepDaily): void
    {
        $backups = collect($service->list())->sortByDesc('date')->values();
        $weeklyKept = [];

        foreach ($backups as $index => $backup) {
            $isSunday = \Carbon\Carbon::parse($backup['date'])->isSunday();

            if ($isSunday && count($weeklyKept) < 4) {
                $weeklyKept[] = $backup['name'];
                continue;
            }

            if ($index >= $keepDaily && ! in_array($backup['name'], $weeklyKept, true)) {
                $service->delete($backup['name']);
                $this->line("Ancienne sauvegarde supprimée : {$backup['name']}");
            }
        }
    }
}
