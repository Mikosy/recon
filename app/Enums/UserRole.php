<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin      = 'admin';
    case Reconciler = 'reconciler';
    case Viewer     = 'viewer';
    case Engine     = 'engine';

    public function label(): string
    {
        return match ($this) {
            self::Admin      => 'Admin',
            self::Reconciler => 'Reconciler',
            self::Viewer     => 'Viewer',
            self::Engine     => 'Settlement Engine',
        };
    }

    /** @return Permission[] */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin      => Permission::cases(),
            self::Reconciler => [Permission::ViewBatches, Permission::UploadFile, Permission::ReviewBatches],
            self::Viewer     => [Permission::ViewBatches],
            self::Engine     => [Permission::IngestBatches],
        };
    }

    public function can(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}