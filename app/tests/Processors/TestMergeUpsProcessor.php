<?php

namespace App\Tests\Processors;

use App\DataFetcher\Requesters\AbstractRequester;
use App\DataFetcher\Requesters\RestRequester;
use App\Misc\FullSupportRule;
use App\Processors\MergeUpsProcessor;

/**
 * MergeUpsProcessor subclass with injected fakes for isolated unit testing.
 */
class TestMergeUpsProcessor extends MergeUpsProcessor
{
    /**
     * Initialises the processor with a fake requester, repo metadata and full-support rule.
     */
    public function __construct(
        private PathRequester $requester,
        private array $repoMetaData,
        private FullSupportRule $rule
    ) {
    }

    /**
     * Returns the injected requester.
     */
    protected function createRequester(): RestRequester
    {
        return $this->requester;
    }

    /**
     * Returns a single hardcoded repo.
     */
    protected function getRepoList(): array
    {
        return [['lorem', 'ipsum']];
    }

    /**
     * Returns the injected supported-modules metadata for the repo.
     */
    protected function getRepositoryMetaData(string $githubRepository): array
    {
        return $this->repoMetaData;
    }

    /**
     * Returns the injected full-support rule.
     */
    protected function createFullSupportRule(AbstractRequester $requester, bool $refetch): FullSupportRule
    {
        return $this->rule;
    }

    /**
     * Returns a predictable badge string rather than fetching a real GHA status.
     */
    protected function getGhaStatusBadge(
        RestRequester $requester,
        bool $refetch,
        string $account,
        string $repo,
        string $branch,
        string $runName
    ): string {
        return "[status-badge {$branch}]";
    }
}
