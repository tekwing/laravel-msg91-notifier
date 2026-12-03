<?php

namespace Tekwing\Msg91Notifier\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class InstallMsg91UiCommand extends Command
{
    protected $signature = 'msg91:install-ui {--force : Overwrite existing MSG91 UI files}';

    protected $description = 'Scaffold the MSG91 controller, Blade view, and route file into isolated project folders';

    public function handle(Filesystem $files): int
    {
        $controllerDir = app_path('Http/Controllers/Msg');
        $viewDir = resource_path('views/msg');

        $targets = [
            'controller' => $controllerDir . '/Msg91SettingsController.php',
            'view'       => $viewDir . '/index.blade.php',
            'routes'     => base_path('routes/msg.web.php'),
        ];

        $alreadyExists = collect($targets)->contains(fn (string $path) => $files->exists($path));

        if ($alreadyExists && ! $this->option('force')) {
            if (! $this->confirm('One or more MSG91 UI files already exist. Overwrite them?', false)) {
                $this->info('Installation cancelled. Existing files were not modified.');

                return self::SUCCESS;
            }
        }

        $files->ensureDirectoryExists($controllerDir);
        $files->ensureDirectoryExists($viewDir);

        $files->copy(__DIR__ . '/../../stubs/Msg91SettingsController.stub', $targets['controller']);
        $files->copy(__DIR__ . '/../../resources/views/index.blade.php', $targets['view']);
        $files->copy(__DIR__ . '/../../stubs/msg.web.stub', $targets['routes']);

        $this->info('MSG91 UI files created successfully:');
        $this->line('  - app/Http/Controllers/Msg/Msg91SettingsController.php');
        $this->line('  - resources/views/msg/index.blade.php');
        $this->line('  - routes/msg.web.php');
        $this->newLine();
        $this->comment('Include routes/msg.web.php inside your preferred middleware group in routes/web.php:');
        $this->line("  Route::middleware(['web', 'auth'])->group(function () {");
        $this->line("      require __DIR__.'/msg.web.php';");
        $this->line('  });');

        return self::SUCCESS;
    }
}