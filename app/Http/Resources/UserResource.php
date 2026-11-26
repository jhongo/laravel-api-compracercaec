<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_names' => $this->first_names,
            'last_names' => $this->last_names,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'email_verified' => $this->email_verified_at !== null,
            'province' => $this->province,
            'address' => $this->address,
            'postal_code' => $this->postal_code,
            'birth_date' => $this->birth_date?->toDateString(),
            'has_password' => $this->hasPassword(),
            'google_linked' => $this->google_uid !== null,
            'avatar_url' => $this->avatar_url,
        ];
    }
}
