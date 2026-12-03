<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Admin\AdminController;
use App\Services\Catalog\ProductCsv;
use App\Services\Catalog\ProductCsvExporter;
use App\Services\Catalog\ProductCsvImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Products to and from a spreadsheet (CSV). */
class ProductTransferController extends AdminController
{
    /** Session key: the import files this admin uploaded and may import. */
    private const TOKENS = 'admin.product_import_tokens';

    private const DISK = 'local';

    public function export(ProductCsvExporter $exporter): StreamedResponse
    {
        return $exporter->download();
    }

    /** An empty file with the right columns and one example row. */
    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ProductCsv::headers());
            $example = array_fill_keys(ProductCsv::headers(), '');
            $example = array_merge($example, [
                'handle' => 'example-cushion', 'name_en' => 'Example cushion', 'name_ar' => 'وسادة مثال', 'status' => 'draft',
                'categories' => 'cushions', 'option1_name_en' => 'Colour', 'option1_name_ar' => 'اللون', 'option1_value_en' => 'Red',
                'option1_value_ar' => 'أحمر', 'sku' => 'EX-RED', 'price' => '150.00', 'stock' => '10',
            ]);
            fputcsv($out, array_values($example));
            fclose($out);
        }, 'products-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(): View
    {
        return view('admin.catalog.products.import', ['report' => null, 'token' => null]);
    }

    /** Step 1: upload and check. Nothing is saved yet. */
    public function preview(Request $request, ProductCsvImporter $importer): View|RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']], [], ['file' => __('admin.import.file')]);

        $token = \App\Support\Tokens::import();
        $request->file('file')->storeAs('imports', $token.'.csv', self::DISK);
        // The token is remembered in this admin's session: only the admin who uploaded and
        // checked the file can import it (step 2 refuses any other token).
        $request->session()->push(self::TOKENS, $token);

        try {
            $report = $importer->preview($this->path($token), $request->user('admin'));
        } catch (ValidationException $e) {
            Storage::disk(self::DISK)->delete('imports/'.$token.'.csv');

            return back()->withErrors($e->errors());
        } catch (RuntimeException) {
            return back()->withErrors(['file' => __('admin.import.unreadable')]);
        }

        return view('admin.catalog.products.import', ['report' => $report, 'token' => $report['errors'] ? null : $token]);
    }

    /** Step 2: import the checked file. */
    public function store(Request $request, ProductCsvImporter $importer): RedirectResponse
    {
        $token = (string) $request->input('token');
        abort_unless(Str::isUuid($token) && Storage::disk(self::DISK)->exists('imports/'.$token.'.csv'), 404);
        abort_unless(in_array($token, (array) $request->session()->get(self::TOKENS, []), true), 403);
        $request->session()->put(self::TOKENS, array_values(array_diff((array) $request->session()->get(self::TOKENS, []), [$token])));

        try {
            $result = $importer->import($this->path($token), $request->user('admin'));
        } catch (ValidationException $e) {
            return redirect()->route('admin.products.import')->withErrors($e->errors());
        } finally {
            // Only this admin's own file (the token was checked against their session above).
            Storage::disk(self::DISK)->delete('imports/'.$token.'.csv');
        }

        return redirect()->route('admin.products.index')->with('success', __('admin.import.done', $result));
    }

    private function path(string $token): string
    {
        return Storage::disk(self::DISK)->path('imports/'.$token.'.csv');
    }
}
