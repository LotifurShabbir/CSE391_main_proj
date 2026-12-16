<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Store;
use App\Services\BulkImportService;
use App\Services\CsvExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bulk import of assets and users from .csv / .xlsx (HQ and Store Managers).
 * The checking and saving lives in BulkImportService; this controller only
 * handles the upload and sends the result back to the page.
 */
class ImportController extends Controller
{
    public function __construct(private BulkImportService $importer) {}

    /** GET /imports — the two upload forms, column guides and any row errors. */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('imports.index', [
            'stores' => $user->isHq() ? Store::active()->orderBy('store_code')->get() : collect([$user->store]),
            'departments' => Department::active()->orderBy('name')->pluck('name'),
            'importErrors' => session('import_errors', []),
            'importType' => session('import_type'),
        ]);
    }

    /** GET /imports/templates/{type} — a CSV with the header row and two example rows. */
    public function template(Request $request, string $type): StreamedResponse
    {
        $template = $this->importer->template($type, $request->user());

        return CsvExporter::download(Str::singular($type).'_import_template', $template['columns'], $template['rows'], dated: false);
    }

    /** POST /imports/assets */
    public function assets(Request $request): RedirectResponse
    {
        $request->validateWithBag('assets', ['file' => $this->fileRules()], [], ['file' => 'asset file']);

        $result = $this->importer->importAssets($request->file('file'), $request->user());

        return $this->finish($result, 'assets', 'asset');
    }

    /** POST /imports/users */
    public function users(Request $request): RedirectResponse
    {
        $request->validateWithBag('users', ['file' => $this->fileRules()], [], ['file' => 'user file']);

        $result = $this->importer->importUsers($request->file('file'), $request->user());

        return $this->finish($result, 'users', 'user');
    }

    /**
     * @param  array{imported: int, errors: list<array{row: int|null, messages: list<string>}>}  $result
     */
    private function finish(array $result, string $type, string $noun): RedirectResponse
    {
        if ($result['errors']) {
            return redirect()->route('imports.index')
                ->with('import_errors', $result['errors'])
                ->with('import_type', $type);
        }

        return redirect()->route('imports.index')
            ->with('success', $result['imported'].' '.Str::plural($noun, $result['imported']).' imported successfully.');
    }

    /** @return list<string> */
    private function fileRules(): array
    {
        return ['required', 'file', 'extensions:csv,xlsx', 'mimes:csv,txt,xlsx', 'max:2048'];
    }
}
