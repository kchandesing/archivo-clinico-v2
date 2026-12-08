<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'nombres',
    'apellido_paterno',
    'apellido_materno',
    'email',
    'password',
    'activo',
    'fecha_creacion',
])]

#[Hidden(['password'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $table = 'usuarios';
    protected $primaryKey = 'id_usuario';
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'password'       => 'hashed',
            'activo'         => 'boolean',
            'fecha_creacion' => 'datetime',
        ];
    }

    public function getNameAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellido_paterno}");
    }

    public function adminlte_desc(): string
    {
        return $this->getRoleNames()->first() ?? 'Personal de Archivo';
    }
}
