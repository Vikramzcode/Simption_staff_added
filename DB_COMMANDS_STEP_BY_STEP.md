# DB Commands - Step by Step

Run these commands from project root:

## 1) Check central DB migration status
php artisan migrate:status

## 2) Check what tenant migrations would run (safe preview)
php artisan tenants:migrate --pretend

## 3) Run central DB migrations (if any pending)
php artisan migrate

## 4) Run tenant DB migrations for all tenants
php artisan tenants:migrate

## 5) Verify nothing is pending now
php artisan migrate:status
php artisan tenants:migrate --pretend

## 6) Start application server
php artisan serve

## 7) Verify teacher data in all tenant DBs
php artisan tenants:run tinker --option="execute=echo json_encode(['teacher_count' => \App\Models\User::where('role_type','teacher')->count()]);"

## 8) Verify role_type distribution in all tenant DBs
php artisan tenants:run tinker --option="execute=echo \App\Models\User::selectRaw('role_type, COUNT(*) as total')->groupBy('role_type')->pluck('total','role_type')->toJson();"

## Optional rollback commands (use carefully)
php artisan migrate:rollback
php artisan tenants:rollback
