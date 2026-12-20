<?php

namespace App\Services;

use App\Models\Dossier;
use App\Models\Participation;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaleDeedSnapshot
{
    public function capture(Dossier $dossier): array
    {
        if ($dossier->type !== 'vente') {
            throw ValidationException::withMessages(['dossier_id' => __('sale_deeds.sale_case_required')]);
        }

        $parties = $dossier->participations()->with('client')->orderBy('id')->get()
            ->map(function (Participation $participation) {
                $client = $participation->client;
                $company = $client->type === 'morale';

                return [
                    'group' => $this->group($participation->qualite),
                    'role' => $participation->qualite,
                    'name' => $client->display_name,
                    'id_label' => $company ? 'ICE' : 'CIN',
                    'identifier' => $company ? $client->ice : $client->cin,
                    'address' => $client->adresse,
                    'representative' => $company ? $client->representant : null,
                ];
            })->groupBy('group');

        if (! $parties->has('seller') || ! $parties->has('buyer')) {
            throw ValidationException::withMessages(['dossier_id' => __('sale_deeds.parties_required')]);
        }

        return [
            'reference' => $dossier->reference,
            'subject' => $dossier->objet,
            'notary' => $dossier->notaire->name,
            'sellers' => $parties->get('seller')->all(),
            'buyers' => $parties->get('buyer')->all(),
            'other_parties' => $parties->get('other', collect())->all(),
        ];
    }

    private function group(string $role): string
    {
        $role = Str::lower(Str::squish($role));

        return match (Str::ascii($role)) {
            'vendeur', 'vendeuse', 'seller' => 'seller',
            'acheteur', 'acheteuse', 'acquereur', 'acquereuse', 'buyer', 'purchaser' => 'buyer',
            default => match ($role) {
                'البائع', 'بائع', 'البائعة', 'بائعة' => 'seller',
                'المشتري', 'مشتري', 'المشترية', 'مشترية' => 'buyer',
                default => 'other',
            },
        };
    }
}
