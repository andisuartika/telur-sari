<?php

namespace App\Exceptions;

use RuntimeException;

/** Pelanggaran aturan usaha. Pesannya aman ditampilkan ke pengguna. */
class BusinessRuleException extends RuntimeException {}
