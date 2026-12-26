<?php

declare(strict_types=1);

namespace McpCompatibility;

require __DIR__.'/compatibility.php';
require __DIR__.'/../../vendor/autoload.php';

function package(string $name, string $version, string $ref): array
{
    $repository = $name;

    return [
        'name' => $name, 'version' => $version,
        'source' => ['type' => 'git', 'url' => "https://github.com/{$repository}.git", 'reference' => $ref],
        'dist' => ['type' => 'zip', 'url' => "https://api.github.com/repos/{$repository}/zipball/{$ref}", 'reference' => $ref],
    ];
}

function rejects(callable $callback, string $label): void
{
    try {
        $callback();
    } catch (\RuntimeException) {
        return;
    }
    throw new \RuntimeException("Guard accepted negative control: {$label}");
}

$root = readJson($argv[1] ?? __DIR__.'/../../composer.json');
$candidate = ['name' => CORE, 'require' => ['laravel/ai' => '^0.11.2']];
$controls = 0;
$published = [
    '0.26' => [PUBLISHED_026_REF, '0.11.3', '^0.11.2'],
    '0.30' => [PUBLISHED_030_REF, '1.3.0', '^1.3.0'],
];
foreach (LANES as $lane) {
    $adoption = str_starts_with($lane, 'adoption-');
    $native1 = str_starts_with($lane, 'native1-');
    $core028 = str_contains($lane, '-028');
    $core029 = str_contains($lane, '-029');
    $core030 = str_starts_with($lane, 'published-0.30-');
    $isCandidate = $adoption || $native1;
    $minor = $core030 ? '0.30' : '0.26';
    [$coreRef, $aiVersion, $aiConstraint] = $adoption
        ? [CANDIDATE_REF, '0.11.3', '^0.11.2']
        : $published[$minor];
    if ($native1) {
        [$coreRef, $aiVersion, $aiConstraint] = [$core029 ? NATIVE1_CANDIDATE_029_REF : ($core028 ? NATIVE1_CANDIDATE_028_REF : NATIVE1_CANDIDATE_REF), '1.3.0', '^1.0'];
    }
    $candidate['require']['laravel/ai'] = $aiConstraint;
    if ($core029) {
        $candidate['require']['illuminate/concurrency'] = '^13.46.0';
    }
    $set = packages([
        package(CORE, $native1 ? ($core029 ? '0.29.0' : ($core028 ? '0.28.0' : '0.27.0')) : ($adoption ? '0.26.0' : 'v'.$minor.'.0'), $coreRef),
        package('laravel/ai', 'v'.$aiVersion, $core030 ? PUBLISHED_030_AI_MINIMUM_REF : ($native1 ? NATIVE1_AI_MINIMUM_REF : AI_MINIMUM_REF)),
        package('laravel/framework', $core029 || $core030 ? 'v13.46.0' : 'v13.16.0', str_repeat('b', 40)),
        package('laravel/mcp', 'v1.2.1', MCP_MINIMUM_REF),
    ]);
    $set[CORE]['require']['laravel/ai'] = $aiConstraint;
    verify($set, $set, $lane);
    $prepared = prepare($root, $lane, $candidate);
    check($lane !== 'lowest' || $prepared === $root, 'Lowest lane must keep original constraints.');
    check(! $isCandidate || $prepared['repositories'][0]['package']['source']['reference'] === $coreRef, 'Candidate must be immutable.');
    check(! $isCandidate || $prepared['require-dev']['laravel/ai'] === (str_ends_with($lane, '-minimum') ? $aiVersion : $aiConstraint), 'Wrong AI lane pin.');

    check($prepared['require']['laravel/mcp'] === (str_ends_with($lane, '-minimum') ? '1.2.1' : '^1.2.1'), 'Wrong MCP lane constraint.');
    check(! in_array($lane, ['native1-029-minimum', 'published-0.30-minimum'], true) || $prepared['require-dev']['laravel/framework'] === '13.46.0', 'Wrong core 0.29 Laravel minimum pin.');

    // Mutate the Composer evidence shape, both independently and in agreement.
    foreach (array_keys($set) as $name) {
        foreach (['version', 'source', 'dist'] as $field) {
            $bad = $set;
            unset($bad[$name][$field]);
            rejects(fn () => verify($set, $bad, $lane), "missing installed {$field}");
            rejects(fn () => verify($bad, $set, $lane), "missing locked {$field}");
            $controls += 2;
        }
        foreach (['dev-main', 'v99.0.0'] as $version) {
            $bad = $set;
            $bad[$name]['version'] = $version;
            rejects(fn () => verify($bad, $bad, $lane), "incorrect {$name} version");
            $controls++;
        }
        $bad = $set;
        $bad[$name]['source']['url'] = 'https://github.com/example/fork.git';
        rejects(fn () => verify($bad, $bad, $lane), 'fork source');
        $bad = $set;
        $bad[$name]['dist']['url'] = 'https://example.com/patched.zip';
        rejects(fn () => verify($bad, $bad, $lane), 'replaced archive');
        $bad = $set;
        $bad[$name]['dist']['reference'] = str_repeat('d', 40);
        rejects(fn () => verify($bad, $bad, $lane), 'archive ref mismatch');
        $bad = $set;
        $bad[$name]['source']['reference'] = 'main';
        $bad[$name]['dist']['reference'] = 'main';
        $bad[$name]['dist']['url'] = 'https://api.github.com/repos/'.$name.'/zipball/main';
        rejects(fn () => verify($bad, $bad, $lane), 'moving source ref');
        $bad = $set;
        $bad[$name]['source']['type'] = 'svn';
        rejects(fn () => verify($bad, $bad, $lane), 'wrong source type');
        $bad = $set;
        $bad[$name]['dist'] = ['type' => 'path', 'url' => '/tmp/local-package', 'reference' => str_repeat('a', 40)];
        rejects(fn () => verify($bad, $bad, $lane), 'path distribution');
        foreach (['version', 'source', 'dist'] as $field) {
            $bad = $set;
            $replacement = package($name, 'v5.1.0', str_repeat('9', 40));
            $bad[$name][$field] = $replacement[$field];
            rejects(fn () => verify($set, $bad, $lane), 'installed field mismatch');
            rejects(fn () => verify($bad, $set, $lane), 'locked field mismatch');
            $controls += 2;
        }
        $controls += 6;
    }
    foreach (['locked', 'installed', 'both'] as $missing) {
        $lock = $set;
        $installed = $set;
        if ($missing !== 'installed') {
            unset($lock[CORE]['require']['laravel/ai']);
        }
        if ($missing !== 'locked') {
            unset($installed[CORE]['require']['laravel/ai']);
        }
        rejects(fn () => verify($lock, $installed, $lane), 'missing '.$missing.' core AI contract');
        $controls++;
    }
    $bad = $set;
    $bad[CORE]['require']['laravel/ai'] = '^99.0';
    rejects(fn () => verify($set, $bad, $lane), 'lock/install core AI contract mismatch');
    rejects(fn () => verify($bad, $set, $lane), 'installed/lock core AI contract mismatch');
    rejects(fn () => verify($bad, $bad, $lane), 'unsatisfied actual core AI contract');
    $controls += 3;
    foreach ($isCandidate ? [] : ($core030 ? ['1.0.0', '1.2.3'] : ['0.10.3', '1.3.0']) as $incompatibleAi) {
        $bad = $set;
        $bad['laravel/ai']['version'] = $incompatibleAi;
        rejects(fn () => verify($bad, $bad, $lane), 'official stable AI outside resolved core contract');
        $controls++;
    }
    foreach (['0.10.3', '0.11.0', '0.11.1'] as $oldAi) {
        if ($adoption) {
            $bad = $set;
            $bad['laravel/ai']['version'] = $oldAi;
            rejects(fn () => verify($bad, $bad, $lane), 'old AI');
            $controls++;
        }
    }
    foreach (['0.8.0', '0.11.2'] as $oldVersion) {
        $bad = $set;
        $bad['laravel/mcp']['version'] = $oldVersion;
        rejects(fn () => verify($bad, $bad, $lane), 'old MCP');
        $controls++;
        if ($native1) {
            $bad = $set;
            $bad['laravel/ai']['version'] = $oldVersion;
            rejects(fn () => verify($bad, $bad, $lane), 'old AI on native1 candidate');
            $controls++;
        }
    }
    $bad = $set;
    $bad['laravel/mcp']['version'] = 'v1.2.0';
    rejects(fn () => verify($bad, $bad, $lane), 'MCP below 1.2.1');
    $controls++;
    if (str_ends_with($lane, '-minimum')) {
        $bad = $set;
        $bad['laravel/mcp']['version'] = 'v1.2.2';
        rejects(fn () => verify($bad, $bad, $lane), 'MCP above the exact minimum');
        $controls++;
    }
    if ($lane === 'lowest') {
        $bad = $set;
        $bad[CORE]['version'] = 'v0.25.0';
        rejects(fn () => verify($bad, $bad, $lane), 'core below the oldest installable line');
        $bad = $set;
        $bad[CORE] = array_replace($set[CORE], package(CORE, '0.26.0', CANDIDATE_REF));
        rejects(fn () => verify($bad, $bad, $lane), 'unpublished candidate as published core');
        $controls += 2;
        foreach (['0.10.3' => str_repeat('a', 40), '0.11.2' => str_repeat('a', 40), '1.3.0' => NATIVE1_AI_MINIMUM_REF] as $wrongAi => $wrongAiRef) {
            $bad = $set;
            $bad['laravel/ai'] = package('laravel/ai', 'v'.$wrongAi, $wrongAiRef);
            rejects(fn () => verify($bad, $bad, $lane), 'AI outside the lowest core 0.26 resolution');
            $controls++;
        }
    }
    if ($isCandidate && str_ends_with($lane, '-minimum')) {
        $bad = $set;
        $bad['laravel/ai']['version'] = $native1 ? 'v1.0.0' : 'v0.11.2';
        rejects(fn () => verify($bad, $bad, $lane), 'AI minimum blocked by a security advisory');
        $controls++;
    }
    if ($core030) {
        check($prepared['require'][CORE] === '0.30.0' && ! isset($prepared['repositories']), 'Core 0.30 lanes must install the published package.');
        check($prepared['require-dev']['laravel/ai'] === ($lane === 'published-0.30-minimum' ? '1.3.0' : '^1.3.0'), 'Wrong core 0.30 AI lane pin.');
        $bad = $set;
        $bad[CORE] = array_replace($set[CORE], package(CORE, '0.29.0', NATIVE1_CANDIDATE_029_REF));
        rejects(fn () => verify($bad, $bad, $lane), 'previous core generation');
        $bad = $set;
        $bad['laravel/ai']['version'] = 'v1.2.3';
        rejects(fn () => verify($bad, $bad, $lane), 'AI below the core 0.30 minimum');
        $bad = $set;
        $bad[CORE]['require']['laravel/ai'] = '^1.0';
        rejects(fn () => verify($bad, $bad, $lane), 'stale core AI contract');
        $bad = $set;
        $bad['laravel/framework'] = package('laravel/framework', 'v13.45.0', str_repeat('b', 40));
        rejects(fn () => verify($bad, $bad, $lane), 'Laravel below the core 0.30 minimum');
        $controls += 4;
    }
    $differentInstalled = $set;
    $differentInstalled['laravel/framework'] = package('laravel/framework', $core029 || $core030 ? 'v13.46.1' : 'v13.17.0', str_repeat('e', 40));
    rejects(fn () => verify($set, $differentInstalled, $lane), 'valid installed package differs from lock');
    $controls++;
    foreach ([CORE, 'laravel/ai', 'laravel/mcp'] as $name) {
        if ($name !== CORE && ! str_ends_with($lane, '-minimum') && ! ($name === 'laravel/ai' && $lane === 'lowest')) {
            continue;
        }
        $bad = $set;
        $bad[$name] = array_replace($set[$name], package($name, $set[$name]['version'], str_repeat('d', 40)));
        rejects(fn () => verify($bad, $bad, $lane), 'wrong pinned commit in otherwise consistent evidence');
        $controls++;
    }
    if ($core028) {
        $bad = $set;
        $bad[CORE] = array_replace($set[CORE], package(CORE, '0.27.0', NATIVE1_CANDIDATE_REF));
        rejects(fn () => verify($bad, $bad, $lane), 'previous native core generation');
        $controls++;
    }
    if ($core029) {
        $bad = $set;
        $bad['laravel/framework']['version'] = 'v13.45.0';
        rejects(fn () => verify($bad, $bad, $lane), 'Laravel below the core 0.29 floor');
        $controls++;
        $badCandidate = $candidate;
        $badCandidate['require']['illuminate/concurrency'] = '^13.45.0';
        rejects(fn () => prepare($root, $lane, $badCandidate), 'candidate with a lower concurrency floor');
        $controls++;
        $newer = $set;
        $newer['laravel/framework']['version'] = 'v13.46.1';
        if ($lane === 'native1-029-minimum') {
            rejects(fn () => verify($newer, $newer, $lane), 'Laravel above the exact core 0.29 minimum');
            $controls++;
        } else {
            verify($newer, $newer, $lane);
        }
        $bad = $set;
        $bad[CORE] = array_replace($set[CORE], package(CORE, '0.28.0', NATIVE1_CANDIDATE_028_REF));
        rejects(fn () => verify($bad, $bad, $lane), 'previous native core generation');
        $controls++;
    }
}
rejects(fn () => prepare($root, 'adoption-current', ['name' => 'example/fork', 'require' => ['laravel/ai' => '^0.11.2']]), 'wrong manifest identity');
rejects(fn () => prepare($root, 'adoption-current', ['name' => CORE, 'require' => ['laravel/ai' => '^0.10']]), 'wrong manifest contract');
rejects(fn () => prepare($root, 'native1-current', ['name' => 'example/fork', 'require' => ['laravel/ai' => '^1.0']]), 'wrong native1 manifest identity');
rejects(fn () => prepare($root, 'native1-current', ['name' => CORE, 'require' => ['laravel/ai' => '^0.11.2']]), 'old native1 manifest contract');
rejects(fn () => prepare($root, 'adoption-current', ['name' => CORE, 'require' => ['laravel/ai' => '^1.0']]), 'new AI on old candidate');
$badMcpRoot = $root;
$badMcpRoot['require']['laravel/mcp'] = '^1.0';
rejects(fn () => prepare($badMcpRoot, 'native1-current', ['name' => CORE, 'require' => ['laravel/ai' => '^1.0']]), 'old MCP manifest');
$badRoot = $root;
$badRoot['require'][CORE] = '^0.26';
rejects(fn () => prepare($badRoot, 'adoption-current', ['name' => CORE, 'require' => ['laravel/ai' => '^0.11.2']]), 'dropped supported ranges');
$badRoot['require'][CORE] = '^0.19 || ^0.20 || ^0.21 || ^0.22 || ^0.23 || ^0.24 || ^0.25 || ^0.26 || ^0.27 || ^0.28 || ^0.29 || ^0.30';
rejects(fn () => prepare($badRoot, 'adoption-current', ['name' => CORE, 'require' => ['laravel/ai' => '^0.11.2']]), 'restored untested ranges');
rejects(fn () => verify([], [], 'unknown'), 'unknown lane');
echo count(LANES).' positive lanes and '.($controls + 9)." negative dependency controls passed.\n";
