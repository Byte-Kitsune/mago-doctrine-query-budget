<?php

declare(strict_types=1);

$report = json_decode(file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
$actual = [];
foreach ($report['issues'] as $issue) {
    if (!str_ends_with($issue['code'], '/query-budget-inspection')) continue;
    $evidence = json_decode(substr($issue['notes'][0], strlen('query-budget-evidence: ')), true, 512, JSON_THROW_ON_ERROR);
    $actual[substr(strstr($evidence['entrypoint'], '::'), 2)] = [$evidence['lower_bound'], $evidence['upper_bound']];
}
$expected = [
    'plain' => [1, 1],
    // Creating the closure calls nothing, but evaluates the given arguments exactly once.
    'created' => [0, 0], 'createdWithVariadic' => [0, 0], 'creationArguments' => [1, 1],
    'invoked' => [2, 2], 'argumentsRunOnce' => [3, 3], 'mapped' => [3, 3],
    'pipeMethod' => [1, 1], 'pipeFunction' => [1, 1], 'pipeStatic' => [1, 1], 'pipeNamed' => [1, 1],
    'pipeChain' => [1, 1], 'pipeSource' => [2, 2],
    // Parameters behind `...` are not modeled, so an invocation stays unknown.
    'variadicInvoked' => [0, null],
];
ksort($expected);
ksort($actual);
if ($actual !== $expected) throw new RuntimeException('Unexpected partial application budgets: ' . json_encode($actual));
echo count($expected) . " partial application budgets passed\n";
