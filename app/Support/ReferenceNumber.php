<?php

namespace App\Support;

use Illuminate\Support\Str;

final class ReferenceNumber
{
    /**
     * A dated reference such as WM-20270101-7K2QXD. Six letters and digits give two billion values a day;
     * four digits gave nine thousand, which clashes after about a hundred records.
     */
    public static function make(string $prefix): string
    {
        return $prefix.'-'.date('Ymd').'-'.Str::upper(Str::random(6));
    }
}
