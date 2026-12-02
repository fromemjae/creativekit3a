<?php

const QUOTE_CUSTOMIZATIONS = [
    'logo-print' => 'Logo Printing',
    'laser-engrave' => 'Laser Engraving',
    'embroidery' => 'Embroidery',
    'sublimation' => 'Sublimation',
    'packaging' => 'Custom Packaging',
    'not-sure' => 'Not Sure Yet',
];

const QUOTE_SOURCES = [
    'facebook' => 'Facebook',
    'google' => 'Google Search',
    'referral' => 'Referral / Word of Mouth',
    'instagram' => 'Instagram',
    'other' => 'Other',
];

function quote_quantity_label(int $quantity, ?string $range): string
{
    $label = number_format($quantity);
    if ($range === null) {
        return $label;
    }
    if (str_ends_with($range, '+')) {
        return $label . '+';
    }
    return $label . '–' . number_format((int)explode('-', $range, 2)[1]);
}
