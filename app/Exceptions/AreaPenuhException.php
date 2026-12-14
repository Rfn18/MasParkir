<?php

namespace App\Exceptions\Parkir;

final class AreaPenuhException extends ParkirException
{
    public function __construct(string $namaArea)
    {
        parent::__construct("Area {$namaArea} sudah penuh.");
    }
}
