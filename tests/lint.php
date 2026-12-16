<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$directories = [$root . '/src', $root . '/tests', $root . '/examples'];
$failures = [];

foreach ($directories as $directory) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
    foreach ($iterator as $file) {
        if (!$file instanceof \SplFileInfo || !$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $command = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname());
        exec($command, $output, $exitCode);
        if ($exitCode !== 0) {
            $failures[] = $file->getPathname() . ': ' . implode("\n", $output);
        }
        $output = [];
    }
}

if ($failures !== []) {
    fwrite(STDERR, implode("\n", $failures) . "\n");
    exit(1);
}

echo "PHP syntax check passed.\n";
