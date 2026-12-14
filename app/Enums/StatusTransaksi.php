<?php

namespace App;

enum StatusTransaksi: string
{
    case Masuk = 'masuk';
    case Keluar = 'keluar';
}