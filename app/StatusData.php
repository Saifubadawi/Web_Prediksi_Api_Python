<?php

namespace App;

enum StatusData: string
{
    case Actual = 'actual';
    case Demo = 'demo';
    case MenungguVerifikasi = 'menunggu_verifikasi';
}
