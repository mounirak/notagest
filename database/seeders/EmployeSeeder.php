<?php

namespace Database\Seeders;

use App\Models\Employe;
use App\Models\HistoriqueSalaire;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmployeSeeder extends Seeder
{
    public function run(): void
    {
        // compte de la secrétaire (créé par RoleSeeder), peut être absent
        $secretaire = User::where('email', 'secretaire@notagest.test')->first();

        $employes = [
            [
                'fiche' => ['matricule' => 'EMP-001', 'nom' => 'Tazi', 'prenom' => 'Nadia', 'poste' => 'Clerc de notaire',
                    'telephone' => '0661000001', 'email' => 'n.tazi@notagest.test', 'date_entree' => '2022-01-03',
                    'type_contrat' => 'cdi', 'statut' => 'actif'],
                // augmentation en 2025 : deux lignes dans l'historique
                'salaires' => [['2022-01-03', 8500], ['2025-01-01', 9000]],
            ],
            [
                'fiche' => ['matricule' => 'EMP-002', 'nom' => 'Chraibi', 'prenom' => 'Hamid', 'poste' => 'Comptable',
                    'telephone' => '0661000002', 'email' => 'h.chraibi@notagest.test', 'date_entree' => '2023-05-02',
                    'type_contrat' => 'cdi', 'statut' => 'actif'],
                'salaires' => [['2023-05-02', 7500]],
            ],
            [
                'fiche' => ['matricule' => 'EMP-003', 'nom' => 'Amrani', 'prenom' => 'Yassine', 'poste' => 'Stagiaire',
                    'telephone' => '0661000003', 'email' => null, 'date_entree' => '2026-03-01',
                    'date_sortie' => '2026-08-31', 'type_contrat' => 'stage', 'statut' => 'sorti'],
                'salaires' => [['2026-03-01', 2500]],
            ],
            [
                'fiche' => ['matricule' => 'EMP-004', 'nom' => 'Idrissi', 'prenom' => 'Salma', 'poste' => 'Secrétaire',
                    'telephone' => '0661000004', 'email' => 'secretaire@notagest.test', 'date_entree' => '2024-03-01',
                    'type_contrat' => 'cdi', 'statut' => 'actif', 'user_id' => $secretaire?->id],
                'salaires' => [['2024-03-01', 6000]],
            ],
        ];

        foreach ($employes as $e) {
            // firstOrCreate : on peut relancer le seeder sans doublons
            $employe = Employe::firstOrCreate(['matricule' => $e['fiche']['matricule']], $e['fiche']);

            foreach ($e['salaires'] as [$date, $montant]) {
                HistoriqueSalaire::firstOrCreate(
                    ['employe_id' => $employe->id, 'date_effet' => $date],
                    ['salaire_base' => $montant]
                );
            }
        }
    }
}
