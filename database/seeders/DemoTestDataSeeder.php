<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Attendance\Models\Attendance;
use Webkul\Attendance\Models\AttendanceSetting;
use Webkul\Attendance\Models\CompanyHoliday;
use Webkul\Contact\Contracts\Organization;
use Webkul\Contact\Contracts\Person;
use Webkul\Contact\Repositories\OrganizationRepository;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Installer\Helpers\DatabaseManager;
use Webkul\Lead\Contracts\Lead;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Product\Contracts\Product;
use Webkul\Product\Models\ProductInventory;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Quote\Repositories\QuoteRepository;
use Webkul\Tag\Models\Tag;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;
use Webkul\Warehouse\Contracts\Warehouse;
use Webkul\Warehouse\Models\Location;
use Webkul\Warehouse\Repositories\WarehouseRepository;

class DemoTestDataSeeder extends Seeder
{
    /**
     * Seed realistic demo and test data into the isolated demo database.
     */
    public function run(): void
    {
        if (User::count() === 0) {
            $this->call(DatabaseSeeder::class);
        }

        app(DatabaseManager::class)->markInstallationCompleted();

        if (User::where('email', 'anita.sharma@demo.local')->exists()) {
            $this->command?->warn('Demo test data already exists; skipping duplicate seed.');

            return;
        }

        Model::reguard();

        try {
            DB::transaction(function () {
                $admin = User::findOrFail(1);
                $salesUsers = $this->seedUsers();
                $allUsers = array_merge([$admin], $salesUsers);

                $organizations = $this->seedOrganizations($salesUsers);
                $persons = $this->seedPersons($organizations, $salesUsers);
                $warehouses = $this->seedWarehouses();
                $products = $this->seedProducts($warehouses);
                $tags = $this->seedTags($admin);
                $leads = $this->seedLeads($persons, $products, $salesUsers, $tags);

                $this->seedQuotes($leads, $persons, $products, $salesUsers);
                $this->seedActivities($leads, $persons, $allUsers);
                $this->seedAttendance($allUsers, $admin);
            });
        } finally {
            Model::unguard();
        }
    }

    /**
     * Create a Sales Executive role and sample employee/sales rep accounts.
     *
     * @return array<int, User>
     */
    protected function seedUsers(): array
    {
        $role = Role::firstOrCreate(
            ['name' => 'Sales Executive'],
            [
                'description' => 'Standard CRM user for demo sales and attendance workflows.',
                'permission_type' => 'all',
            ]
        );

        $definitions = [
            ['name' => 'Anita Sharma', 'email' => 'anita.sharma@demo.local', 'view_permission' => 'global'],
            ['name' => 'Rahul Verma', 'email' => 'rahul.verma@demo.local', 'view_permission' => 'individual'],
            ['name' => 'Priya Nair', 'email' => 'priya.nair@demo.local', 'view_permission' => 'group'],
        ];

        $users = [];

        foreach ($definitions as $item) {
            $users[] = User::create([
                'name' => $item['name'],
                'email' => $item['email'],
                'password' => bcrypt('demo1234'),
                'status' => 1,
                'role_id' => $role->id,
                'view_permission' => $item['view_permission'],
            ]);
        }

        return $users;
    }

    /**
     * Create sample B2B organizations.
     *
     * @param  array<int, User>  $users
     * @return array<int, Organization>
     */
    protected function seedOrganizations(array $users): array
    {
        $repository = app(OrganizationRepository::class);

        $definitions = [
            [
                'name' => 'Apex Cloud Systems Pvt Ltd',
                'address' => ['address' => '42 Residency Road', 'country' => 'IN', 'state' => 'KA', 'city' => 'Bengaluru', 'postcode' => '560025'],
                'user_id' => $users[0]->id,
            ],
            [
                'name' => 'Northstar Logistics India',
                'address' => ['address' => '18 Bandra Kurla Complex', 'country' => 'IN', 'state' => 'MH', 'city' => 'Mumbai', 'postcode' => '400051'],
                'user_id' => $users[1]->id,
            ],
            [
                'name' => 'BrightLeaf Retail Group',
                'address' => ['address' => '95 Anna Salai', 'country' => 'IN', 'state' => 'TN', 'city' => 'Chennai', 'postcode' => '600002'],
                'user_id' => $users[2]->id,
            ],
            [
                'name' => 'Vertex Manufacturing Co',
                'address' => ['address' => '104 Cyber Hub, DLF Phase 2', 'country' => 'IN', 'state' => 'HR', 'city' => 'Gurugram', 'postcode' => '122002'],
                'user_id' => $users[0]->id,
            ],
        ];

        return array_map(
            fn (array $item) => $repository->create(array_merge($item, ['entity_type' => 'organizations'])),
            $definitions
        );
    }

    /**
     * Create sample contact persons linked to organizations.
     *
     * @param  array<int, Organization>  $organizations
     * @param  array<int, User>  $users
     * @return array<int, Person>
     */
    protected function seedPersons(array $organizations, array $users): array
    {
        $repository = app(PersonRepository::class);

        $definitions = [
            ['name' => 'Vikram Mehta', 'email' => 'vikram.mehta@apexcloud.test', 'phone' => '9810010001', 'job_title' => 'VP Engineering', 'org' => 0, 'user' => 0],
            ['name' => 'Sneha Kulkarni', 'email' => 'sneha.kulkarni@apexcloud.test', 'phone' => '9810010002', 'job_title' => 'Procurement Lead', 'org' => 0, 'user' => 0],
            ['name' => 'Arjun Kapoor', 'email' => 'arjun.kapoor@northstar.test', 'phone' => '9810010003', 'job_title' => 'Operations Director', 'org' => 1, 'user' => 1],
            ['name' => 'Meera Iyer', 'email' => 'meera.iyer@northstar.test', 'phone' => '9810010004', 'job_title' => 'IT Manager', 'org' => 1, 'user' => 1],
            ['name' => 'Karthik Subramanian', 'email' => 'karthik@brightleaf.test', 'phone' => '9810010005', 'job_title' => 'Head of Retail Tech', 'org' => 2, 'user' => 2],
            ['name' => 'Divya Menon', 'email' => 'divya.menon@brightleaf.test', 'phone' => '9810010006', 'job_title' => 'Finance Controller', 'org' => 2, 'user' => 2],
            ['name' => 'Rohan Malhotra', 'email' => 'rohan.malhotra@vertexmfg.test', 'phone' => '9810010007', 'job_title' => 'Plant Head', 'org' => 3, 'user' => 0],
            ['name' => 'Neha Bansal', 'email' => 'neha.bansal@vertexmfg.test', 'phone' => '9810010008', 'job_title' => 'Supply Chain Lead', 'org' => 3, 'user' => 1],
        ];

        return array_map(
            fn (array $item) => $repository->create([
                'entity_type' => 'persons',
                'name' => $item['name'],
                'emails' => [['value' => $item['email'], 'label' => 'work']],
                'contact_numbers' => [['value' => $item['phone'], 'label' => 'work']],
                'job_title' => $item['job_title'],
                'organization_id' => $organizations[$item['org']]->id,
                'user_id' => $users[$item['user']]->id,
            ]),
            $definitions
        );
    }

    /**
     * Create sample warehouses and storage locations.
     *
     * @return array<int, array{warehouse: Warehouse, locations: array<int, Location>}>
     */
    protected function seedWarehouses(): array
    {
        $repository = app(WarehouseRepository::class);

        $definitions = [
            [
                'name' => 'Bengaluru Central Hub',
                'description' => 'Primary southern region fulfillment and hardware depot.',
                'contact_name' => 'Suresh Babu',
                'contact_emails' => [['value' => 'blr-hub@demo.local', 'label' => 'work']],
                'contact_numbers' => [['value' => '9845011122', 'label' => 'work']],
                'contact_address' => ['address' => 'Plot 12 Peenya Industrial Area', 'country' => 'IN', 'state' => 'KA', 'city' => 'Bengaluru', 'postcode' => '560058'],
                'locations' => ['Rack A-01', 'Rack A-02'],
            ],
            [
                'name' => 'Mumbai West Depot',
                'description' => 'Western region logistics and spare parts facility.',
                'contact_name' => 'Farhan Shaikh',
                'contact_emails' => [['value' => 'bom-depot@demo.local', 'label' => 'work']],
                'contact_numbers' => [['value' => '9820033344', 'label' => 'work']],
                'contact_address' => ['address' => 'Unit 7 Bhiwandi Logistics Park', 'country' => 'IN', 'state' => 'MH', 'city' => 'Mumbai', 'postcode' => '421302'],
                'locations' => ['Bay B-01', 'Bay B-02'],
            ],
        ];

        $result = [];

        foreach ($definitions as $item) {
            $locationNames = $item['locations'];
            unset($item['locations']);

            $warehouse = $repository->create(array_merge($item, ['entity_type' => 'warehouses']));

            $locations = [];
            foreach ($locationNames as $locationName) {
                $locations[] = Location::create([
                    'name' => $locationName,
                    'warehouse_id' => $warehouse->id,
                ]);
            }

            $result[] = [
                'warehouse' => $warehouse,
                'locations' => $locations,
            ];
        }

        return $result;
    }

    /**
     * Create sample products with warehouse inventory records.
     *
     * @param  array<int, array{warehouse: Warehouse, locations: array<int, Location>}>  $warehouses
     * @return array<int, Product>
     */
    protected function seedProducts(array $warehouses): array
    {
        $repository = app(ProductRepository::class);

        $definitions = [
            ['sku' => 'CRM-ENT-01', 'name' => 'Enterprise CRM Annual License', 'description' => 'Full-featured CRM seat license billed annually.', 'quantity' => 500, 'price' => 45000.00],
            ['sku' => 'CRM-ONB-02', 'name' => 'Implementation & Onboarding Pack', 'description' => 'Data migration, pipeline setup, and team training.', 'quantity' => 50, 'price' => 25000.00],
            ['sku' => 'CRM-API-03', 'name' => 'ERP & Webhook Integration Add-on', 'description' => 'Custom REST connector and sync support.', 'quantity' => 100, 'price' => 18000.00],
            ['sku' => 'CRM-SUP-04', 'name' => 'Dedicated SLA Support Plan', 'description' => '24x7 priority engineering support contract.', 'quantity' => 80, 'price' => 30000.00],
            ['sku' => 'HW-POS-05', 'name' => 'Smart Retail Terminal X2', 'description' => 'Touchscreen countertop hardware unit.', 'quantity' => 120, 'price' => 22500.00],
            ['sku' => 'HW-SCN-06', 'name' => 'Industrial Barcode Scanner Pro', 'description' => 'Wireless 2D scanner for warehouse operations.', 'quantity' => 200, 'price' => 8500.00],
        ];

        $products = [];

        foreach ($definitions as $index => $item) {
            $product = $repository->create(array_merge($item, ['entity_type' => 'products']));
            $targetWarehouse = $warehouses[$index % count($warehouses)];

            ProductInventory::create([
                'product_id' => $product->id,
                'warehouse_id' => $targetWarehouse['warehouse']->id,
                'warehouse_location_id' => $targetWarehouse['locations'][0]->id,
                'in_stock' => $item['quantity'],
                'allocated' => (int) round($item['quantity'] * 0.1),
            ]);

            $products[] = $product;
        }

        return $products;
    }

    /**
     * Create reusable tags for leads and contacts.
     *
     * @return array<int, Tag>
     */
    protected function seedTags(User $admin): array
    {
        $definitions = [
            ['name' => 'Enterprise', 'color' => '#2563EB'],
            ['name' => 'Hot Lead', 'color' => '#DC2626'],
            ['name' => 'Q4 Pipeline', 'color' => '#D97706'],
            ['name' => 'Hardware', 'color' => '#059669'],
        ];

        return array_map(
            fn (array $item) => Tag::create([
                'name' => $item['name'],
                'color' => $item['color'],
                'user_id' => $admin->id,
            ]),
            $definitions
        );
    }

    /**
     * Create leads distributed across pipeline stages (New through Won/Lost).
     *
     * @param  array<int, Person>  $persons
     * @param  array<int, Product>  $products
     * @param  array<int, User>  $users
     * @param  array<int, Tag>  $tags
     * @return array<int, Lead>
     */
    protected function seedLeads(array $persons, array $products, array $users, array $tags): array
    {
        $repository = app(LeadRepository::class);
        $now = Carbon::now();

        $definitions = [
            ['title' => 'Apex Cloud 50-Seat CRM Rollout', 'person' => 0, 'user' => 0, 'stage' => 4, 'source' => 2, 'type' => 1, 'value' => 270000, 'days_offset' => 14, 'closed' => null, 'status' => 1, 'product_idx' => [0, 1]],
            ['title' => 'Apex Procurement Workflow Automation', 'person' => 1, 'user' => 0, 'stage' => 2, 'source' => 1, 'type' => 2, 'value' => 95000, 'days_offset' => 21, 'closed' => null, 'status' => 1, 'product_idx' => [2]],
            ['title' => 'Northstar Fleet & CRM Sync', 'person' => 2, 'user' => 1, 'stage' => 3, 'source' => 4, 'type' => 1, 'value' => 180000, 'days_offset' => 18, 'closed' => null, 'status' => 1, 'product_idx' => [0, 2, 3]],
            ['title' => 'Northstar Warehouse Scanner Upgrade', 'person' => 3, 'user' => 1, 'stage' => 5, 'source' => 5, 'type' => 2, 'value' => 170000, 'days_offset' => -5, 'closed' => $now->copy()->subDays(3), 'status' => 1, 'product_idx' => [5]],
            ['title' => 'BrightLeaf 25-Store POS Deployment', 'person' => 4, 'user' => 2, 'stage' => 4, 'source' => 3, 'type' => 1, 'value' => 562500, 'days_offset' => 10, 'closed' => null, 'status' => 1, 'product_idx' => [4, 1]],
            ['title' => 'BrightLeaf Finance Reporting Module', 'person' => 5, 'user' => 2, 'stage' => 1, 'source' => 2, 'type' => 1, 'value' => 70000, 'days_offset' => 30, 'closed' => null, 'status' => 1, 'product_idx' => [0]],
            ['title' => 'Vertex Multi-Plant CRM License', 'person' => 6, 'user' => 0, 'stage' => 5, 'source' => 1, 'type' => 1, 'value' => 320000, 'days_offset' => -10, 'closed' => $now->copy()->subDays(7), 'status' => 1, 'product_idx' => [0, 3]],
            ['title' => 'Vertex Supply Chain ERP Bridge', 'person' => 7, 'user' => 1, 'stage' => 6, 'source' => 4, 'type' => 1, 'value' => 110000, 'days_offset' => -4, 'closed' => $now->copy()->subDays(2), 'status' => 0, 'lost_reason' => 'Budget deferred to next fiscal quarter', 'product_idx' => [2]],
            ['title' => 'Northstar Regional Support Renewal', 'person' => 2, 'user' => 2, 'stage' => 1, 'source' => 1, 'type' => 2, 'value' => 60000, 'days_offset' => 25, 'closed' => null, 'status' => 1, 'product_idx' => [3]],
            ['title' => 'Vertex Barcoding Pilot Phase 2', 'person' => 6, 'user' => 0, 'stage' => 3, 'source' => 5, 'type' => 2, 'value' => 127500, 'days_offset' => 12, 'closed' => null, 'status' => 1, 'product_idx' => [5]],
        ];

        $leads = [];

        foreach ($definitions as $index => $item) {
            $leadProducts = [];
            foreach ($item['product_idx'] as $pIdx) {
                $product = $products[$pIdx];
                $leadProducts[] = [
                    'product_id' => $product->id,
                    'price' => (float) $product->price,
                    'quantity' => 2,
                ];
            }

            $lead = $repository->create([
                'entity_type' => 'leads',
                'title' => $item['title'],
                'description' => 'Demo opportunity seeded for CRM pipeline and reporting analysis.',
                'lead_value' => $item['value'],
                'status' => $item['status'],
                'lost_reason' => $item['lost_reason'] ?? null,
                'closed_at' => $item['closed'],
                'expected_close_date' => $now->copy()->addDays($item['days_offset'])->format('Y-m-d'),
                'user_id' => $users[$item['user']]->id,
                'person_id' => $persons[$item['person']]->id,
                'lead_source_id' => $item['source'],
                'lead_type_id' => $item['type'],
                'lead_pipeline_id' => 1,
                'lead_pipeline_stage_id' => $item['stage'],
                'products' => $leadProducts,
            ]);

            $lead->tags()->attach($tags[$index % count($tags)]->id);
            $leads[] = $lead;
        }

        return $leads;
    }

    /**
     * Create sample quotes linked to leads and persons.
     *
     * @param  array<int, Lead>  $leads
     * @param  array<int, Person>  $persons
     * @param  array<int, Product>  $products
     * @param  array<int, User>  $users
     */
    protected function seedQuotes(array $leads, array $persons, array $products, array $users): void
    {
        $repository = app(QuoteRepository::class);

        $definitions = [
            ['subject' => 'Quote: Apex Cloud 50-Seat Rollout', 'lead' => 0, 'person' => 0, 'user' => 0, 'items' => [[0, 3], [1, 1]]],
            ['subject' => 'Quote: BrightLeaf 25-Store POS Hardware', 'lead' => 4, 'person' => 4, 'user' => 2, 'items' => [[4, 10], [1, 1]]],
            ['subject' => 'Quote: Northstar Warehouse Scanners', 'lead' => 3, 'person' => 3, 'user' => 1, 'items' => [[5, 15], [3, 1]]],
        ];

        foreach ($definitions as $item) {
            $quoteItems = [];
            $subTotal = 0.0;

            foreach ($item['items'] as [$productIdx, $qty]) {
                $product = $products[$productIdx];
                $total = (float) $product->price * $qty;
                $subTotal += $total;

                $quoteItems[] = [
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'price' => (float) $product->price,
                    'discount_percent' => 0,
                    'discount_amount' => 0,
                    'tax_percent' => 18,
                    'tax_amount' => round($total * 0.18, 2),
                    'total' => round($total * 1.18, 2),
                ];
            }

            $taxAmount = round($subTotal * 0.18, 2);
            $grandTotal = round($subTotal + $taxAmount, 2);

            $quote = $repository->create([
                'entity_type' => 'quotes',
                'subject' => $item['subject'],
                'description' => 'Standard commercial proposal generated for demo analysis.',
                'user_id' => $users[$item['user']]->id,
                'person_id' => $persons[$item['person']]->id,
                'lead_id' => $leads[$item['lead']]->id,
                'sub_total' => $subTotal,
                'discount_percent' => 0,
                'discount_amount' => 0,
                'tax_amount' => $taxAmount,
                'adjustment_amount' => 0,
                'grand_total' => $grandTotal,
                'expired_at' => Carbon::now()->addDays(30)->format('Y-m-d'),
                'billing_address' => ['address' => '42 Residency Road', 'country' => 'IN', 'state' => 'KA', 'city' => 'Bengaluru', 'postcode' => '560025'],
                'shipping_address' => ['address' => '42 Residency Road', 'country' => 'IN', 'state' => 'KA', 'city' => 'Bengaluru', 'postcode' => '560025'],
                'items' => $quoteItems,
            ]);

            $leads[$item['lead']]->quotes()->attach($quote->id);
        }
    }

    /**
     * Create calls, meetings, and notes linked to leads and persons.
     *
     * @param  array<int, Lead>  $leads
     * @param  array<int, Person>  $persons
     * @param  array<int, User>  $users
     */
    protected function seedActivities(array $leads, array $persons, array $users): void
    {
        $repository = app(ActivityRepository::class);
        $now = Carbon::now();

        $definitions = [
            ['title' => 'Discovery Call with Apex Engineering', 'type' => 'call', 'comment' => 'Reviewed SSO and seat count requirements.', 'is_done' => 1, 'offset_hours' => -48, 'user' => 1, 'lead' => 0, 'person' => 0],
            ['title' => 'Commercial Proposal Walkthrough', 'type' => 'meeting', 'comment' => 'Walk through quote pricing and SLA terms.', 'is_done' => 0, 'offset_hours' => 24, 'user' => 1, 'lead' => 0, 'person' => 0],
            ['title' => 'Hardware Demo at BrightLeaf HQ', 'type' => 'meeting', 'comment' => 'Live POS terminal demo scheduled with store ops.', 'is_done' => 0, 'offset_hours' => 48, 'user' => 3, 'lead' => 4, 'person' => 4],
            ['title' => 'Follow-up Note: Northstar IT Integration', 'type' => 'note', 'comment' => 'Customer requested webhook payload documentation.', 'is_done' => 1, 'offset_hours' => -12, 'user' => 2, 'lead' => 2, 'person' => 3],
            ['title' => 'Executive Lunch with Vertex Plant Head', 'type' => 'lunch', 'comment' => 'Discuss phase 2 barcode scanner rollout.', 'is_done' => 0, 'offset_hours' => 72, 'user' => 0, 'lead' => 9, 'person' => 6],
        ];

        foreach ($definitions as $item) {
            $start = $now->copy()->addHours($item['offset_hours']);

            $activity = $repository->create([
                'title' => $item['title'],
                'type' => $item['type'],
                'location' => $item['type'] === 'meeting' ? 'Google Meet' : null,
                'comment' => $item['comment'],
                'schedule_from' => $start,
                'schedule_to' => $start->copy()->addHour(),
                'is_done' => $item['is_done'],
                'user_id' => $users[$item['user']]->id,
                'participants' => [
                    'users' => [$users[$item['user']]->id],
                    'persons' => [$persons[$item['person']]->id],
                ],
            ]);

            $activity->leads()->attach($leads[$item['lead']]->id);
            $activity->persons()->attach($persons[$item['person']]->id);
        }
    }

    /**
     * Seed Attendance settings, company holidays, and multi-day attendance logs.
     *
     * @param  array<int, User>  $users
     */
    protected function seedAttendance(array $users, User $admin): void
    {
        AttendanceSetting::set('late_cutoff_time', '09:30:00');
        AttendanceSetting::set('reminder_notification_time', '11:00:00');

        $holidays = [
            ['date' => '2026-01-26', 'title' => 'Republic Day', 'is_recurring_yearly' => true],
            ['date' => '2026-08-15', 'title' => 'Independence Day', 'is_recurring_yearly' => true],
            ['date' => '2026-10-02', 'title' => 'Gandhi Jayanti', 'is_recurring_yearly' => true],
            ['date' => '2026-12-25', 'title' => 'Christmas Day', 'is_recurring_yearly' => true],
        ];

        foreach ($holidays as $holiday) {
            CompanyHoliday::updateOrCreate(['date' => $holiday['date']], $holiday);
        }

        $today = Carbon::today();
        $scenarios = [
            ['day_offset' => 4, 'in' => '09:10:00', 'out' => '18:05:00', 'status' => 'present', 'late' => false, 'approval' => 'approved', 'reason' => 'Regular shift completed'],
            ['day_offset' => 3, 'in' => '09:52:00', 'out' => '18:20:00', 'status' => 'late', 'late' => true, 'approval' => 'approved', 'reason' => 'Traffic delay approved by manager'],
            ['day_offset' => 2, 'in' => '09:15:00', 'out' => '13:45:00', 'status' => 'half_day', 'late' => false, 'approval' => 'pending', 'reason' => null],
            ['day_offset' => 1, 'in' => '10:15:00', 'out' => '18:30:00', 'status' => 'late', 'late' => true, 'approval' => 'rejected', 'reason' => 'Unscheduled late arrival without notice'],
            ['day_offset' => 0, 'in' => '09:20:00', 'out' => null, 'status' => 'present', 'late' => false, 'approval' => 'pending', 'reason' => null],
        ];

        foreach ($users as $userIndex => $user) {
            foreach ($scenarios as $scenarioIndex => $scenario) {
                $date = $today->copy()->subDays($scenario['day_offset']);
                if (CompanyHoliday::isHoliday($date)) {
                    continue;
                }

                // Vary today's check-in slightly across users (e.g. one absent / not yet checked in)
                if ($scenario['day_offset'] === 0 && $userIndex === count($users) - 1) {
                    Attendance::updateOrCreate(
                        ['user_id' => $user->id, 'date' => $date->toDateString()],
                        [
                            'check_in_time' => null,
                            'check_out_time' => null,
                            'status' => 'absent',
                            'is_late' => false,
                            'approval_status' => 'pending',
                            'approved_by' => null,
                            'approval_reason' => null,
                        ]
                    );

                    continue;
                }

                $checkIn = Carbon::parse($date->toDateString().' '.$scenario['in'])->addMinutes($userIndex * 4);
                $checkOut = $scenario['out']
                    ? Carbon::parse($date->toDateString().' '.$scenario['out'])->addMinutes($userIndex * 3)
                    : null;

                $approval = ($scenarioIndex % 2 === 1 && $userIndex === 0) ? 'approved' : $scenario['approval'];

                Attendance::updateOrCreate(
                    ['user_id' => $user->id, 'date' => $date->toDateString()],
                    [
                        'check_in_time' => $checkIn,
                        'check_out_time' => $checkOut,
                        'status' => $scenario['status'],
                        'is_late' => $scenario['late'],
                        'approval_status' => $approval,
                        'approved_by' => $approval !== 'pending' ? $admin->id : null,
                        'approval_reason' => $approval !== 'pending' ? $scenario['reason'] : null,
                    ]
                );
            }
        }
    }
}
