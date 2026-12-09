<?php

namespace App\Tests\Processors;

use App\Misc\FullSupportRule;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\SupportedModules\MetaData;

class MergeUpsProcessorTest extends SapphireTest
{
    private bool $originalIsRunningUnitTests;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalIsRunningUnitTests = MetaData::$isRunningUnitTests;
        MetaData::$isRunningUnitTests = true;
    }

    protected function tearDown(): void
    {
        MetaData::$isRunningUnitTests = $this->originalIsRunningUnitTests;
        parent::tearDown();
    }

    public function testProcessDropsCmsFiveColumnsAndKeepsCmsSevenAndSix(): void
    {
        $processor = $this->createProcessor(
            ['1', '1.13', '2', '2.3', '2.4', '3', '3.0', '3.1', '3.2', '4'],
            ['1.13.0', '2.3.0', '2.4.0', '3.0.0', '3.1.0'],
            new FullSupportRule(7, false)
        );

        $rows = $processor->process(false);

        $this->assertCount(1, $rows);
        $this->assertSame([
            'account' => 'lorem',
            'repo' => 'ipsum',
            'Workflow status' => '[status-badge 3]',
            'CMS 7' => '4.x-dev',
            '|' => '',
            '6 to 7 status' => 'up-to-date',
            '| ' => '',
            'CMS 6 NextMin Branch' => '3.x-dev',
            'CMS 6 ToNextMin status' => 'up-to-date',
            'CMS 6 NextPat Branch' => '3.2.x-dev',
            'CMS 6 FromPrvMin status' => 'up-to-date',
            'CMS 6 PrvMin Branch' => '3.1.x-dev',
        ], $rows[0]);
    }

    public function testProcessDoesNotConsumeCmsFiveBranchIntoCmsSixColumn(): void
    {
        $processor = $this->createProcessor(['2.4', '3', '4'], ['2.4.0', '3.0.0'], new FullSupportRule(7, false));

        $row = $processor->process(false)[0];

        $this->assertSame('4.x-dev', $row['CMS 7']);
        $this->assertSame('3.x-dev', $row['CMS 6 NextMin Branch']);
        $this->assertSame('nothing', $row['CMS 6 ToNextMin status']);
        $this->assertSame('', $row['CMS 6 NextPat Branch']);
        $this->assertSame('nothing', $row['CMS 6 FromPrvMin status']);
        $this->assertSame('', $row['CMS 6 PrvMin Branch']);
        $this->assertStringNotContainsString('2.4', implode(' ', $row));
    }

    public function testProcessDropsCmsSixColumnsOnceFrameworkTwoTagExists(): void
    {
        $processor = $this->createProcessor(
            ['1', '1.13', '2', '2.3', '2.4', '3', '3.0', '3.1', '3.2', '4'],
            ['1.13.0', '2.3.0', '2.4.0', '3.0.0', '3.1.0'],
            new FullSupportRule(7, true)
        );

        $rows = $processor->process(false);

        $this->assertSame([
            'account' => 'lorem',
            'repo' => 'ipsum',
            'Workflow status' => '[status-badge 3]',
            'CMS 7' => '4.x-dev',
        ], $rows[0]);
    }

    private function createProcessor(array $branches, array $tags, FullSupportRule $rule): TestMergeUpsProcessor
    {
        $toObjects = fn (array $names) => array_map(fn (string $name) => (object) ['name' => $name], $names);
        $requester = new PathRequester([
            '/repos/lorem/ipsum?paginate=0' => (object) ['default_branch' => '3'],
            '/repos/lorem/ipsum/branches' => $toObjects($branches),
            '/repos/lorem/ipsum/tags' => $toObjects($tags),
        ]);

        return new TestMergeUpsProcessor(
            $requester,
            ['majorVersionMapping' => ['4' => ['1'], '5' => ['2'], '6' => ['3'], '7' => ['4']]],
            $rule
        );
    }
}
