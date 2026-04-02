<?php

namespace Melassy\LaravelMaintenanceTasks\Support;

use Composer\Autoload\ClassLoader;
use Melassy\LaravelMaintenanceTasks\LaravelMaintenanceTasks;
use Melassy\LaravelMaintenanceTasks\Task;
use ReflectionClass;
use Symfony\Component\Finder\Finder;
use Throwable;

class TaskDiscovery
{
    /**
     * Discover all task classes in the configured namespace.
     *
     * @return list<class-string<Task>>
     */
    public static function allTasks(): array
    {
        $namespace = LaravelMaintenanceTasks::tasksNamespace();
        $directory = self::namespaceToDirectory($namespace);

        if (! is_dir($directory)) {
            return [];
        }

        $tasks = [];

        $files = Finder::create()->files()->name('*.php')->in($directory);

        $realDirectory = realpath($directory) ?: $directory;

        foreach ($files as $file) {
            $class = self::fileToClass($file->getRealPath(), $realDirectory, $namespace);

            if ($class === null) {
                continue;
            }

            try {
                if (! class_exists($class)) {
                    continue;
                }

                $reflection = new ReflectionClass($class);

                if (
                    $reflection->isAbstract()
                    || ! $reflection->isSubclassOf(Task::class)
                ) {
                    continue;
                }

                $tasks[] = $class;
            } catch (Throwable) {
                continue;
            }
        }

        sort($tasks);

        return $tasks;
    }

    /**
     * Check whether a given class is a valid, discoverable task.
     */
    public static function isValidTask(string $class): bool
    {
        try {
            if (! class_exists($class)) {
                return false;
            }

            $reflection = new ReflectionClass($class);

            return ! $reflection->isAbstract() && $reflection->isSubclassOf(Task::class);
        } catch (Throwable) {
            return false;
        }
    }

    private static function namespaceToDirectory(string $namespace): string
    {
        // Try to resolve via Composer ClassLoader
        $loader = self::getComposerLoader();

        if ($loader !== null) {
            $prefixes = array_merge(
                $loader->getPrefixesPsr4(),
                $loader->getPrefixes()
            );

            foreach ($prefixes as $prefix => $dirs) {
                if (str_starts_with($namespace, rtrim($prefix, '\\'))) {
                    $relative = ltrim(substr($namespace, strlen(rtrim($prefix, '\\'))), '\\');
                    $subPath = str_replace('\\', DIRECTORY_SEPARATOR, $relative);
                    foreach ((array) $dirs as $dir) {
                        $candidate = rtrim($dir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$subPath;
                        if (is_dir($candidate)) {
                            return $candidate;
                        }
                    }
                }
            }
        }

        // Fallback: convert namespace to path relative to app base path
        $relative = str_replace(['App\\', '\\'], ['app/', DIRECTORY_SEPARATOR], $namespace);

        return base_path($relative);
    }

    private static function fileToClass(string $file, string $directory, string $namespace): ?string
    {
        $relative = str_replace(
            [$directory.DIRECTORY_SEPARATOR, '/'],
            ['', '\\'],
            $file
        );

        $class = rtrim($namespace, '\\').'\\'.rtrim(str_replace(DIRECTORY_SEPARATOR, '\\', $relative), '.php');
        $class = preg_replace('/\.php$/', '', $class);

        return $class;
    }

    private static function getComposerLoader(): ?ClassLoader
    {
        // The Composer autoloader is typically the first registered spl autoload function
        foreach (spl_autoload_functions() as $function) {
            if (is_array($function) && $function[0] instanceof ClassLoader) {
                return $function[0];
            }
        }

        return null;
    }
}
