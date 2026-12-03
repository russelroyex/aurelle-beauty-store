<?php

namespace App\Http\Controllers\Storefront\Account;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('storefront.account.addresses.index', ['addresses' => $request->user('web')->addresses()->get()]);
    }

    public function create(): View
    {
        return view('storefront.account.addresses.form', ['address' => new CustomerAddress]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user('web');

        if ($user->addresses()->count() >= CustomerAddress::MAX_PER_CUSTOMER) {
            throw ValidationException::withMessages(['address_line' => __('store.addresses.limit', ['max' => CustomerAddress::MAX_PER_CUSTOMER])]);
        }

        $address = $user->addresses()->create($this->validated($request) + ['is_default' => false]);

        if ($request->boolean('is_default') || $user->addresses()->count() === 1) {
            $address->makeDefault();
        }

        return redirect(store_route('account.addresses'))->with('status', __('store.addresses.saved'));
    }

    public function edit(Request $request, int $address): View
    {
        return view('storefront.account.addresses.form', ['address' => $this->find($request, $address)]);
    }

    public function update(Request $request, int $address): RedirectResponse
    {
        $model = $this->find($request, $address);
        $model->update($this->validated($request));

        if ($request->boolean('is_default')) {
            $model->makeDefault();
        }

        return redirect(store_route('account.addresses'))->with('status', __('store.addresses.saved'));
    }

    public function destroy(Request $request, int $address): RedirectResponse
    {
        $model = $this->find($request, $address);
        $wasDefault = $model->is_default;
        $model->delete();

        // Another address takes over as default.
        if ($wasDefault && ($next = $request->user('web')->addresses()->first())) {
            $next->makeDefault();
        }

        return redirect(store_route('account.addresses'))->with('status', __('store.addresses.deleted'));
    }

    public function makeDefault(Request $request, int $address): RedirectResponse
    {
        $this->find($request, $address)->makeDefault();

        return redirect(store_route('account.addresses'))->with('status', __('store.addresses.default_set'));
    }

    /** Customers can only ever reach their own addresses. */
    private function find(Request $request, int $id): CustomerAddress
    {
        // Scoped to the signed-in customer, so another customer's id simply does not exist
        // here — changing the number in the URL gives a 404, not someone else's address.
        $address = $request->user('web')->addresses()->findOrFail($id);

        abort_if($address->user_id !== $request->user('web')->id, 403);

        return $address;
    }

    private function validated(Request $request): array
    {
        $request->merge(['phone' => preg_replace('/[^\d+]/', '', (string) $request->input('phone'))]);
        \App\Support\AddressFields::prepare($request);

        return $request->validate([
            'label' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^\+?\d{7,15}$/'],
            ...\App\Support\AddressFields::rules($request),
            'city' => ['required', 'string', 'max:100'],
            'address_line' => ['required', 'string', 'max:200'],
            'building' => ['nullable', 'string', 'max:100'],
        ], ['phone.regex' => __('store.checkout.phone_invalid')], [
            'name' => __('store.checkout.full_name'),
            'phone' => __('store.auth.phone'),
            ...\App\Support\AddressFields::attributes(),
            'city' => __('store.checkout.city'),
            'address_line' => __('store.checkout.address_line'),
        ]);
    }
}
