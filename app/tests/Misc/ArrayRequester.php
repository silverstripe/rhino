<?php

namespace App\Tests\Misc;

use App\DataFetcher\Requesters\AbstractRequester;
use stdClass;

/**
 * Test requester that serves files from an in-memory array instead of making HTTP requests.
 */
class ArrayRequester extends AbstractRequester
{
    /**
     * Initialises the requester with the in-memory file map and the framework tag names to serve.
     *
     * @param string[] $frameworkTags
     */
    public function __construct(private array $files, private array $frameworkTags = [])
    {
    }

    /**
     * Returns 'array' as the requester type identifier.
     */
    public function getType(): string
    {
        return 'array';
    }

    /**
     * Returns the parsed file content from the in-memory array keyed by filename.
     */
    public function fetchFile(
        string $account,
        string $repo,
        string $branch,
        string $filePath,
        bool $refetch
    ): mixed {
        return match ($filePath) {
            'consts.php' => $this->files['consts.php'],
            'data.json' => json_decode($this->files['data.json']),
            'repositories.json' => json_decode($this->files['repositories.json']),
            default => null,
        };
    }

    /**
     * Serves the framework tags from memory without touching the database or network.
     */
    public function fetch(
        string $path,
        string $postBody,
        string $account,
        string $repo,
        bool $refetch
    ): stdClass {
        $tags = $path === '/repos/silverstripe/silverstripe-framework/tags'
            ? array_map(fn (string $name) => (object) ['name' => $name], $this->frameworkTags)
            : [];
        return (object) ['root' => $tags];
    }

    /**
     * Returns an empty string — no HTTP requests are made by this requester.
     */
    protected function fetchDataFromApi(string $path, string $postBody = ''): string
    {
        return '';
    }
}
