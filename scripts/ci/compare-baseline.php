<?php

declare(strict_types=1);

// PHPUnit 10 exits with 1 for failures and 2 for errors. Accept either
// only when the JUnit report accounts for it and matches the known results.
if ($argc !== 3 || ! in_array($argv[2], ['0', '1', '2'], true)) {
    fwrite(STDERR, "Usage: php compare-baseline.php <junit.xml> <PHPUnit exit status (0, 1 or 2)>\n");
    exit(1);
}

$baseline = file_get_contents(__DIR__.'/../../docs/v2/test-baseline.md');
if ($baseline === false || ! str_contains($baseline, '| Result | Class | Test |')) {
    fwrite(STDERR, "Could not read the Phase 1 baseline table.\n");
    exit(1);
}

preg_match_all('/^\| (failure|error|skipped) \| `([^`]+)` \| `([^`]+)` \|\h*$/m', $baseline, $rows, PREG_SET_ORDER);
$known = [];
foreach ($rows as [, $result, $class, $name]) {
    $known["$class::$name"] = $result;
}

libxml_use_internal_errors(true);
$report = simplexml_load_file($argv[1], options: LIBXML_NONET);
$tests = $report === false ? [] : $report->xpath('/testsuites/testsuite//testcase');
if (empty($tests) || count($tests) !== (int) $report->testsuite['tests']) {
    fwrite(STDERR, "PHPUnit did not produce a complete, non-empty JUnit report.\n");
    exit(1);
}

$observedStatus = 0;
$unexpected = [];
$matched = 0;
foreach ($tests as $test) {
    $class = preg_replace('/^Tests\\\\/', '', (string) $test['class']);
    $name = (string) $test['name'];
    if ($class === '' || $name === '') {
        fwrite(STDERR, "PHPUnit reported a test without a class or name.\n");
        exit(1);
    }

    $id = "$class::$name";
    foreach (['error' => 2, 'failure' => 1, 'skipped' => 0] as $result => $status) {
        if (! isset($test->$result)) {
            continue;
        }

        $observedStatus = max($observedStatus, $status);
        if (($known[$id] ?? null) !== $result) {
            $unexpected[] = "$result: $id";
        } else {
            $matched++;
        }
    }
}

if ($unexpected !== []) {
    fwrite(STDERR, "New or changed PHPUnit results:\n".implode("\n", $unexpected)."\n");
    exit(1);
}

if ($observedStatus !== (int) $argv[2]) {
    fwrite(STDERR, "PHPUnit's exit status did not match the JUnit results.\n");
    exit(1);
}

printf("Checked %d tests. All %d non-passing results match the Phase 1 baseline.\n", count($tests), $matched);
