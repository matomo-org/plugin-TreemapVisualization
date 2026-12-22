<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\TreemapVisualization\tests\Integration;

use Piwik\DataTable;
use Piwik\Plugins\TreemapVisualization\Visualizations\Treemap;
use Piwik\Tests\Framework\Fixture;
use Piwik\Tests\Framework\TestCase\IntegrationTestCase;
use Piwik\View;

class TestTreemap extends Treemap
{
    public $templateVariables = [];

    public function assignTemplateVar($vars, $value = null)
    {
        if (is_string($vars)) {
            $this->templateVariables[$vars] = $value;
        } elseif (is_array($vars)) {
            $this->templateVariables = array_merge($this->templateVariables, $vars);
        }

        parent::assignTemplateVar($vars, $value);
    }
}

/**
 * @group TreemapVisualization
 * @group TreemapTest
 * @group Plugins
 */
class TreemapTest extends IntegrationTestCase
{
    private $backupGet;

    public function setUp(): void
    {
        parent::setUp();

        Fixture::createSuperUser();
        Fixture::createWebsite('2025-01-01 00:00:00');

        $this->backupGet = $_GET;
        $_GET = ['idSite' => 1, 'period' => 'day', 'date' => '2025-02-03'];
    }

    public function tearDown(): void
    {
        $_GET = $this->backupGet;

        parent::tearDown();
    }

    public function testRenderSetsTheHeightOfAValidAvailableHeight(): void
    {
        $html = $this->renderWithAvailableSize('400', '300');

        $this->assertStringContainsString('style="height:300px"', $html);
    }

    /**
     * @dataProvider getInvalidSizes
     */
    public function testRenderSetsNoHeightForAnInvalidAvailableHeight($size): void
    {
        $html = $this->renderWithAvailableSize($size, $size);

        $this->assertStringNotContainsString('style="height', $html);
    }

    public function getInvalidSizes(): array
    {
        return [
            ['abc'],
            ['12px'],
            ['0'],
            ['-5'],
        ];
    }

    private function renderWithAvailableSize(string $width, string $height): string
    {
        $_GET['availableWidth'] = $width;
        $_GET['availableHeight'] = $height;

        $visualization = new TestTreemap('DevicesDetection.getBrowsers', 'DevicesDetection.getBrowsers');
        $visualization->beforeLoadDataTable();

        $view = new View(Treemap::TEMPLATE_FILE);
        $view->assign($visualization->templateVariables);
        $view->generator = $visualization->generator;
        $view->dataTable = new DataTable();

        return $view->render();
    }
}
