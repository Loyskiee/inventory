<?php
namespace App\Enums;
enum ProductUnit: string
{
    case PCS = 'pcs';
    case KG = 'kg';
    case G = 'g';
    case L = 'L';
    case ML = 'ml';
    case BOX = 'box';
    case PACK = 'pack';
    case M = 'm';

    public static function default():string
    {
        return self::PCS->value;
    }
}

