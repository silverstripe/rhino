<?php

namespace App\Tests\Processors;

/**
 * FakeRestRequester that answers fetch() by path and records every call. No network, no DB.
 */
class PathRequester extends FakeRestRequester
{
    /**
     * @var array<int, array{0: string, 1: string, 2: string}> Recorded (path, account, repo) of each fetch() call.
     */
    public array $calls = [];

    /**
     * Initialises the requester with the root value to return for each path.
     *
     * @param array<string, mixed> $rootsByPath
     */
    public function __construct(private array $rootsByPath)
    {
        parent::__construct();
    }

    /**
     * Records the call and returns the configured root for the path, or an empty list.
     */
    public function fetch(
        string $path,
        string $postBody,
        string $account,
        string $repo,
        bool $refetch
    ): \stdClass {
        $this->calls[] = [$path, $account, $repo];
        return (object) ['root' => $this->rootsByPath[$path] ?? []];
    }

    /**
     * Returns null — no files are served.
     */
    public function fetchFile(
        string $account,
        string $repo,
        string $branch,
        string $filePath,
        bool $refetch
    ): mixed {
        return null;
    }
}
