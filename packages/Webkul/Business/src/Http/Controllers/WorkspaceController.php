<?php

namespace Webkul\Business\Http\Controllers;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Webkul\Business\Models\Business;
use Webkul\Business\Models\BusinessLead;
use Webkul\Business\Repositories\BusinessLeadRepository;
use Webkul\Business\Repositories\BusinessRepository;
use Webkul\Business\Services\CompanySetup;

class WorkspaceController
{
    public function __construct(
        protected BusinessRepository $businesses,
        protected BusinessLeadRepository $leads,
    ) {}

    public function index(CompanySetup $company): View
    {
        return view('business::workspace.index', [
            'businesses' => $this->businessOptions(),
            'profile' => $company->profile(),
            'isCompanyAdmin' => $this->isCompanyAdmin(),
        ]);
    }

    public function board(Request $request, int $business): View
    {
        $business = $this->findBusiness($business);
        $data = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $search = $data['q'] ?? '';

        $leads = $this->leads->forBusiness($business, $this->ownerIds())
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhere('contact_name', 'like', '%'.$search.'%');
            }))
            ->latest('updated_at')->orderByDesc('id')->paginate(30)->appends(['q' => $search]);

        return view('business::workspace.board', [
            'business' => $business,
            'businesses' => $this->businessOptions(),
            'leads' => $leads,
            'stages' => BusinessLead::STAGES,
            'search' => $search,
        ]);
    }

    public function create(int $business): View
    {
        return $this->leadForm($this->findBusiness($business));
    }

    public function store(Request $request, int $business): RedirectResponse
    {
        $lead = DB::transaction(function () use ($request, $business) {
            $business = $this->findBusiness($business, lock: true);

            return $this->leads->create($this->validatedLead($request) + [
                'business_id' => $business->id,
                'user_id' => auth()->guard('user')->id(),
            ]);
        }, 3);

        return redirect()->route('admin.business_workspace.leads.show', [$business, $lead->id])
            ->with('success', trans('business::app.workspace.saved'));
    }

    public function show(int $business, int $lead): View
    {
        $business = $this->findBusiness($business);

        return $this->leadForm($business, $this->leads->forBusiness($business, $this->ownerIds())->findOrFail($lead));
    }

    public function update(Request $request, int $business, int $lead): RedirectResponse
    {
        DB::transaction(function () use ($request, $business, $lead) {
            $business = $this->findBusiness($business, lock: true);

            $this->leads->forBusiness($business, $this->ownerIds())->findOrFail($lead)
                ->update($this->validatedLead($request));
        }, 3);

        return redirect()->route('admin.business_workspace.leads.show', [$business, $lead])
            ->with('success', trans('business::app.workspace.saved'));
    }

    private function leadForm(Business $business, ?BusinessLead $lead = null): View
    {
        return view('business::workspace.lead', [
            'business' => $business,
            'businesses' => $this->businessOptions(),
            'lead' => $lead,
            'stages' => BusinessLead::STAGES,
        ]);
    }

    private function findBusiness(int $id, bool $lock = false): Business
    {
        return $this->businesses->activeFor(auth()->guard('user')->user())
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail($id);
    }

    private function businessOptions(): Collection
    {
        return $this->businesses->activeFor(auth()->guard('user')->user())->orderBy('name')->orderBy('id')->get();
    }

    private function isCompanyAdmin(): bool
    {
        return auth()->guard('user')->user()->role->permission_type === 'all';
    }

    private function ownerIds(): ?array
    {
        return $this->isCompanyAdmin() ? null : bouncer()->getAuthorizedUserIds();
    }

    private function validatedLead(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'stage' => ['required', Rule::in(BusinessLead::STAGES)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
