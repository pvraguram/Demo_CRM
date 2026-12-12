<?php

namespace Webkul\Business\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Webkul\Business\Repositories\BusinessRepository;
use Webkul\Business\Services\CompanySetup;

class CompanyController
{
    public function edit(CompanySetup $company, BusinessRepository $businesses): View
    {
        abort_unless(auth()->guard('user')->user()->role->permission_type === 'all', 403);

        return view('business::company', [
            'profile' => $company->profile(),
            'needsBusiness' => ! $businesses->count(),
        ]);
    }

    public function update(Request $request, CompanySetup $company, BusinessRepository $businesses): RedirectResponse
    {
        abort_unless(auth()->guard('user')->user()->role->permission_type === 'all', 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'timezone' => ['required', 'timezone', 'max:64'],
            'first_business' => [$businesses->count() ? 'nullable' : 'required', 'string', 'max:120'],
        ]);

        $company->save($data['name'], $data['timezone'], $data['first_business'] ?? null);

        return redirect()->route('admin.business_workspace.index')->with('success', trans('business::app.company.saved'));
    }
}
