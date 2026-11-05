<?php

namespace App\Services;

class NumberToWords
{
    private static array $unites = [
        0 => 'zéro', 1 => 'un', 2 => 'deux', 3 => 'trois', 4 => 'quatre',
        5 => 'cinq', 6 => 'six', 7 => 'sept', 8 => 'huit', 9 => 'neuf',
        10 => 'dix', 11 => 'onze', 12 => 'douze', 13 => 'treize',
        14 => 'quatorze', 15 => 'quinze', 16 => 'seize',
    ];

    private static array $dizaines = [
        1 => 'dix', 2 => 'vingt', 3 => 'trente', 4 => 'quarante',
        5 => 'cinquante', 6 => 'soixante', 7 => 'soixante-dix',
        8 => 'quatre-vingts', 9 => 'quatre-vingt-dix',
    ];

    public static function toFrench(int $nb): string
    {
        if ($nb === 0) {
            return 'zéro';
        }

        if ($nb < 0) {
            return 'moins ' . self::toFrench(abs($nb));
        }

        if ($nb <= 16) {
            return self::$unites[$nb];
        }

        if ($nb < 20) {
            return 'dix-' . self::$unites[$nb - 10];
        }

        if ($nb < 70) {
            $d = intdiv($nb, 10);
            $u = $nb % 10;
            if ($u === 0) {
                return self::$dizaines[$d];
            }
            if ($u === 1) {
                return self::$dizaines[$d] . ' et un';
            }
            return self::$dizaines[$d] . '-' . self::$unites[$u];
        }

        if ($nb < 80) {
            $u = $nb - 60;
            if ($u === 11) {
                return 'soixante et onze';
            }
            return 'soixante-' . self::toFrench($u);
        }

        if ($nb < 100) {
            $u = $nb - 80;
            if ($u === 0) {
                return 'quatre-vingts';
            }
            return 'quatre-vingt-' . self::toFrench($u);
        }

        if ($nb < 1000) {
            $c = intdiv($nb, 100);
            $r = $nb % 100;
            $cent = ($c === 1) ? 'cent' : self::$unites[$c] . ' cent';
            if ($c > 1 && $r === 0) {
                $cent .= 's';
            }
            if ($r === 0) {
                return $cent;
            }
            return $cent . ' ' . self::toFrench($r);
        }

        if ($nb < 1000000) {
            $m = intdiv($nb, 1000);
            $r = $nb % 1000;
            $mille = ($m === 1) ? 'mille' : self::toFrench($m) . ' mille';
            if ($r === 0) {
                return $mille;
            }
            return $mille . ' ' . self::toFrench($r);
        }

        if ($nb < 1000000000) {
            $mil = intdiv($nb, 1000000);
            $r = $nb % 1000000;
            $million = ($mil === 1) ? 'un million' : self::toFrench($mil) . ' millions';
            if ($r === 0) {
                return $million;
            }
            return $million . ' ' . self::toFrench($r);
        }

        $mld = intdiv($nb, 1000000000);
        $r = $nb % 1000000000;
        $milliard = ($mld === 1) ? 'un milliard' : self::toFrench($mld) . ' milliards';
        if ($r === 0) {
            return $milliard;
        }
        return $milliard . ' ' . self::toFrench($r);
    }

    public static function toFcfa(int $montant): string
    {
        $texte = self::toFrench($montant);
        return ucfirst(trim($texte)) . ' Francs CFA';
    }
}
