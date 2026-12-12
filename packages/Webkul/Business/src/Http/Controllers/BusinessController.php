<?php

namespace Webkul\Business\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Webkul\Business\Repositories\BusinessRepository;
use Webkul\User\Repositories\UserRepository;

class BusinessController
{
    public function __construct(protected BusinessRepository $businesses) {}

    public function index(): View
    {
        return view('business::index', [
            'businesses' => $this->businesses->withCount('users')
                ->orderBy('name')->orderBy('id')->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $business = $this->businesses->create($data);

        return redirect()->route('admin.settings.businesses.edit', $business->id)
            ->with('success', trans('business::app.created'));
    }

    public function edit(int $id, UserRepository $users): View
    {
        $business = $this->businesses->findOrFail($id);

        return view('business::edit', [
            'business' => $business,
            'members' => $business->users()->pluck('users.id')->all(),
            'users' => $users->orderBy('name')->orderBy('id')->all(['id', 'name', 'email']),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'membership_form' => ['accepted'],
            'user_ids' => ['sometimes', 'array', 'list'],
            'user_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
        ]);

        $this->businesses->updateWithMembers($id, $data['name'], $data['user_ids'] ?? []);

        return redirect()->route('admin.settings.businesses.index')
            ->with('success', trans('business::app.updated'));
    }

    public function archive(int $id): RedirectResponse
    {
        $this->businesses->findOrFail($id)->newQuery()->whereKey($id)->whereNull('archived_at')
            ->update(['archived_at' => now()]);

        return redirect()->route('admin.settings.businesses.index')->with('success', trans('business::app.archived-success'));
    }

    public function restore(int $id): RedirectResponse
    {
        $this->businesses->update(['archived_at' => null], $id);

        return redirect()->route('admin.settings.businesses.index')->with('success', trans('business::app.restored'));
    }
}
