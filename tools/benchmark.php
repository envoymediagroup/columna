<?php

// PHP 8.5: php tools/benchmark.php /path/to/src 100000 5
// One unmeasured warmup per workload; setup, validation and hashes are outside measurements.
use EnvoyMediaGroup\Columna\BundledReader;
use EnvoyMediaGroup\Columna\ColumnDefinition;
use EnvoyMediaGroup\Columna\CombinedWriter;
use EnvoyMediaGroup\Columna\Response;
use EnvoyMediaGroup\Columna\Writer;

if (PHP_VERSION_ID < 80500 || $argc !== 4 || !is_dir($argv[1]) ||
    !ctype_digit($argv[2]) || (int)$argv[2] < 400 ||
    !ctype_digit($argv[3]) || (int)$argv[3] < 1) {
    fwrite(STDERR, "Usage (PHP 8.5+): php tools/benchmark.php SOURCE_DIR ROWS>=400 REPEATS>=1\n");
    exit(1);
}
$source = realpath($argv[1]);
$rows = (int)$argv[2];
$repeats = (int)$argv[3];
spl_autoload_register(static function (string $class) use ($source): void {
    $prefix = 'EnvoyMediaGroup\\Columna\\';
    if (str_starts_with($class, $prefix)) {
        require $source . '/' . substr($class, strlen($prefix)) . '.php';
    }
});
// Load classes before measuring; always use the selected tree's existing bundle.
foreach ([Writer::class, CombinedWriter::class, BundledReader::class, Response::class, ColumnDefinition::class] as $class) {
    class_exists($class);
}
$directory = sys_get_temp_dir() . '/columna-bench-' . bin2hex(random_bytes(8));
if (!mkdir($directory, 0700)) {
    throw new RuntimeException('Cannot create fixture directory');
}
register_shutdown_function(static function () use ($directory): void {
    foreach (glob($directory . '/*') as $path) {
        unlink($path);
    }
    rmdir($directory);
});

function fingerprint(array $metadata, array $results): string {
    unset($metadata['host'], $metadata['ms_elapsed']);
    return hash('sha256', json_encode([$metadata, array_values($results)], JSON_THROW_ON_ERROR));
}

function verifyResult(object $result, array $expected): string {
    $meta = $result->getMetadata();
    $data = $result->getResults();
    if ($meta['status'] !== 'success' || $meta['matched_row_count'] !== $expected[0] ||
        $meta['result_row_count'] !== $expected[1] || count($data) !== $expected[1] ||
        $meta['sum'] !== $expected[2]) {
        throw new RuntimeException('Unexpected result counts or sum: ' . json_encode($meta));
    }
    $metricIndex = null;
    foreach ($meta['column_meta'] as $column) {
        if ($column['definition']['name'] === 'events') {
            $metricIndex = $column['index'];
        }
    }
    if ($metricIndex === null || array_sum(array_column($data, $metricIndex)) !== $expected[2]) {
        throw new RuntimeException('Result rows have incorrect metric total');
    }
    if ($result instanceof Response) {
        foreach ($data as $key => $row) {
            if ($key !== $row[0]) {
                throw new RuntimeException('Response key disagrees with row hash');
            }
        }
    }
    return fingerprint($meta, $data);
}

function measure(string $name, callable $prepare, callable $operation, callable $verify): void {
    global $repeats;
    $times = $peaks = [];
    $expectedHash = null;
    for ($i = -1; $i < $repeats; $i++) {
        $input = $prepare();
        gc_collect_cycles();
        memory_reset_peak_usage();
        $base = memory_get_usage(false);
        $start = hrtime(true);
        $result = $operation($input);
        $elapsed = (hrtime(true) - $start) / 1e6;
        $peak = max(0, memory_get_peak_usage(false) - $base) / 1048576;
        $hash = $verify($result);
        if ($expectedHash !== null && $hash !== $expectedHash) {
            throw new RuntimeException("Unstable fingerprint: {$name}");
        }
        $expectedHash = $hash;
        unset($result, $input);
        if ($i >= 0) {
            $times[] = $elapsed;
            $peaks[] = $peak;
        }
    }
    sort($times);
    sort($peaks);
    $middle = intdiv($repeats, 2);
    $median = static fn(array $values): float => ($values[$middle] + $values[intdiv($repeats - 1, 2)]) / 2;
    printf("%-33s %11.3f %11.3f %s\n", $name, $median($times), $median($peaks), $expectedHash);
}

$headers = ['account_id', 'active', 'campaign_id', 'country', 'events', 'price', 'referrer', 'url'];
$dimensions = [];
foreach ([['account_id', 'int', 0], ['active', 'bool', false], ['campaign_id', 'int', 0],
    ['country', 'string', ''], ['price', 'float', 0.0], ['referrer', 'string', ''], ['url', 'string', '']] as [$name, $type, $empty]) {
    $dimensions[] = new ColumnDefinition('dimension', $name, $type, $type === 'float' ? 2 : null, $empty);
}
$metric = new ColumnDefinition('metric', 'events', 'int', null, 0);
$date = '2026-01-15';
printf("PHP %s; source=%s; rows=%d; repeats=%d; RLE enabled; cardinality sort disabled\n", PHP_VERSION, $source, $rows, $repeats);
print "Warm median wall ms; median additional peak PHP MiB (used bytes, excludes prepared input).\n";
print "Workload                            median_ms    peak_MiB SHA256 (outside measurement)\n";

foreach (['repeated', 'varying'] as $pattern) {
    $data = [];
    $total = $selectedTotal = $selectedCount = 0;
    for ($i = 0; $i < $rows; $i++) {
        $value = $i % 997 === 0 ? null : ($pattern === 'repeated' ? 7 : 1 + ($i * 37) % 101);
        $data[] = [$i % 100, $i % 11 === 0 ? null : (bool)($i % 2), intdiv($i, 100) % 20,
            $i % 13 === 0 ? null : ['US', 'GB', 'CA', 'AU'][$i % 4], $value,
            $i % 17 === 0 ? null : ($i % 1000) / 100,
            $i % 19 === 0 ? null : 'https://search.example/query?q="analytics, reports"',
            'https://publisher.example/articles/' . $i . '/' . str_repeat('long-path-', 20) . '?source=bench&item=' . $i];
        $total += $value ?? 0;
        if ($i % 100 === 0) {
            $selectedCount++;
            $selectedTotal += $value ?? 0;
        }
    }
    $file = $directory . '/' . $pattern . '.scf';
    $write = static function () use ($date, $metric, $dimensions, $headers, &$data, $file): string {
        (new Writer())->writeFile($date, $metric, $dimensions, $headers, $data, $file, true, false);
        return $file;
    };
    $verifyFile = static function (string $path) use ($rows, $total): string {
        $handle = fopen($path, 'rb');
        $meta = json_decode(fgets($handle), true, 512, JSON_THROW_ON_ERROR);
        fclose($handle);
        if ($meta['count'] !== $rows || $meta['sum'] !== $total) {
            throw new RuntimeException('Incorrect written file counts or sum');
        }
        return hash_file('sha256', $path);
    };
    measure("{$pattern}/writer", static function () use ($file): void {
        if (is_file($file)) {
            unlink($file);
        }
    }, $write, $verifyFile);
    unset($write, $data);

    $read = static function (array $query) use ($date, $file): BundledReader {
        $reader = new BundledReader();
        $reader->run($date, 'events', $query[0], $query[1], $query[2], false, $file);
        return $reader;
    };
    $broad = [[['name' => 'account_id', 'comparator' => '>=', 'value' => 0]]];
    $selective = [[['name' => 'account_id', 'comparator' => '=', 'value' => 0]]];
    foreach ([['sum_broad', [[], $broad, true], [$rows, 1, $total]],
        ['sum_1pct', [[], $selective, true], [$selectedCount, 1, $selectedTotal]],
        ['unique_string', [['url', 'active', 'referrer'], $broad, false], [$rows, $rows, $total]]] as [$name, $query, $expected]) {
        measure("{$pattern}/{$name}", static fn(): array => $query, $read,
            static fn(object $result): string => verifyResult($result, $expected));
    }
    $uniqueQuery = [['url', 'active', 'referrer'], $broad, false];
    $expected = [$rows, $rows, $total];
    $reader = $read($uniqueQuery);
    $resultHash = verifyResult($reader, $expected);
    measure("{$pattern}/serialize", static fn(): BundledReader => $reader,
        static fn(BundledReader $input): string => $input->getResponsePayload(),
        static function (string $payload) use ($expected, $resultHash): string {
            $hash = verifyResult(new Response($payload), $expected);
            if ($hash !== $resultHash) {
                throw new RuntimeException('Payload round trip changed results');
            }
            $newline = strpos($payload, "\n");
            if ($newline === false) {
                throw new RuntimeException('Payload has no metadata line');
            }
            $meta = json_decode(substr($payload, 0, $newline), true, 512, JSON_THROW_ON_ERROR);
            unset($meta['host'], $meta['ms_elapsed']);
            $context = hash_init('sha256');
            hash_update($context, json_encode($meta, JSON_THROW_ON_ERROR) . "\n");
            hash_update($context, substr($payload, $newline + 1));
            return hash_final($context);
        });
    $payload = $reader->getResponsePayload();
    unset($reader);
    measure("{$pattern}/response_parse", static fn(): string => $payload,
        static fn(string $input): Response => new Response($input),
        static fn(Response $result): string => verifyResult($result, $expected));
    unset($payload);

    // Four copies produce long column lines even in a small smoke run.
    $segments = [];
    for ($i = 0; $i < 4; $i++) {
        $segments[] = $directory . "/{$pattern}-segment-{$i}.scf";
        copy($file, $segments[$i]);
    }
    $combined = $directory . '/combined.scf';
    measure("{$pattern}/combined_writer", static function () use ($combined): void {
        if (is_file($combined)) {
            unlink($combined);
        }
    }, static function () use ($date, $metric, $dimensions, $segments, $combined): string {
        (new CombinedWriter())->writeCombinedFile($date, $metric, $dimensions, $segments, $combined);
        return $combined;
    }, static function (string $path) use ($date, $broad, $rows, $total): string {
        $reader = new BundledReader();
        $reader->run($date, 'events', [], $broad, true, false, $path);
        verifyResult($reader, [$rows * 4, 1, $total * 4]);
        return hash_file('sha256', $path);
    });
}
