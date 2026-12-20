<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class GuestLayout extends Component
{
    /** @param string|null $background Gambar latar panel identitas (opsional). */
    public function __construct(public ?string $background = null)
    {
    }

    public function render(): View
    {
        return view('layouts.guest');
    }
}
