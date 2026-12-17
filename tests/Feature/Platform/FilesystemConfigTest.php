<?php

/**
 * @param  array<string, string>  $overrides
 * @return array<string, mixed>
 */
function filesystemConfigWith(array $overrides): array
{
    $previous = [];

    foreach ($overrides as $key => $value) {
        $previous[$key] = [
            'env' => $_ENV[$key] ?? null,
            'server' => $_SERVER[$key] ?? null,
            'putenv' => getenv($key),
        ];

        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv("{$key}={$value}");
    }

    try {
        return require config_path('filesystems.php');
    } finally {
        foreach ($previous as $key => $old) {
            if ($old['env'] === null) {
                unset($_ENV[$key]);
            } else {
                $_ENV[$key] = $old['env'];
            }

            if ($old['server'] === null) {
                unset($_SERVER[$key]);
            } else {
                $_SERVER[$key] = $old['server'];
            }

            if ($old['putenv'] === false) {
                putenv($key);
            } else {
                putenv("{$key}={$old['putenv']}");
            }
        }
    }
}

it('memakai driver local untuk kedua disk secara default', function () {
    $config = filesystemConfigWith(['FILESYSTEM_BACKEND' => 'local']);

    expect($config['disks']['local']['driver'])->toBe('local')
        ->and($config['disks']['public']['driver'])->toBe('local')
        ->and($config['disks']['local']['root'])->toBe(storage_path('app/private'))
        ->and($config['disks']['public']['root'])->toBe(storage_path('app/public'));
});

it('memakai bucket privat dan publik pada backend s3', function () {
    $config = filesystemConfigWith([
        'FILESYSTEM_BACKEND' => 's3',
        'AWS_ACCESS_KEY_ID' => 'test-key',
        'AWS_SECRET_ACCESS_KEY' => 'test-secret',
        'AWS_REGION' => 'ap-southeast-1',
        'AWS_ENDPOINT' => 'https://storage.example.test',
        'AWS_PRIVATE_BUCKET' => 'aygkos-private-test',
        'AWS_PUBLIC_BUCKET' => 'aygkos-public-test',
        'AWS_PUBLIC_URL' => 'https://storage.example.test/aygkos-public-test',
        'AWS_USE_PATH_STYLE_ENDPOINT' => 'true',
    ]);

    expect($config['disks']['local']['driver'])->toBe('s3')
        ->and($config['disks']['local']['bucket'])->toBe('aygkos-private-test')
        ->and($config['disks']['public']['driver'])->toBe('s3')
        ->and($config['disks']['public']['bucket'])->toBe('aygkos-public-test')
        ->and($config['disks']['local']['endpoint'])->toBe('https://storage.example.test')
        ->and($config['disks']['local']['region'])->toBe('ap-southeast-1')
        ->and($config['disks']['local']['key'])->toBe('test-key')
        ->and($config['disks']['local']['use_path_style_endpoint'])->toBeTrue()
        ->and($config['disks']['public']['url'])->toBe('https://storage.example.test/aygkos-public-test');
});

it('memprioritaskan kredensial FILESYSTEM_* atas AWS_*', function () {
    $config = filesystemConfigWith([
        'FILESYSTEM_BACKEND' => 's3',
        'AWS_ACCESS_KEY_ID' => 'fallback-key',
        'AWS_SECRET_ACCESS_KEY' => 'fallback-secret',
        'FILESYSTEM_ACCESS_KEY_ID' => 'vercel-key',
        'FILESYSTEM_SECRET_ACCESS_KEY' => 'vercel-secret',
    ]);

    expect($config['disks']['local']['key'])->toBe('vercel-key')
        ->and($config['disks']['local']['secret'])->toBe('vercel-secret');
});
