<?php

namespace wapmorgan\OpenApiGenerator\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use wapmorgan\OpenApiGenerator\Console\GenerateCommand;
use wapmorgan\OpenApiGenerator\ErrorableObject;
use wapmorgan\OpenApiGenerator\Generator\DefaultGenerator;
use wapmorgan\OpenApiGenerator\Integration\Yii2CodeScraper;

/**
 * Each scrape discovers controllers as PHP loads their files.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class Yii2HttpMethodTest extends TestCase
{
    private const APP = __DIR__.'/../Fixtures/yii2';
    private Yii2CodeScraper $scraper;
    private array $warnings = [];

    protected function setUp(): void
    {
        if (class_exists(\Yii::class)) {
            \Yii::setAlias('@app', self::APP);
        } else {
            require self::APP.'/framework.php';
        }
        $this->scraper = new Yii2CodeScraper();
        $this->collectWarnings($this->scraper);
    }

    public function testScrapeReadsMethodsFromInlineAndExternalActions(): void
    {
        [$specification] = $this->scraper->scrape(self::APP);
        $methods = array_column($specification->endpoints, 'httpMethod', 'id');

        $this->assertSame('HEAD', $methods['/items/status']);
        $this->assertSame('PATCH', $methods['/items/broken']);
        $this->assertSame('PATCH', $methods['/items/update']);
    }

    public function testInspectShowsPatchOperation(): void
    {
        $application = new Application();
        $application->add(new GenerateCommand());
        $command = new CommandTester($application->find('generate'));
        $command->execute(['--scraper' => 'yii2', '--inspect' => '/items/update', 'directory' => self::APP]);

        $this->assertStringContainsString('patch', $command->getDisplay());
        $this->assertStringContainsString('Update an item.', $command->getDisplay());
    }

    /** @dataProvider autoPostSettings */
    public function testOnlyExplicitGetOmitsRequestBody(bool $autoPost, string $implicitMethod): void
    {
        $paths = $this->generatePaths($autoPost);
        $this->assertSame(['get'], array_keys($paths['/items/{id}']));
        $explicitGet = $paths['/items/{id}']['get'];
        $this->assertArrayNotHasKey('requestBody', $explicitGet);
        $this->assertEquals(
            ['id' => 'path', 'filter' => 'query', 'X-Trace-Id' => 'header', 'locale' => 'cookie'],
            array_column($explicitGet['parameters'], 'in', 'name')
        );
        $inferredBody = $paths['/items/inferred'][$implicitMethod]['requestBody'];
        $this->assertSame('string', $inferredBody['content']['application/json']['schema']['type']);
        $this->assertStringContainsString('/items/{id}', implode("\n", $this->warnings));
    }

    public static function autoPostSettings(): array
    {
        return ['enabled' => [true, 'post'], 'disabled' => [false, 'get']];
    }

    public function testEverySupportedMethodIsSerializedAsAnOperation(): void
    {
        $paths = $this->generatePaths(true);
        $this->assertArrayNotHasKey('/items/broken', $paths);
        $expected = [
            '/items/{id}' => 'get',
            '/items/create' => 'post',
            '/items/replace' => 'put',
            '/items/update' => 'patch',
            '/items/remove' => 'delete',
            '/items/status' => 'head',
            '/items/options' => 'options',
            '/items/trace' => 'trace',
        ];
        foreach ($expected as $path => $method) {
            $this->assertSame([$method], array_keys($paths[$path]), $path);
        }
        $this->assertArrayHasKey('requestBody', $paths['/items/update']['patch']);
    }

    public function testInvalidMethodTagsWarnAndFallBackToInferredPost(): void
    {
        $paths = $this->generatePaths(true);
        $tagWarnings = array_filter($this->warnings, static function (string $warning): bool {
            return strpos($warning, '@httpMethod') !== false;
        });
        $this->assertCount(3, $tagWarnings);

        foreach (['/items/empty', '/items/unknown', '/items/repeated'] as $path) {
            $this->assertStringContainsString($path, implode("\n", $tagWarnings));
            $this->assertSame(['post'], array_keys($paths[$path]));
            $this->assertArrayHasKey('requestBody', $paths[$path]['post']);
        }
    }

    private function generatePaths(bool $autoPost): array
    {
        $generator = new DefaultGenerator();
        $generator->changeSetting(DefaultGenerator::CHANGE_GET_TO_POST_FOR_COMPLEX_PARAMETERS, $autoPost);
        $generator->changeSetting(DefaultGenerator::TREAT_COMPLEX_ARGUMENTS_AS_BODY, true);
        $this->collectWarnings($generator);

        [$result] = $generator->generate($this->scraper, self::APP);
        return json_decode($result->specification->toJson(), true, 512, JSON_THROW_ON_ERROR)['paths'];
    }

    private function collectWarnings(ErrorableObject $source): void
    {
        $source->setOnNoticeCallback(function (string $message, int $level): void {
            if ($level === ErrorableObject::NOTICE_WARNING) {
                $this->warnings[] = $message;
            }
        });
    }
}
