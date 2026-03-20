# Security Integration Plan: Simption_school -> school-management-software

## Objective
Integrate security changes implemented in Simption_school into school-management-software safely, with special focus on geofence login enforcement and runtime/session protection.

## Scope Compared
- Source (has target security behavior): Simption_school
- Destination (to receive changes): school-management-software
- Excluded from analysis: vendor, node_modules, generated assets in public/build

## Confirmed Security Feature Delta
Simption_school replaces IP whitelist based access control with geofence based login/session security.

### High-level behavior shift
- Old behavior (destination): per-user IP whitelist checks and optional time rules.
- New behavior (source): compulsory location verification before login, geofence radius checks, GPS accuracy checks, and continuous in-session drift/zone heartbeat checks.

## Current Integration Status (Security Scope Only)

### Completed in school-management-software
- app/Modules/Security/Services/GeoFenceService.php
- app/Http/Controllers/Security/GeoFenceController.php
- routes/tenant.php geofence routes
- config/security.php geofence + integration gate
- app/Filament/Admin/Pages/Auth/Login.php geofence verification flow
- resources/views/filament/admin/pages/auth/login.blade.php geofence challenge/check wiring
- resources/views/panel/layouts/app.blade.php geofence heartbeat
- app/Models/LoginActivity.php geo fields
- app/Models/UserSession.php geo fields
- app/Modules/Security/Models/SecuritySetting.php geofence settings
- app/Modules/Security/Models/UserAccessRule.php IP whitelist removed
- app/Modules/Security/Services/AccessControlService.php geofence-compatible signature
- app/Modules/Security/Models/LoginAttempt.php and app/Modules/Security/Services/LoginSecurityService.php synced with source security schema
- app/Modules/Security/Livewire/SecurityCenter.php and app/Modules/Security/Livewire/LoginAttempts.php synced
- app/Modules/Security/Livewire/SecuritySettings.php and resources/views/livewire/modules/security/security-settings.blade.php synced
- app/Modules/Security/Database/Migrations/2026_03_17_000001_create_security_tables.php synced
- database/migrations/tenant/2026_03_21_000005_add_geofence_columns_additive.php added and applied
- database/migrations/tenant/2026_03_21_000006_drop_ip_whitelist_columns.php added and applied

### Still Left (Security-Only)
- app/Filament/Admin/Pages/SecuritySettings.php (Simption Filament 2FA/security page)
- resources/views/filament/admin/pages/security-settings.blade.php (view for above page)

### Intentionally Not Required for Security Integration
- app/Providers/Filament/AdminPanelProvider.php full parity change (would alter panel architecture)
- app/Modules/Users/* and resources/views/livewire/modules/users/* differences
- resources/views/livewire/panel/dashboard.blade.php differences
- vite.config.js and package-lock.json parity

### Migration Parity Note
- Simption 2026_03_20 migration files were not copied as-is.
- Equivalent behavior is implemented through destination-controlled migrations:
   - database/migrations/tenant/2026_03_21_000005_add_geofence_columns_additive.php
   - database/migrations/tenant/2026_03_21_000006_drop_ip_whitelist_columns.php
- These destination migrations are already applied on tenant_delhi, tenant_dps, and tenant_ryan.

## What Exactly Changes

### 1) Access control model changes
- Remove IP whitelist field usage:
  - SecuritySetting.ip_whitelist_enabled removed
  - UserAccessRule.allowed_ip_addresses removed
  - UserAccessRule.isIpAllowed() removed
- Add geofence fields:
  - geofence_enabled
  - geofence_center_lat
  - geofence_center_lng
  - geofence_radius_meters
  - geofence_max_accuracy_meters
  - geofence_max_drift_meters

### 2) Login flow changes
- Before credentials auth succeeds, location challenge and location check endpoints are called.
- Login page now stores geoCaptureId and validates a short-lived signed cache payload.
- On successful login, geo coordinates are written to:
  - login_activities (latitude, longitude, geo_accuracy_meters)
  - user_sessions (login/last geo columns)

### 3) Session protection changes
- resources/views/panel/layouts/app.blade.php sends periodic heartbeat to /panel/security/geofence/ping.
- Server invalidates session when:
  - outside geofence
  - GPS accuracy too poor
  - drift exceeds configured threshold

### 4) Admin UI changes
- Security Settings page and component move from IP whitelist controls to geofence controls.
- In Simption_school, there is also a Filament admin security page for 2FA settings.

## Conflict and Risk Matrix

### Critical conflicts
1. Migration ordering divergence
- Destination already has 2026_03_21 security migrations.
- Source adds several 2026_03_20 migrations that can run before/after unexpectedly depending on current migrate history.
- Risk: partial schema where some geofence columns exist but old code path still active.
- Mitigation plan:
   - Run additive geofence column migrations first in staging and capture migrate:status before/after.
   - Keep drops in a later phase only after grep confirms old symbol usage is zero.
   - Execute migration batches with explicit --path order during rollout.

2. Column drop risk
- Source drops user_access_rules.allowed_ip_addresses.
- If destination code still calls isIpAllowed() or reads allowed_ip_addresses, runtime breaks.
- Mitigation plan:
   - Block drop migration until code scan confirms no references to isIpAllowed/allowed_ip_addresses.
   - Add CI check (grep-based) in rollout branch before running destructive migration.
   - Run destructive migration only after successful staging login and security settings regression.

3. API signature mismatch
- AccessControlService::canUserAccess currently takes ip in destination.
- Source variant removes ip argument.
- Risk: immediate fatal errors if caller and service are out of sync.
- Mitigation plan:
   - Ship service signature change and all call-site updates in one atomic commit.
   - Validate with full-text search for canUserAccess( and run application smoke tests.
   - Do not deploy partial commits that touch only service or only callers.

4. Login page + route tight coupling
- Login blade expects /security/geofence/challenge and /security/geofence/check routes.
- Missing routes/controller yields blocked login.
- Mitigation plan:
   - Merge routes + controller + login blade in the same release batch.
   - Add a pre-release checklist that manually hits both endpoints and checks 200 JSON responses.
   - Keep use_geofence_gate false until endpoints are verified in staging.

5. Session heartbeat coupling
- Layout script calls /panel/security/geofence/ping every 2 minutes.
- If endpoint missing or schema missing session geo columns, users are forced out or encounter errors.
- Mitigation plan:
   - Enable heartbeat only after session geo columns and ping route are live.
   - Start with broader accuracy/drift thresholds in first production wave to reduce false logouts.
   - Add log monitoring for 401/423 spikes and rollback by disabling heartbeat script if needed.

### Medium conflicts
1. Duplicate/overlapping schema evolution paths
- Simption adds geo columns in both create-table migrations and add-column migrations (idempotent guards reduce risk).
- Destination also has separate newer tenant migrations.
- Need one canonical migration path per environment state.
- Mitigation plan:
   - Standardize on destination migration history and keep imported migrations strictly idempotent.
   - Document canonical order for fresh tenants vs existing tenants in deployment runbook.
   - Validate both paths on staging snapshots before production rollout.

2. Filament provider behavior change
- Simption AdminPanelProvider discovers pages/resources/widgets and registers SecuritySettings page.
- Destination provider currently keeps Filament auth-only pages.
- Enabling discovery can alter current admin navigation and authorization behavior.
- Mitigation plan:
   - Do not copy full provider behavior blindly; only register required security page/routes.
   - Verify role/permission visibility in staging for admin and non-admin users.
   - Keep provider changes isolated in a separate commit for quick rollback.

3. Central DB dependency
- Simption Filament SecuritySettings page writes tenant_2fa_configs on central DB connection.
- Must verify that table exists and tenancy context is valid in destination.
- Mitigation plan:
   - Add startup check/migration check for tenant_2fa_configs existence in central DB.
   - Test save/update on central connection for at least two tenants in staging.
   - If central dependency fails, keep legacy settings UI active until central schema is corrected.

### Low but notable
- Simption has public/hot present (dev artifact). Do not port.
- Mitigation plan:
   - Restrict copy list to source files only; explicitly exclude public/hot and build artifacts.
- Lockfiles and built assets differ. Do not port for security integration.
- Mitigation plan:
   - Avoid lockfile/build asset changes in security PRs unless dependency updates are intentional and reviewed separately.

## Recommended Integration Strategy
Use a direct but controlled integration rollout, not a blind folder copy.

## Execution Plan

### Phase 0: Safety baseline
1. Create branch: feature/security-geofence-integration.
2. Backup tenant DBs and central DB.
3. Capture current migrate status for central + tenant DBs.
4. Add temporary feature toggles in config/security.php:
   - use_geofence_gate

### Phase 1: Introduce non-breaking geofence foundation
1. Add files from source:
   - GeoFenceService
   - GeoFenceController
2. Add geofence routes in routes/tenant.php:
   - GET /security/branding
   - POST /security/geofence/challenge
   - POST /security/geofence/check
   - POST /panel/security/geofence/ping
3. Merge config/security.php by adding geofence section while temporarily keeping ip_whitelist section.
4. Add schema columns idempotently first (no drops yet):
   - security_settings geofence columns
   - login_activities geo columns
   - user_sessions geo columns

Checkpoint:
- Login page still works without mandatory geofence enforcement.
- New columns exist in all tenant DBs.

### Phase 2: Wire login flow with backward compatibility
1. Merge Login.php geofence guard methods:
   - assertGeoFenceVerified
   - consumeGeoCapture
   - geo capture cache helpers
2. Merge login blade JS for branding/challenge/check and hidden geoCaptureId wiring.
3. Merge panel layout heartbeat script.
4. Update models:
   - LoginActivity fillable/casts for geo fields
   - UserSession fillable/casts for geo fields

Checkpoint:
- Users can log in with geofence checks active in staging.
- Session remains valid while inside allowed zone.

### Phase 3: Switch security settings domain model
1. Update SecuritySetting model and Livewire SecuritySettings component/view to geofence fields.
2. Update AccessControlService usage points atomically in one commit:
   - update service signature and all call sites together.
   - do not keep a long-lived adapter/fallback layer.

Checkpoint:
- Security settings can be edited and persisted.
- No unresolved service method signature errors.

### Phase 4: Remove IP whitelist path (destructive)
1. Run drop migrations only after code no longer references old fields:
   - drop allowed_ip_addresses
   - drop ip_whitelist_enabled
2. Remove temporary use_geofence_gate toggle after rollout is stable.
3. Clean references:
   - isIpAllowed calls
   - allowed_ip_addresses access
   - ip_whitelist_enabled access

Checkpoint:
- Grep for removed symbols returns zero matches.
- Login + session heartbeat + security pages all pass regression tests.

### Phase 5: Stabilize and harden
1. Tenant-by-tenant rollout in production.
2. Monitor logs for:
   - geofence challenge failures
   - invalid challenge/session mismatch
   - heartbeat 401/423 responses
3. Tune geofence values (radius, accuracy, drift) based on real device behavior.

## Test Plan (minimum)

### Functional tests
- Login denied when no geolocation permission granted.
- Login denied when outside radius.
- Login denied when GPS accuracy worse than threshold.
- Login allowed inside radius.
- Active session invalidated on heartbeat geofence breach.

### Regression tests
- 2FA still works for all methods.
- Standard lockout/captcha still works.
- Security settings save/load works.
- Tenant isolation is preserved (challenge/capture cache keys include tenant id).

### Migration tests
- Fresh tenant migration path.
- Existing tenant migration path with previous ip whitelist columns.
- Idempotent rerun safety (no duplicate column/index errors).

## Recommended Commit Batches
1. Infra and schema additive changes only.
2. Login flow + routes + controller wiring.
3. Security settings model/UI conversion.
4. Destructive cleanup (drop old IP fields).

## Rollback Plan
- If login blocks unexpectedly:
  - disable geofence via feature toggle
  - revert login blade/controller route wiring commit
- If migrations fail:
  - restore DB backup
  - fix idempotent guards and rerun on staging first
- If session heartbeat causes false logouts:
  - disable heartbeat script in panel layout
  - keep login-time geofence only until thresholds are tuned

## Final Recommendation
Do not copy all files from Simption_school wholesale.
Use a controlled merge focused on security files above, with additive schema first, feature toggle rollout second, and destructive column drops last.
