<?php

namespace App\Tests\Misc;

use App\Misc\FullSupportRule;
use App\Tests\Processors\PathRequester;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use SilverStripe\Dev\SapphireTest;

class FullSupportRuleTest extends SapphireTest
{
    private const TAGS_PATH = '/repos/silverstripe/silverstripe-framework/tags';

    public function testGetFrameworkHighestMajorUsesFrameworkItemOnly(): void
    {
        $items = [$this->getAdminItem(), $this->getFrameworkItem()];

        $this->assertSame(7, FullSupportRule::getFrameworkHighestMajor($items));
    }

    public function testGetFrameworkHighestMajorThrowsWithoutFrameworkItem(): void
    {
        $this->expectException(RuntimeException::class);

        FullSupportRule::getFrameworkHighestMajor([$this->getAdminItem()]);
    }

    public static function provideFrameworkTwoTagExists(): array
    {
        return [
            'exact tag only' => [7, ['7.2.0'], true],
            'exact tag among others' => [7, ['7.0.0', '7.1.0', '7.2.0', '6.2.0'], true],
            'near misses do not count' => [
                7,
                ['7.2.0-beta1', '7.2.0-rc1', '7.2.1', '7.2', 'v7.2.0', '6.2.0', '7.1.0'],
                false,
            ],
            'no tags' => [7, [], false],
            'other highest major' => [6, ['6.2.0'], true],
        ];
    }

    #[DataProvider('provideFrameworkTwoTagExists')]
    public function testFrameworkTwoTagExists(int $major, array $tags, bool $expected): void
    {
        $this->assertSame($expected, FullSupportRule::frameworkTwoTagExists($major, $tags));
    }

    public static function provideIsCmsMajorInFullSupport(): array
    {
        return [
            'H=7 no tag: 8' => [7, false, 8, true],
            'H=7 no tag: 7' => [7, false, 7, true],
            'H=7 no tag: 6' => [7, false, 6, true],
            'H=7 no tag: 5' => [7, false, 5, false],
            'H=7 no tag: 4' => [7, false, 4, false],
            'H=7 tagged: 8' => [7, true, 8, true],
            'H=7 tagged: 7' => [7, true, 7, true],
            'H=7 tagged: 6' => [7, true, 6, false],
            'H=7 tagged: 5' => [7, true, 5, false],
            'H=6 no tag: 6' => [6, false, 6, true],
            'H=6 no tag: 5' => [6, false, 5, true],
            'H=6 no tag: 4' => [6, false, 4, false],
            'H=6 tagged: 5' => [6, true, 5, false],
            'string input in support' => [7, false, '6', true],
            'string input not in support' => [7, false, '5', false],
        ];
    }

    #[DataProvider('provideIsCmsMajorInFullSupport')]
    public function testIsCmsMajorInFullSupport(int $highest, bool $twoTag, int|string $cmsMajor, bool $expected): void
    {
        $rule = new FullSupportRule($highest, $twoTag);

        $this->assertSame($expected, $rule->isCmsMajorInFullSupport($cmsMajor));
    }

    public function testFilterSupportedBranches(): void
    {
        $meta = ['majorVersionMapping' => ['4' => ['1'], '5' => ['2'], '6' => ['3'], '7' => ['4']]];
        $branches = ['2.4', '2', '3.1', '3.2', '3', '4'];

        $this->assertSame(
            ['3.1', '3.2', '3', '4'],
            (new FullSupportRule(7, false))->filterSupportedBranches($branches, $meta)
        );
        $this->assertSame(
            ['4'],
            (new FullSupportRule(7, true))->filterSupportedBranches($branches, $meta)
        );
        // module major 9 is unmapped, so it is kept
        $this->assertSame(
            ['9', '9.1'],
            (new FullSupportRule(7, false))->filterSupportedBranches(['2', '9', '9.1'], $meta)
        );
        // no metadata, so nothing can be mapped and everything is kept
        $this->assertSame(
            ['2.4', '2', '3'],
            (new FullSupportRule(7, false))->filterSupportedBranches(['2.4', '2', '3'], [])
        );
    }

    public static function provideCreateReadsFrameworkTags(): array
    {
        return [
            'beta and patch tags do not count' => [['7.2.0-beta1', '7.2.1', '7.1.0', '6.2.0'], true, true, false],
            'exact tag drops the previous major' => [['7.2.0', '7.1.0'], true, false, false],
        ];
    }

    #[DataProvider('provideCreateReadsFrameworkTags')]
    public function testCreateReadsFrameworkTagsOnce(
        array $tagNames,
        bool $expectedSeven,
        bool $expectedSix,
        bool $expectedFive
    ): void {
        $requester = new PathRequester([
            self::TAGS_PATH => array_map(fn (string $name) => (object) ['name' => $name], $tagNames),
        ]);

        $rule = FullSupportRule::create([$this->getFrameworkItem()], $requester, false);

        $this->assertSame([[self::TAGS_PATH, 'silverstripe', 'silverstripe-framework']], $requester->calls);
        $this->assertSame($expectedSeven, $rule->isCmsMajorInFullSupport(7));
        $this->assertSame($expectedSix, $rule->isCmsMajorInFullSupport(6));
        $this->assertSame($expectedFive, $rule->isCmsMajorInFullSupport(5));
    }

    public function testCreateTreatsNonListTagsResponseAsNoTags(): void
    {
        $requester = new PathRequester([self::TAGS_PATH => '']);

        $rule = FullSupportRule::create([$this->getFrameworkItem()], $requester, false);

        $this->assertTrue($rule->isCmsMajorInFullSupport(6));
        $this->assertFalse($rule->isCmsMajorInFullSupport(5));
    }

    private function getAdminItem(): array
    {
        return [
            'github' => 'silverstripe/silverstripe-admin',
            'packagist' => 'silverstripe/admin',
            'majorVersionMapping' => ['5' => ['2'], '6' => ['3'], '7' => ['4'], '8' => ['5']],
        ];
    }

    private function getFrameworkItem(): array
    {
        return [
            'github' => 'silverstripe/silverstripe-framework',
            'packagist' => 'silverstripe/framework',
            'majorVersionMapping' => ['6' => ['6'], '7' => ['7'], '4' => ['4'], '5' => ['5']],
        ];
    }
}
