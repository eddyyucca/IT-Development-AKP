<?php

namespace App\Support;

use App\Models\User;

/** Memegang pengguna lokal untuk satu permintaan (diisi SyncPortalUser). */
class CurrentUser
{
    private ?User $user = null;

    public function set(?User $user): void
    {
        $this->user = $user;
    }

    public function get(): ?User
    {
        return $this->user;
    }
}
