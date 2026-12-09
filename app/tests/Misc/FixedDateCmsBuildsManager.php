<?php

namespace App\Tests\Misc;

use App\Misc\CmsBuildsManager;
use DateTimeImmutable;

/**
 * CmsBuildsManager with a fixed current date for deterministic test results.
 */
class FixedDateCmsBuildsManager extends CmsBuildsManager
{
    /**
     * Initialises the manager with the fixed date to use in place of the real current date.
     */
    public function __construct(
        private DateTimeImmutable $currentDate,
        private array $locksteppedRepos = [],
        private array $supportedModuleMajorMappings = []
    ) {
    }

    /**
     * Prevents any real network call. Returns only the framework item, which the full-support rule needs
     * (highest major 7); the lockstepped and module-mapping paths are bypassed by the overrides below.
     */
    protected function fetchAllRepositoryMetaData(bool $refetch): array
    {
        return [[
            'github' => 'silverstripe/silverstripe-framework',
            'packagist' => 'silverstripe/framework',
            'majorVersionMapping' => ['4' => ['4'], '5' => ['5'], '6' => ['6'], '7' => ['7']],
        ]];
    }

    /**
     * Returns injected lockstepped metadata instead of calling the supported-modules API.
     *
     * @return array<string, array<string, string[]>>
     */
    protected function loadLocksteppedRepos(bool $refetch): array
    {
        return $this->locksteppedRepos;
    }

    /**
     * Returns injected supported-module major mappings instead of calling the supported-modules API.
     *
     * @return array<string, array<string, string[]>>
     */
    protected function loadSupportedModuleMajorMappings(bool $refetch): array
    {
        return $this->supportedModuleMajorMappings;
    }

    /**
     * Returns the fixed date provided at construction rather than the real current date.
     */
    protected function getCurrentDateNZT(): DateTimeImmutable
    {
        return $this->currentDate;
    }
}
