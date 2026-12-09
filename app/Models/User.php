<?php

namespace App\Models;

use App\Support\Roles;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'phone', 'role', 'client_id', 'supplier_id', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function isStaff(): bool
    {
        return Roles::isStaff($this->role);
    }

    public function isExecutive(): bool
    {
        return Roles::isExecutive($this->role);
    }

    public function roleLabel(): string
    {
        return Roles::labels()[$this->role] ?? ucwords(str_replace('_', ' ', (string) $this->role));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isStaff(),
            'client' => $this->role === Roles::CLIENT && filled($this->client_id) || $this->isExecutive(),
            'supplier' => $this->role === Roles::SUPPLIER && filled($this->supplier_id) || $this->isExecutive(),
            default => false,
        };
    }
}
