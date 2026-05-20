<?php

declare(strict_types=1);

use Hyperf\Database\Commands\Migrations\FreshCommand;
use Hyperf\Database\Commands\Migrations\GenMigrateCommand;
use Hyperf\Database\Commands\Migrations\InstallCommand;
use Hyperf\Database\Commands\Migrations\MigrateCommand;
use Hyperf\Database\Commands\Migrations\RefreshCommand;
use Hyperf\Database\Commands\Migrations\ResetCommand;
use Hyperf\Database\Commands\Migrations\RollbackCommand;
use Hyperf\Database\Commands\Migrations\StatusCommand;
use Hyperf\Database\Commands\Seeders\GenSeederCommand;
use Hyperf\Database\Commands\Seeders\SeedCommand;

return [
    InstallCommand::class,
    MigrateCommand::class,
    RollbackCommand::class,
    StatusCommand::class,
    FreshCommand::class,
    RefreshCommand::class,
    ResetCommand::class,
    GenMigrateCommand::class,
    SeedCommand::class,
    GenSeederCommand::class,
];