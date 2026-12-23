<?php

namespace App\Services;

use Illuminate\Support\Str;

class DeedPartyRole
{
    public static function translate(string $role, string $locale): string
    {
        $normalized = Str::lower(Str::squish($role));
        $key = match (Str::ascii($normalized)) {
            'vendeur', 'seller' => 'seller',
            'vendeuse' => 'female_seller',
            'acheteur', 'acquereur', 'buyer' => 'buyer',
            'acheteuse', 'acquereuse' => 'female_buyer',
            'donateur', 'donor' => 'donor',
            'donatrice' => 'female_donor',
            'donataire', 'donee' => 'donee',
            'heritier', 'heir' => 'heir',
            'heritiere' => 'female_heir',
            'associe fondateur', 'founding partner' => 'founder',
            'associee fondatrice' => 'female_founder',
            'mandant', 'principal' => 'principal',
            'mandante' => 'female_principal',
            'mandataire', 'agent' => 'agent',
            default => match ($normalized) {
                'البائع' => 'seller',
                'البائعة' => 'female_seller',
                'المشتري' => 'buyer',
                'المشترية' => 'female_buyer',
                'الواهب' => 'donor',
                'الواهبة' => 'female_donor',
                'الموهوب له' => 'donee',
                'الوارث' => 'heir',
                'الوارثة' => 'female_heir',
                'الشريك المؤسس' => 'founder',
                'الشريكة المؤسسة' => 'female_founder',
                'الموكِّل' => 'principal',
                'الموكِّلة' => 'female_principal',
                'الوكيل' => 'agent',
                default => null,
            },
        };

        return $key === null ? $role : __('sale_deeds.roles.'.$key, [], $locale);
    }
}
