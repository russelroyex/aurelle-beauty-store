<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Admin\AdminController;
use App\Models\Product;
use App\Services\Demo\DemoDataRemoval;
use App\Services\Demo\DemoDataRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/**
 * Settings → Demo data: remove the demo shop, or import it again. Owner only (admin.settings.*),
 * and not on a public demo (DEMO_MODE), whose data resets by itself.
 *
 * Starting only records what to do; the page then calls step() until the run is finished, so no
 * single request runs long and no queue worker is needed.
 */
class DemoDataController extends AdminController
{
    public function __construct(private DemoDataRun $run) {}

    public function edit(DemoDataRemoval $removal): View
    {
        $this->notOnPublicDemo();
        $source = DemoDataRun::source();

        return view('admin.settings.demo-data', [
            'counts' => $removal->counts(),
            'status' => $this->run->status(),
            'canImport' => $source !== null,
            'importItems' => $source?->items() ?? [],
            'hasProducts' => Product::withTrashed()->exists(),
        ]);
    }

    public function remove(Request $request): JsonResponse|RedirectResponse
    {
        $this->notOnPublicDemo();
        $data = $request->validate([
            'groups' => ['required', 'array', 'min:1'],
            'groups.*' => ['string', Rule::in(DemoDataRemoval::available())],
            'confirm' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail) {
                if (strtoupper(trim((string) $value)) !== 'REMOVE') {
                    $fail(__('admin_demo.confirm_wrong'));
                }
            }],
        ]);

        return $this->start(fn () => $this->run->startRemoval($data['groups'], auth('admin')->user()), $request);
    }

    public function import(Request $request): JsonResponse|RedirectResponse
    {
        $this->notOnPublicDemo();
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['string', Rule::in(DemoDataRun::source()?->items() ?? [])],
        ]);

        return $this->start(fn () => $this->run->startImport($data['items'], auth('admin')->user()), $request);
    }

    /** One step of the run in progress; the page calls this until "finished". */
    public function step(): JsonResponse
    {
        $this->notOnPublicDemo();
        @set_time_limit(300);
        ignore_user_abort(true);

        // Always JSON, never a redirect: the page follows redirects with GET, and this route is POST only.
        return response()->json($this->run->step());
    }

    /** A public demo (DEMO_MODE) resets itself; nobody visiting it may wipe or refill it. */
    private function notOnPublicDemo(): void
    {
        abort_if((bool) config('store.demo'), 404);
    }

    private function start(callable $begin, Request $request): JsonResponse|RedirectResponse
    {
        try {
            $status = $begin();
        } catch (RuntimeException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->with('error', $e->getMessage());
        }

        return $request->expectsJson() ? response()->json($status) : back();
    }
}
