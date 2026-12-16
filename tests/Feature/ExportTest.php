<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** CSV exports use the same role scope and filters as the page they come from. */
class ExportTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function store(string $code): Store
    {
        return Store::where('store_code', $code)->firstOrFail();
    }

    /**
     * The CSV body as rows keyed by heading.
     *
     * @return list<array<string, string>>
     */
    private function csvRows(TestResponse $response): array
    {
        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content, 'CSV should start with a UTF-8 BOM for Excel.');

        $handle = fopen('php://memory', 'r+');
        fwrite($handle, substr($content, 3));
        rewind($handle);

        $headings = fgetcsv($handle, escape: '');
        $rows = [];
        while (($cells = fgetcsv($handle, escape: '')) !== false) {
            $rows[] = array_combine($headings, $cells);
        }
        fclose($handle);

        return $rows;
    }

    public function test_asset_export_has_the_agreed_columns_and_all_assets_for_hq(): void
    {
        $response = $this->actingAs($this->user('hq@inventory.test'))->get('/assets/export');
        $rows = $this->csvRows($response);

        $response->assertDownload('assets_'.now()->format('Y-m-d').'.csv');
        $this->assertSame([
            'Asset Tag', 'Equipment Name', 'Serial Number', 'Model Number', 'Manufacturer', 'Purchase Price',
            'Purchase Date', 'Payment Voucher Number', 'Department In Charge', 'Store Code', 'Store Name',
            'Status', 'Decommission Reason', 'Created At',
        ], array_keys($rows[0]));
        $this->assertCount(Asset::count(), $rows);
    }

    public function test_manager_asset_export_is_limited_to_their_store(): void
    {
        $rows = $this->csvRows($this->actingAs($this->user('manager.ctg@inventory.test'))
            ->get('/assets/export?store='.$this->store('DHK')->id)); // store filter is ignored for managers

        $this->assertCount(Asset::where('store_id', $this->store('CTG')->id)->count(), $rows);
        $this->assertSame(['CTG'], array_values(array_unique(array_column($rows, 'Store Code'))));
    }

    public function test_asset_export_applies_the_page_filters(): void
    {
        $rows = $this->csvRows($this->actingAs($this->user('hq@inventory.test'))
            ->get('/assets/export?status=on_loan&store='.$this->store('DHK')->id));

        $this->assertEqualsCanonicalizing(['DHK-0002', 'DHK-0005'], array_column($rows, 'Asset Tag'));

        $rows = $this->csvRows($this->actingAs($this->user('hq@inventory.test'))->get('/assets/export?search=CTG-0002'));
        $this->assertSame(['CTG-0002'], array_column($rows, 'Asset Tag'));
    }

    public function test_loan_export_is_scoped_and_filtered(): void
    {
        $rows = $this->csvRows($this->actingAs($this->user('manager.dhk@inventory.test'))->get('/loans/export'));

        $this->assertNotEmpty($rows);
        $this->assertSame(['Nusrat Jahan'], array_values(array_unique(array_column($rows, 'Staff Name'))));
        $this->assertNotContains('CTG-0002', array_column($rows, 'Asset Tag'));

        $active = $this->csvRows($this->actingAs($this->user('manager.dhk@inventory.test'))->get('/loans/export?status=active'));
        $this->assertEqualsCanonicalizing(['DHK-0002', 'DHK-0005'], array_column($active, 'Asset Tag'));

        $hq = $this->csvRows($this->actingAs($this->user('hq@inventory.test'))->get('/loans/export?search=CTG-0002'));
        $this->assertSame(['CTG-0002'], array_column($hq, 'Asset Tag'));
        $this->assertSame('Tanvir Hasan', $hq[0]['Staff Name']);
    }

    public function test_transfer_export_is_scoped_and_filtered(): void
    {
        $dhkManager = $this->user('manager.dhk@inventory.test');
        $ctgManager = $this->user('manager.ctg@inventory.test');

        $this->actingAs($dhkManager)->post('/transfers', [
            'asset_id' => Asset::where('asset_tag', 'DHK-0001')->value('id'),
            'to_store_id' => $this->store('CTG')->id,
        ])->assertSessionHasNoErrors();
        $this->actingAs($ctgManager)->post('/transfers', [
            'asset_id' => Asset::where('asset_tag', 'CTG-0001')->value('id'),
            'to_store_id' => $this->store('SYL')->id,
        ])->assertSessionHasNoErrors();

        $dhkRows = $this->csvRows($this->actingAs($dhkManager)->get('/transfers/export'));
        $this->assertSame(['DHK-0001'], array_column($dhkRows, 'Asset Tag'));
        $this->assertSame('Pending', $dhkRows[0]['Status']);

        $ctgRows = $this->csvRows($this->actingAs($ctgManager)->get('/transfers/export'));
        $this->assertEqualsCanonicalizing(['DHK-0001', 'CTG-0001'], array_column($ctgRows, 'Asset Tag'));

        $filtered = $this->csvRows($this->actingAs($this->user('hq@inventory.test'))->get('/transfers/export?search=CTG-0001'));
        $this->assertSame(['CTG-0001'], array_column($filtered, 'Asset Tag'));
        $this->assertSame([
            'Asset Tag', 'Equipment Name', 'From Store', 'To Store', 'Status', 'Initiated By',
            'Initiated At', 'Reviewed By', 'Reviewed At', 'Remarks',
        ], array_keys($filtered[0]));
    }

    public function test_staff_cannot_export(): void
    {
        $staff = $this->user('staff.dhk@inventory.test');

        foreach (['/assets/export', '/loans/export', '/transfers/export', '/audit-logs/export'] as $url) {
            $this->actingAs($staff)->get($url)->assertForbidden();
        }
    }
}
