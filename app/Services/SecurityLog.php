<?php

namespace App\Services;

use App\Models\SecurityEvent;
use App\Models\User;

class SecurityLog
{
    /** Never pass secrets, passwords, codes or tokens in $metadata. */
    public function record(string $type, ?User $user = null, ?string $email = null, array $metadata = [], ?User $actor = null): SecurityEvent
    {
        $request = request();

        return SecurityEvent::create([
            'user_id' => $user?->id,
            'actor_id' => $actor?->id ?? (auth()->check() ? auth()->id() : null),
            'type' => $type,
            'email' => $email !== null ? mb_substr($email, 0, 255) : $user?->email,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ]);
    }
}
