<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportService
{
    /**
     * Lit un fichier CSV ou Excel et retourne les lignes (sans l'en-tête).
     *
     * @return array<int, array<int, string|null>>
     */
    public function rows(string $path, string $extension): array
    {
        $ext = strtolower($extension);

        if (in_array($ext, ['xlsx', 'xls'], true)) {
            $sheet = IOFactory::load($path)->getActiveSheet();
            $rows = [];
            foreach ($sheet->toArray(null, true, true, false) as $i => $row) {
                if ($i === 0) {
                    continue;
                }
                if (implode('', array_map(fn ($c) => (string) $c, $row)) === '') {
                    continue;
                }
                $rows[] = $row;
            }

            return $rows;
        }

        $rows = [];
        if (($handle = fopen($path, 'r')) !== false) {
            fgetcsv($handle);
            while (($row = fgetcsv($handle)) !== false) {
                $rows[] = $row;
            }
            fclose($handle);
        }

        return $rows;
    }
}
