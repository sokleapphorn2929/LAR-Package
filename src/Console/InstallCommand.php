<?php

namespace LarPackage\AuthKit\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Laravel\Fortify\Features;
use LarPackage\AuthKit\Support\AuthKit;
use LarPackage\AuthKit\Support\UserModelPatcher;

class InstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auth-kit:install
        {--force : Overwrite existing configuration files and published views}
        {--views : Publish the Blade views into resources/views/vendor/auth-kit}
        {--skip-model : Do not update the user model}
        {--migrate : Run database migrations after installing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install the Auth Kit configuration, migrations, views and user model traits';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $this->components->info('Installing Auth Kit...');

        $this->installConfig(
            root: dirname(__DIR__, 2),
            source: 'stubs/fortify.php',
            target: config_path('fortify.php'),
            label: 'Fortify configuration',
            force: $force,
            hint: 'Merge the features (including emailVerification), limiters and passkeys sections from the package stubs/fortify.php file.',
        );

        $this->installConfig(
            root: dirname(__DIR__, 2),
            source: 'config/auth-kit.php',
            target: config_path('auth-kit.php'),
            label: 'Auth Kit configuration',
            force: $force,
        );

        $this->installMigrations(dirname(__DIR__, 2).'/database/migrations', $force);

        if ($this->option('views')) {
            $parameters = ['--tag' => 'auth-kit-views'];

            if ($force) {
                $parameters['--force'] = true;
            }

            $this->call('vendor:publish', $parameters);
        }

        if (! $this->option('skip-model')) {
            $this->patchUserModel();
        }

        $this->environmentChecks();

        if ($this->option('migrate')) {
            $this->call('migrate', ['--force' => true]);
        }

        $this->nextSteps();

        return self::SUCCESS;
    }

    /**
     * Copy a configuration file into the application.
     */
    protected function installConfig(string $root, string $source, string $target, string $label, bool $force, ?string $hint = null): void
    {
        if (File::exists($target) && ! $force) {
            $this->components->warn("{$label} already exists; left unchanged. Use --force to overwrite.");

            if ($hint !== null) {
                $this->line('  '.$hint);
            }

            return;
        }

        File::ensureDirectoryExists(dirname($target));
        File::copy($root.'/'.$source, $target);

        $this->components->task("Published {$label}");
    }

    /**
     * Copy the package migrations into the application.
     */
    protected function installMigrations(string $sourceDir, bool $force): void
    {
        $targetDir = database_path('migrations');

        File::ensureDirectoryExists($targetDir);

        foreach (File::files($sourceDir) as $file) {
            $target = $targetDir.DIRECTORY_SEPARATOR.$file->getFilename();

            if (File::exists($target) && ! $force) {
                $this->components->warn("Migration [{$file->getFilename()}] already exists; skipped.");

                continue;
            }

            File::copy($file->getPathname(), $target);
            $this->components->task("Published migration {$file->getFilename()}");
        }
    }

    /**
     * Add Fortify's 2FA and passkey traits/interface to the user model.
     */
    protected function patchUserModel(): void
    {
        $model = AuthKit::userModel();
        $emailVerification = in_array(
            Features::emailVerification(),
            config('fortify.features', []),
            true
        );

        $result = (new UserModelPatcher)->patch($model, $emailVerification);

        if ($result['status'] === 'patched') {
            $this->components->task("Updated {$model}");
            $this->line('  Backup: '.$result['backup']);

            return;
        }

        if ($result['status'] === 'noop') {
            $this->components->task("{$model} already has the required traits and interfaces");

            return;
        }

        $this->components->warn($result['message']);
        $this->line('  Add the following manually to '.$model.':');
        $this->line('    use Illuminate\Contracts\Auth\MustVerifyEmail;');
        $this->line('    use LarPackage\AuthKit\Concerns\QueuesAuthEmails;');
        $this->line('    use Laravel\Fortify\Contracts\PasskeyUser;');
        $this->line('    use Laravel\Fortify\PasskeyAuthenticatable;');
        $this->line('    use Laravel\Fortify\TwoFactorAuthenticatable;');
        $this->line('    class User extends Authenticatable implements PasskeyUser, MustVerifyEmail');
        $this->line('    {');
        $this->line('        use TwoFactorAuthenticatable, PasskeyAuthenticatable, QueuesAuthEmails;');
        $this->line('    }');
    }

    /**
     * Warn about common environment problems.
     */
    protected function environmentChecks(): void
    {
        if (empty(config('app.key'))) {
            $this->components->warn('APP_KEY is empty. Run php artisan key:generate before using authentication.');
        }

        $url = (string) config('app.url');
        $host = parse_url($url, PHP_URL_HOST);
        $scheme = parse_url($url, PHP_URL_SCHEME);

        if ($scheme === 'http' && ! in_array($host, ['localhost', '127.0.0.1', '[::1]', '::1'], true)) {
            $this->components->warn('Passkeys require a secure origin. Set APP_URL to your https:// address.');
        }
    }

    /**
     * Print the post-install steps.
     */
    protected function nextSteps(): void
    {
        $migrated = (bool) $this->option('migrate');

        $this->newLine();
        $this->components->info('Auth Kit installed.');

        if (! $migrated) {
            $this->line('  Next: run <fg=yellow>php artisan migrate</>');
        }

        $login = parse_url(AuthKit::route('login') ?? '/login', PHP_URL_PATH);
        $register = parse_url(AuthKit::route('register') ?? '/register', PHP_URL_PATH);
        $account = parse_url(AuthKit::route('auth-kit.account') ?? '/auth-kit/account', PHP_URL_PATH);

        $this->line("  Login: {$login}   Register: {$register}   Security: {$account}");
        $this->line('  Email verification links and sign-in codes use your Laravel mailer (configure MAIL_* for production).');
        $this->line('  Passkeys need APP_URL set to your real origin (HTTPS outside localhost).');
        $this->line('  If configuration is cached, run <fg=yellow>php artisan config:clear</>.');
    }
}
