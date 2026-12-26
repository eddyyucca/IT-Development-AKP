<?php

namespace App\Services;

use RuntimeException;

/** Aturan alur kerja yang dilanggar (mis. kolom Done wajib punya assignee). Pesannya aman ditampilkan ke pengguna. */
class RuleViolation extends RuntimeException {}
