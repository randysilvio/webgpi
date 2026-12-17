<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        // Sasaran "Bagikan" Android: dikirim peramban tanpa token; hanya menyimpan foto sementara untuk pengguna yang sudah masuk.
        'admin/posts/bagikan',
    ];
}
