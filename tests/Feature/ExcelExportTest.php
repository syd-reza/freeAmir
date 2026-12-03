<?php

namespace Tests\Feature;

use App\Models\FiscalYear;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
use ZipArchive;

class ExcelExportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private int $fiscalYearId;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('en');

        $fiscalYear = FiscalYear::factory()->create();
        $this->fiscalYearId = $fiscalYear->id;

        $this->user = User::factory()->create();
        $fiscalYear->users()->attach($this->user);

        $this->user->givePermissionTo([
            Permission::firstOrCreate(['name' => 'products.export']),
            Permission::firstOrCreate(['name' => 'products.report']),
            Permission::firstOrCreate(['name' => 'report']),
        ]);

        $this->actingAs($this->user);
        $this->withCookies(['active-fiscal-year-id' => $this->fiscalYearId]);
        config(['active-fiscal-year-id' => $this->fiscalYearId]);
    }

    public function test_products_export_can_be_downloaded_as_excel(): void
    {
        Product::factory()->create([
            'fiscal_year_id' => $this->fiscalYearId,
            'name' => 'Excel Widget',
            'code' => 'EXCEL-1',
        ]);

        $response = $this->get(route('products.export', [
            'format' => 'xlsx',
            'cols_submitted' => 1,
            'columns' => ['code'],
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('Content-Disposition'));

        $content = $response->streamedContent();
        $this->assertStringStartsWith('PK', $content);

        $sheet = $this->sheetXml($content);
        $this->assertStringContainsString('Excel Widget', $sheet);
        $this->assertStringContainsString('EXCEL-1', $sheet);
    }

    public function test_warehouse_report_can_be_downloaded_as_excel(): void
    {
        Product::factory()->create([
            'fiscal_year_id' => $this->fiscalYearId,
            'name' => 'Warehouse Widget',
            'code' => 'WH-1',
        ]);

        $response = $this->post(route('report'), [
            'export' => 'warehouse_xlsx',
            'delivery' => 'download',
            'cols_submitted' => 1,
            'columns' => ['code'],
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $content = $response->streamedContent();
        $this->assertStringStartsWith('PK', $content);
        $this->assertStringContainsString('Warehouse Widget', $this->sheetXml($content));
    }

    private function sheetXml(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'freeamir-xlsx-test-');
        file_put_contents($path, $content);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        return (string) $sheet;
    }
}
