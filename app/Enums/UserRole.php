<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin      = 'admin';
    case Reconciler = 'reconciler';
    case Viewer     = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Admin      => 'Admin',
            self::Reconciler => 'Reconciler',
            self::Viewer     => 'Viewer',
        };
    }

    /** @return Permission[] */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin      => Permission::cases(),
            self::Reconciler => [Permission::ViewBatches, Permission::CreateBatch, Permission::UploadFile],
            self::Viewer     => [Permission::ViewBatches],
        };
    }

    public function can(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}