<?php

namespace App\Services\Laporan;

use RuntimeException;

/** Laporan tidak bisa dibuat. Pesannya aman ditampilkan ke pengguna. */
class LaporanGagalDibuat extends RuntimeException {}
