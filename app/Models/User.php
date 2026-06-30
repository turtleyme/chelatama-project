<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'permissions',
        'profile_photo_path',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
        ];
    }

    public const ROLE_ADMIN = 'admin';
    public const ROLE_MANAGER = 'manager';
    public const ROLE_FINANCE = 'finance';
    public const ROLE_STAFF = 'staff';

    public static function roles(): array
    {
        return [
            self::ROLE_ADMIN => 'Administrator',
            self::ROLE_MANAGER => 'Manager Proyek',
            self::ROLE_FINANCE => 'Finance',
            self::ROLE_STAFF => 'Staff',
        ];
    }

    public static function permissions(): array
    {
        return [
            'Proyek' => [
                'projects.view' => 'Melihat data proyek',
                'projects.create' => 'Menambah proyek',
                'projects.update' => 'Mengubah proyek',
                'projects.delete' => 'Menghapus proyek',
            ],
            'Pembayaran' => [
                'payments.view' => 'Melihat pembayaran',
                'payments.create' => 'Menambah pembayaran',
                'payments.update' => 'Mengubah pembayaran',
                'payments.delete' => 'Menghapus pembayaran',
            ],
            'Client' => [
                'clients.view' => 'Melihat client',
                'clients.create' => 'Menambah client',
                'clients.update' => 'Mengubah client',
                'clients.delete' => 'Menghapus client',
            ],
            'Project Manager' => [
                'project_managers.view' => 'Melihat project manager',
                'project_managers.create' => 'Menambah project manager',
                'project_managers.update' => 'Mengubah project manager',
                'project_managers.delete' => 'Menghapus project manager',
                'project_managers.export' => 'Export PDF, Excel, dan WhatsApp',
            ],
            'Master Data' => [
                'work_types.manage' => 'Mengelola jenis pekerjaan',
            ],
            'Laporan' => [
                'reports.view' => 'Melihat laporan',
                'reports.export' => 'Export laporan',
            ],
            'Administrator' => [
                'users.manage' => 'Mengelola user dan hak akses',
            ],
        ];
    }

    public static function permissionKeys(): array
    {
        return array_keys(array_merge(...array_values(self::permissions())));
    }

    public static function defaultPermissionsForRole(?string $role): array
    {
        return match ($role) {
            self::ROLE_MANAGER => [
                'projects.view',
                'projects.create',
                'projects.update',
                'clients.view',
                'clients.create',
                'clients.update',
                'project_managers.view',
                'project_managers.export',
                'work_types.manage',
                'reports.view',
            ],
            self::ROLE_FINANCE => [
                'projects.view',
                'payments.view',
                'payments.create',
                'payments.update',
                'reports.view',
                'reports.export',
            ],
            self::ROLE_STAFF => [
                'projects.view',
                'projects.create',
                'projects.update',
                'clients.view',
                'clients.create',
                'clients.update',
            ],
            self::ROLE_ADMIN => self::permissionKeys(),
            default => [],
        };
    }

    public function isRole(string|array $roles): bool
    {
        return in_array($this->role, (array) $roles, true);
    }

    public function roleLabel(): string
    {
        return self::roles()[$this->role] ?? 'Staff';
    }

    public function hasPermission(string|array $permissions): bool
    {
        if ($this->isRole(self::ROLE_ADMIN)) {
            return true;
        }

        $ownedPermissions = $this->permissions ?? [];

        foreach ((array) $permissions as $permission) {
            if (in_array($permission, $ownedPermissions, true)) {
                return true;
            }
        }

        return false;
    }
}
