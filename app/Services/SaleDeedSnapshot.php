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
        if (! in_array($dossier->type, Dossier::TYPES, true)) {
            throw ValidationException::withMessages(['dossier_id' => __('sale_deeds.type_mismatch')]);
        }

        $parties = $dossier->participations()->with('client')->orderBy('id')->get()
            ->map(function (Participation $participation) use ($dossier) {
                $client = $participation->client;
                $company = $client->type === 'morale';

                return [
                    'group' => $dossier->type === 'vente' ? $this->group($participation->qualite) : 'other',
                    'role' => $participation->qualite,
                    'name' => $client->display_name,
                    'id_label' => $company ? 'ICE' : 'CIN',
                    'identifier' => $company ? $client->ice : $client->cin,
                    'address' => $client->adresse,
                    'representative' => $company ? $client->representant : null,
                ];
            })->groupBy('group');

        if ($parties->isEmpty()) {
            throw ValidationException::withMessages(['dossier_id' => __('sale_deeds.case_parties_required')]);
        }
        if ($dossier->type === 'vente' && (! $parties->has('seller') || ! $parties->has('buyer'))) {
            throw ValidationException::withMessages(['dossier_id' => __('sale_deeds.parties_required')]);
        }

        return [
            'type' => $dossier->type,
            'reference' => $dossier->reference,
            'subject' => $dossier->objet,
            'notary' => $dossier->notaire->name,
            'sellers' => $parties->get('seller', collect())->all(),
            'buyers' => $parties->get('buyer', collect())->all(),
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
