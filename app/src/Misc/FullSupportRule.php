<?php

namespace App\Misc;

use App\DataFetcher\Requesters\AbstractRequester;
use RuntimeException;

/**
 * Decides which CMS majors are in full support. A port of the rule in gha-merge-up's funcs.sh:
 * a CMS major M is in full support when M >= H, or when M == H - 1 and framework has no H.2.0 tag,
 * where H is the highest CMS major in silverstripe/framework's majorVersionMapping.
 */
class FullSupportRule
{
    private const FRAMEWORK_TAGS_PATH = '/repos/silverstripe/silverstripe-framework/tags';

    public function __construct(private int $frameworkHighestMajor, private bool $frameworkTwoTagExists)
    {
    }

    /**
     * Builds the rule from supported-modules metadata and the framework tags (one API call).
     *
     * @param array $allRepositoryMetaData Flat list of supported-modules metadata items
     */
    public static function create(
        array $allRepositoryMetaData,
        AbstractRequester $requester,
        bool $refetch
    ): self {
        $highestMajor = self::getFrameworkHighestMajor($allRepositoryMetaData);
        $tags = $requester->fetch(
            self::FRAMEWORK_TAGS_PATH,
            '',
            'silverstripe',
            'silverstripe-framework',
            $refetch
        )->root;
        $tagNames = is_array($tags) ? array_map(fn($tag) => $tag->name ?? '', $tags) : [];
        return new self($highestMajor, self::frameworkTwoTagExists($highestMajor, $tagNames));
    }

    /**
     * Returns the highest CMS major in silverstripe/framework's majorVersionMapping.
     */
    public static function getFrameworkHighestMajor(array $allRepositoryMetaData): int
    {
        foreach ($allRepositoryMetaData as $item) {
            if (!is_array($item) || ($item['packagist'] ?? null) !== 'silverstripe/framework') {
                continue;
            }
            $majors = array_filter(array_keys($item['majorVersionMapping'] ?? []), 'is_numeric');
            if ($majors !== []) {
                return (int) max($majors);
            }
        }
        throw new RuntimeException('Could not find silverstripe/framework majorVersionMapping metadata');
    }

    /**
     * Returns true if a tag named exactly "{highest major}.2.0" exists.
     *
     * @param string[] $tagNames
     */
    public static function frameworkTwoTagExists(int $frameworkHighestMajor, array $tagNames): bool
    {
        return in_array("{$frameworkHighestMajor}.2.0", $tagNames, true);
    }

    public function isCmsMajorInFullSupport(int|string $cmsMajor): bool
    {
        $cmsMajor = (int) $cmsMajor;
        return $cmsMajor >= $this->frameworkHighestMajor
            || ($cmsMajor === $this->frameworkHighestMajor - 1 && !$this->frameworkTwoTagExists);
    }

    /**
     * Removes branches for CMS majors that are not in full support. Branches that cannot be mapped
     * to a CMS major are kept. Input order is kept.
     *
     * @param string[] $branches
     * @param array $repoMetaData Supported-modules metadata for the repo
     * @return string[]
     */
    public function filterSupportedBranches(array $branches, array $repoMetaData): array
    {
        $moduleMap = [];
        foreach ($repoMetaData['majorVersionMapping'] ?? [] as $cmsMajor => $moduleMajors) {
            if (is_numeric($cmsMajor) && isset($moduleMajors[0])) {
                $moduleMap[(string) $moduleMajors[0]] = (int) $cmsMajor;
            }
        }
        return array_values(array_filter($branches, function ($branch) use ($moduleMap) {
            $cmsMajor = $moduleMap[explode('.', (string) $branch)[0]] ?? null;
            return $cmsMajor === null || $this->isCmsMajorInFullSupport($cmsMajor);
        }));
    }
}
