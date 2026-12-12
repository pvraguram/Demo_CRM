<?php

namespace Webkul\Business\Services;

use Illuminate\Support\Facades\DB;
use Webkul\Business\Repositories\BusinessRepository;

class CompanySetup
{
    public function __construct(protected BusinessRepository $businesses) {}

    public function profile(): object
    {
        return DB::table('company_profiles')->find(1);
    }

    public function save(string $name, string $timezone, ?string $firstBusiness): void
    {
        DB::transaction(function () use ($name, $timezone, $firstBusiness) {
            DB::table('company_profiles')->where('id', 1)->update([
                'name' => $name,
                'timezone' => $timezone,
            ]);

            if ($firstBusiness && ! $this->businesses->count()) {
                $this->businesses->create(['name' => $firstBusiness]);
            }
        }, 3);
    }
}
