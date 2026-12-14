<?php

namespace App\Exceptions\Parkir;

use RuntimeException;

/**
 * Kesalahan aturan bisnis parkir. Pesannya aman ditampilkan ke petugas.
 */
class ParkirException extends RuntimeException {}
