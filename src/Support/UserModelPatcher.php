<?php

namespace LarPackage\AuthKit\Support;

use Illuminate\Support\Facades\File;
use ReflectionClass;

class UserModelPatcher
{
    /**
     * Traits required on the authenticatable model.
     *
     * @var list<class-string>
     */
    public const REQUIRED_TRAITS = [
        'Laravel\\Fortify\\TwoFactorAuthenticatable',
        'Laravel\\Fortify\\PasskeyAuthenticatable',
        'LarPackage\\AuthKit\\Concerns\\QueuesAuthEmails',
    ];

    /**
     * Interfaces required on the authenticatable model.
     *
     * @var list<class-string>
     */
    public const REQUIRED_INTERFACES = [
        'Laravel\\Fortify\\Contracts\\PasskeyUser',
        'Illuminate\\Contracts\\Auth\\MustVerifyEmail',
    ];

    /**
     * Add the Fortify traits and interface to the configured user model.
     *
     * @return array{status: 'noop'|'patched'|'failed', file: string|null, backup: string|null, message: string}
     */
    public function patch(string $modelClass, bool $includeEmailVerification = true): array
    {
        if (! class_exists($modelClass)) {
            return $this->result('failed', message: "User model [{$modelClass}] could not be loaded.");
        }

        $reflection = new ReflectionClass($modelClass);
        $file = $reflection->getFileName();

        if (! is_string($file) || ! is_file($file)) {
            return $this->result('failed', message: "The source file for [{$modelClass}] could not be located.");
        }

        $implemented = class_implements($modelClass) ?: [];
        $traits = class_uses_recursive($modelClass);

        $requiredInterfaces = array_values(array_filter(
            self::REQUIRED_INTERFACES,
            fn (string $interface): bool => $includeEmailVerification
                || $interface !== 'Illuminate\\Contracts\\Auth\\MustVerifyEmail',
        ));

        $missingInterfaces = array_values(array_filter(
            $requiredInterfaces,
            fn (string $interface): bool => ! in_array($interface, $implemented, true),
        ));
        $missingTraits = array_values(array_filter(
            self::REQUIRED_TRAITS,
            fn (string $trait): bool => ! in_array($trait, $traits, true),
        ));

        if ($missingInterfaces === [] && $missingTraits === []) {
            return $this->result('noop', $file, message: "{$modelClass} already has the required traits and interfaces.");
        }

        $source = file_get_contents($file);

        if ($source === false) {
            return $this->result('failed', $file, message: "The source file [{$file}] could not be read.");
        }

        $shortName = $reflection->getShortName();
        $original = $source;

        $requiredImports = [];

        foreach ($missingInterfaces as $interface) {
            $requiredImports[] = $interface;
        }

        foreach ($missingTraits as $trait) {
            $requiredImports[] = $trait;
        }

        $imports = '';

        foreach ($requiredImports as $fqcn) {
            $short = class_basename($fqcn);

            if (preg_match('/^use\s+[^;]*\b'.preg_quote($short, '/').'\s*;/m', $source)) {
                continue;
            }

            $imports .= "use {$fqcn};\n";
        }

        if ($imports !== '') {
            $source = $this->insertImports($source, $imports);
        }

        if ($missingInterfaces !== []) {
            $shortInterfaces = array_map('class_basename', $missingInterfaces);
            $count = 0;

            $source = preg_replace_callback(
                '/(class\s+'.preg_quote($shortName, '/').'\b)([^{]*?)(\{)/',
                function (array $matches) use ($shortInterfaces) {
                    $tail = $matches[2];
                    $toAdd = array_values(array_filter(
                        $shortInterfaces,
                        fn (string $interface): bool => ! preg_match(
                            '/\b'.preg_quote($interface, '/').'\b/',
                            $tail
                        ),
                    ));

                    if ($toAdd === []) {
                        return $matches[0];
                    }

                    $trimmed = rtrim($tail);
                    $trailing = substr($tail, strlen($trimmed));
                    $separator = preg_match('/\bimplements\b/', $trimmed) ? ', ' : ' implements ';

                    return $matches[1].$trimmed.$separator.implode(', ', $toAdd).$trailing.$matches[3];
                },
                $source,
                1,
                $count,
            );

            if ($count === 0) {
                return $this->result('failed', $file, message: "Could not find the class declaration for [{$shortName}]; add the Fortify traits and interface manually.");
            }
        }

        if ($missingTraits !== []) {
            $source = $this->addTraits($source, $shortName, $missingTraits);
        }

        if ($source === $original) {
            return $this->result('failed', $file, message: "No changes were made to [{$file}].");
        }

        $backupDir = storage_path('auth-kit-backups');
        File::ensureDirectoryExists($backupDir);

        $backup = $backupDir.DIRECTORY_SEPARATOR.basename($file).'.'.date('Ymd-His').'.bak';

        File::copy($file, $backup);

        if (File::put($file, $source) === false) {
            return $this->result('failed', $file, $backup, "Unable to write [{$file}].");
        }

        return $this->result('patched', $file, $backup, "Updated {$modelClass} with the required authentication traits and interfaces.");
    }

    /**
     * Insert import statements after the last top-level import (or namespace).
     */
    protected function insertImports(string $source, string $imports): string
    {
        if (preg_match_all('/^use\s+[^;]+;\s*$/m', $source, $matches, PREG_OFFSET_CAPTURE)) {
            $last = end($matches[0]);
            $position = $last[1] + strlen($last[0]);

            return substr_replace($source, $imports, $position, 0);
        }

        if (preg_match('/^namespace\s+[^;]+;\s*$/m', $source, $match, PREG_OFFSET_CAPTURE)) {
            $position = $match[0][1] + strlen($match[0][0]);

            return substr_replace($source, "\n".$imports, $position, 0);
        }

        $position = strpos($source, '<?php');
        $position = $position === false ? 0 : $position + 5;

        return substr_replace($source, "\n".$imports, $position, 0);
    }

    /**
     * Add trait names to the class's trait "use" statement.
     *
     * @param  list<class-string>  $missingTraits
     */
    protected function addTraits(string $source, string $shortName, array $missingTraits): string
    {
        if (! preg_match('/class\s+'.preg_quote($shortName, '/').'\b[^{]*\{/', $source, $match, PREG_OFFSET_CAPTURE)) {
            return $source;
        }

        $braceOffset = $match[0][1] + strlen($match[0][0]) - 1;
        $body = substr($source, $braceOffset + 1);
        $shortTraits = array_map('class_basename', $missingTraits);

        if (preg_match('/^([ \t]*)use\s+([^;]+);/m', $body, $traitMatch, PREG_OFFSET_CAPTURE)) {
            $existing = array_values(array_filter(array_map('trim', explode(',', $traitMatch[2][0]))));

            foreach ($shortTraits as $shortTrait) {
                if (! in_array($shortTrait, $existing, true)) {
                    $existing[] = $shortTrait;
                }
            }

            $replacement = $traitMatch[1][0].'use '.implode(', ', $existing).';';
            $body = substr_replace($body, $replacement, $traitMatch[0][1], strlen($traitMatch[0][0]));
        } else {
            $body = "\n    use ".implode(', ', $shortTraits).';'.$body;
        }

        return substr($source, 0, $braceOffset + 1).$body;
    }

    /**
     * Build a result array.
     *
     * @return array{status: 'noop'|'patched'|'failed', file: string|null, backup: string|null, message: string}
     */
    protected function result(string $status, ?string $file = null, ?string $backup = null, string $message = ''): array
    {
        return [
            'status' => $status,
            'file' => $file,
            'backup' => $backup,
            'message' => $message,
        ];
    }
}
