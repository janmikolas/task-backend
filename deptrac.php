<?php

declare(strict_types=1);

use Deptrac\Deptrac\Contract\Config\Collector\BoolConfig;
use Deptrac\Deptrac\Contract\Config\Collector\ClassLikeConfig;
use Deptrac\Deptrac\Contract\Config\Collector\ComposerConfig;
use Deptrac\Deptrac\Contract\Config\Collector\LayerConfig;
use Deptrac\Deptrac\Contract\Config\DeptracConfig;
use Deptrac\Deptrac\Contract\Config\Layer;
use Deptrac\Deptrac\Contract\Config\Ruleset;

return static function (DeptracConfig $config): void {
    $sourceDirectory = __DIR__ . '/src';
    $analysisPaths = [$sourceDirectory];
    $requestedPath = getenv('DEPTRAC_PATH');

    if (is_string($requestedPath) && trim($requestedPath) !== '') {
        $resolvedPath = realpath(__DIR__ . '/' . ltrim($requestedPath, '/'));
        $isSourcePath = is_string($resolvedPath)
            && is_dir($resolvedPath)
            && ($resolvedPath === $sourceDirectory
                || str_starts_with($resolvedPath, $sourceDirectory . DIRECTORY_SEPARATOR));

        if (!$isSourcePath) {
            throw new InvalidArgumentException(sprintf(
                'DEPTRAC_PATH must be an existing directory inside %s; received %s.',
                $sourceDirectory,
                $requestedPath,
            ));
        }

        $analysisPaths = [$resolvedPath];
    }

    $namespaceSeparator = '\\';
    $architecturalDirectories = [
        'Domain' => true,
        'Application' => true,
        'Infrastructure' => true,
        'Presentation' => true,
    ];

    /** @var array<string, array<string, true>> $moduleComponents */
    $moduleComponents = [];
    $directoryIterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($sourceDirectory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST,
    );

    foreach ($directoryIterator as $entry) {
        if (!$entry->isDir() || !isset($architecturalDirectories[$entry->getFilename()])) {
            continue;
        }

        $moduleDirectory = dirname($entry->getPathname());
        $modulePath = substr($moduleDirectory, strlen($sourceDirectory) + 1);

        if ($modulePath === '') {
            continue;
        }

        $normalizedModulePath = str_replace(DIRECTORY_SEPARATOR, '/', $modulePath);
        $moduleComponents[$normalizedModulePath][$entry->getFilename()] = true;
    }

    ksort($moduleComponents);

    $composerLockContents = file_get_contents(__DIR__ . '/composer.lock');

    if ($composerLockContents === false) {
        throw new RuntimeException('Unable to read composer.lock for the Deptrac vendor layer.');
    }

    /** @var array{packages?: list<array{name?: mixed}>, packages-dev?: list<array{name?: mixed}>} $composerLock */
    $composerLock = json_decode($composerLockContents, true, 512, JSON_THROW_ON_ERROR);
    $vendorPackages = [];

    foreach (array_merge($composerLock['packages'] ?? [], $composerLock['packages-dev'] ?? []) as $package) {
        if (!isset($package['name']) || !is_string($package['name'])) {
            continue;
        }

        $vendorPackages[$package['name']] = $package['name'];
    }

    ksort($vendorPackages);

    $openApiMetadata = Layer::withName('External:OpenApiMetadata')->collectors(
        ClassLikeConfig::create('^(?:OpenApi\\|Nelmio\\ApiDocBundle\\).*'),
    );
    $authContracts = Layer::withName('External:AuthContracts')->collectors(
        ClassLikeConfig::create('^Doctrine\\ORM\\Mapping\\.*$'),
        ClassLikeConfig::create(
            '^Symfony\\Component\\Security\\Core\\User\\(?:UserInterface|PasswordAuthenticatedUserInterface)$',
        ),
    );
    $vendor = Layer::withName('External:Vendor')->collectors(
        BoolConfig::create(
            must: [
                ComposerConfig::create(
                    __DIR__ . '/composer.json',
                    __DIR__ . '/composer.lock',
                    array_values($vendorPackages),
                ),
            ],
            mustNot: [LayerConfig::create($openApiMetadata), LayerConfig::create($authContracts)],
        ),
    );
    $bootstrap = Layer::withName('Project:Bootstrap')->collectors(
        ClassLikeConfig::create('^App\\Kernel$'),
    );
    $domainPorts = Layer::withName('Project:DomainPorts')->collectors(
        ClassLikeConfig::create('^App\\.*\\Domain\\(?:(?:Port|Persistence|Repository)\\.*|.*Repository)$'),
    );
    $applicationPorts = Layer::withName('Project:ApplicationPorts')->collectors(
        ClassLikeConfig::create('^App\\.*\\Application\\(?:(?:Port|Persistence|Repository)\\.*|.*Repository)$'),
    );

    /** @var array<string, Layer> $domainLayers */
    $domainLayers = [];
    /** @var array<string, Layer> $applicationLayers */
    $applicationLayers = [];
    /** @var array<string, Layer> $httpBoundaryLayers */
    $httpBoundaryLayers = [];
    /** @var array<string, Layer> $infrastructureLayers */
    $infrastructureLayers = [];
    /** @var array<string, Layer> $presentationLayers */
    $presentationLayers = [];

    foreach ($moduleComponents as $modulePath => $components) {
        $layerPrefix = 'Module:' . str_replace('/', '.', $modulePath) . ':';
        $moduleNamespace = 'App' . $namespaceSeparator . str_replace('/', $namespaceSeparator, $modulePath);

        if (isset($components['Domain'])) {
            $domainLayers[$modulePath] = Layer::withName($layerPrefix . 'Domain')->collectors(
                BoolConfig::create(
                    must: [ClassLikeConfig::create(
                        '^' . $moduleNamespace . $namespaceSeparator . 'Domain' . $namespaceSeparator . '.*$',
                    )],
                    mustNot: [LayerConfig::create($domainPorts)],
                ),
            );
        }

        if (isset($components['Application'])) {
            $applicationLayers[$modulePath] = Layer::withName($layerPrefix . 'Application')->collectors(
                BoolConfig::create(
                    must: [ClassLikeConfig::create(
                        '^' . $moduleNamespace . $namespaceSeparator . 'Application' . $namespaceSeparator . '.*$',
                    )],
                    mustNot: [LayerConfig::create($applicationPorts)],
                ),
            );
        }

        if (isset($components['Infrastructure'])) {
            $infrastructureLayers[$modulePath] = Layer::withName($layerPrefix . 'Infrastructure')->collectors(
                ClassLikeConfig::create(
                    '^' . $moduleNamespace . $namespaceSeparator . 'Infrastructure' . $namespaceSeparator . '.*$',
                ),
            );
        }

        if (!isset($components['Presentation'])) {
            continue;
        }

        $httpBoundaryCollectors = [
            ClassLikeConfig::create(
                '^' . $moduleNamespace . $namespaceSeparator . 'Presentation' . $namespaceSeparator . 'Http' . $namespaceSeparator
                . '(?:Request' . $namespaceSeparator . '.*Request'
                . '|Response' . $namespaceSeparator . '.*(?:Response|Dto)'
                . '|Dto' . $namespaceSeparator . '.*Dto)$',
            ),
        ];

        if ($modulePath === 'Shared') {
            $httpBoundaryCollectors[] = ClassLikeConfig::create(
                '^App\\Shared\\Presentation\\Http\\Request\\RequestDtoInterface$',
            );
        }

        $httpBoundaryLayers[$modulePath] = Layer::withName($layerPrefix . 'HttpBoundary')->collectors(
            ...$httpBoundaryCollectors,
        );
        $presentationLayers[$modulePath] = Layer::withName($layerPrefix . 'Presentation')->collectors(
            BoolConfig::create(
                must: [
                    ClassLikeConfig::create(
                        '^' . $moduleNamespace . $namespaceSeparator . 'Presentation' . $namespaceSeparator . '.*$',
                    ),
                ],
                mustNot: [LayerConfig::create($httpBoundaryLayers[$modulePath])],
            ),
        );
    }

    /** @var list<Layer> $projectLayers */
    $projectLayers = array_merge(
        array_values($domainLayers),
        array_values($applicationLayers),
        array_values($httpBoundaryLayers),
        array_values($infrastructureLayers),
        array_values($presentationLayers),
        [$bootstrap, $domainPorts, $applicationPorts],
    );

    $unclassifiedProject = Layer::withName('Project:Unclassified')->collectors(
        BoolConfig::create(
            must: [ClassLikeConfig::create('^App\\.*')],
            mustNot: array_map(
                static fn (Layer $layer): LayerConfig => LayerConfig::create($layer),
                $projectLayers,
            ),
        ),
    );

    /**
     * @param list<Layer> ...$groups
     *
     * @return list<Layer>
     */
    $mergeLayers = static function (array ...$groups): array {
        $layers = [];

        foreach ($groups as $group) {
            foreach ($group as $layer) {
                $layers[$layer->name] = $layer;
            }
        }

        return array_values($layers);
    };

    $sharedModulePaths = array_values(array_filter(
        array_keys($moduleComponents),
        static fn (string $modulePath): bool => $modulePath === 'Shared'
            || str_ends_with($modulePath, '/Shared'),
    ));

    /**
     * Return the module's own layer plus shared layers visible from its namespace scope.
     * `Shared` is global; e.g. `Commerce/Shop/Shared` is visible only below `Commerce/Shop`.
     *
     * @param array<string, Layer> $layersByModule
     *
     * @return list<Layer>
     */
    $scopedLayers = static function (string $modulePath, array $layersByModule) use ($sharedModulePaths): array {
        $layers = [];

        if (isset($layersByModule[$modulePath])) {
            $layer = $layersByModule[$modulePath];
            $layers[$layer->name] = $layer;
        }

        foreach ($sharedModulePaths as $sharedModulePath) {
            if (!isset($layersByModule[$sharedModulePath])) {
                continue;
            }

            $scope = $sharedModulePath === 'Shared'
                ? ''
                : substr($sharedModulePath, 0, -strlen('/Shared'));
            $isVisible = $scope === ''
                || $modulePath === $scope
                || str_starts_with($modulePath, $scope . '/');

            if (!$isVisible) {
                continue;
            }

            $layer = $layersByModule[$sharedModulePath];
            $layers[$layer->name] = $layer;
        }

        return array_values($layers);
    };

    $allDomainLayers = array_values($domainLayers);
    $allApplicationLayers = array_values($applicationLayers);
    $domainDependencies = [...$allDomainLayers, $domainPorts];
    $applicationDependencies = [...$domainDependencies, ...$allApplicationLayers, $applicationPorts];
    $allLayers = array_merge(
        $projectLayers,
        [$unclassifiedProject, $openApiMetadata, $authContracts, $vendor],
    );
    $rulesets = [
        Ruleset::forLayer($bootstrap)->accesses($vendor, $authContracts),
        Ruleset::forLayer($unclassifiedProject),
        Ruleset::forLayer($openApiMetadata),
        Ruleset::forLayer($authContracts),
        Ruleset::forLayer($vendor),
        Ruleset::forLayer($domainPorts)->accesses(...$domainDependencies),
    ];

    foreach ($domainLayers as $modulePath => $domainLayer) {
        $allowedLayers = $modulePath === 'Auth' ? [...$domainDependencies, $authContracts] : $domainDependencies;
        $rulesets[] = Ruleset::forLayer($domainLayer)->accesses(...$allowedLayers);
    }

    foreach ([...$allApplicationLayers, $applicationPorts] as $applicationLayer) {
        $rulesets[] = Ruleset::forLayer($applicationLayer)->accesses(...$applicationDependencies);
    }

    foreach ($httpBoundaryLayers as $modulePath => $httpBoundaryLayer) {
        $allowedLayers = $mergeLayers(
            $allDomainLayers,
            $allApplicationLayers,
            $scopedLayers($modulePath, $httpBoundaryLayers),
            [$openApiMetadata, $vendor, $authContracts],
        );
        $rulesets[] = Ruleset::forLayer($httpBoundaryLayer)->accesses(...$allowedLayers);
    }

    foreach ($infrastructureLayers as $modulePath => $infrastructureLayer) {
        $allowedLayers = $mergeLayers(
            $applicationDependencies,
            $scopedLayers($modulePath, $infrastructureLayers),
            [$vendor, $authContracts],
        );
        $rulesets[] = Ruleset::forLayer($infrastructureLayer)->accesses(...$allowedLayers);
    }

    foreach ($presentationLayers as $modulePath => $presentationLayer) {
        $allowedLayers = $mergeLayers(
            $allDomainLayers,
            $allApplicationLayers,
            $scopedLayers($modulePath, $httpBoundaryLayers),
            $scopedLayers($modulePath, $presentationLayers),
            [$openApiMetadata, $vendor, $authContracts],
        );
        $rulesets[] = Ruleset::forLayer($presentationLayer)->accesses(...$allowedLayers);
    }

    $config
        ->paths(...$analysisPaths)
        ->cacheFile(__DIR__ . '/var/cache/deptrac.cache')
        ->layers(...$allLayers)
        ->rulesets(...$rulesets)
    ;
};
