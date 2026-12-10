# FLAME — Free Demo / QA Deployment on Render

This guide deploys FLAME to **Render's free tier** so groupmates can perform QA
and record the demo video without paying for hosting.

> **This is a demo environment, not production.** Free Render web services sleep
> after 15 minutes of inactivity, and free Render Postgres databases expire
> **30 days after creation**. Do not store real brigade data here.

## What gets deployed

| Piece | Render service | Cost |
|---|---|---|
| Laravel app (nginx + PHP-FPM in one container) | Free Docker web service | $0 |
| Database | Free Render Postgres (1 GB) | $0 |
| Issue-report photos | Stored in the Postgres database | $0 |

Because free web services have no persistent disk, uploaded photos are written
to the database as well as the local disk. They survive restarts, redeploys,
and the service spinning down.

## Prerequisites

1. The repository is on GitHub: <https://github.com/bryankyle113/flame>
2. A Render account: <https://dashboard.render.com/register> (no card needed
   for free services)
3. Render's GitHub app can access the repository (Render prompts for this).

## Deploy the Blueprint

1. Push the latest `main` branch (the repository must contain `render.yaml`).
2. In the Render Dashboard, click **New → Blueprint**.
3. Connect GitHub and select the `flame` repository.
4. Render reads `render.yaml` and shows the resources it will create:
   - `flame` (free web service)
   - `flame-db` (free Postgres)
5. When prompted for **APP_KEY**, generate one and paste it:

   ```powershell
   cd C:\FLAME
   docker compose exec -T app php artisan key:generate --show
   ```

   The output looks like `base64:...=`. Paste the whole value.
   Render will also prompt for `FLAME_INITIAL_OFFICER_PASSWORD`. Enter
   `Officer@1234` for the demo credentials below, or choose another password
   and update the table accordingly.
6. Click **Apply** and wait for the first deploy (roughly 5–10 minutes; the
   Docker image compiles PHP extensions and Vite assets).
7. Open the service URL shown in the dashboard (for example
   `https://flame-xxxx.onrender.com`).

The first request after the service has been idle can take about a minute while
the free instance spins up.

## Demo accounts

The Blueprint enables `FLAME_SEED_DEMO_DATA=true`, which creates realistic
records plus these logins:

| Role | Username | Password |
|---|---|---|
| Officer | `officer` | `Officer@1234` |
| Personnel | `personnel` | `Personnel@1234` |

To change them, edit the `FLAME_*` values in `render.yaml` **before** the first
deploy, or change them in the Render dashboard and redeploy. The initial Officer
password is only applied when the account is first created.

## Local demo (for recording)

```powershell
cd C:\FLAME
docker compose up -d
docker compose exec -T app php artisan migrate:fresh --seed
```

Then open <http://localhost:8080> and log in with either demo account.

The seed is idempotent, so running it again does not duplicate records. Use
`migrate:fresh --seed` only when you want a completely clean database.

## QA checklist

Test each item in both roles where applicable. "Officer" means the `officer`
account; "Personnel" means the `personnel` account.

### Authentication and access control

- [ ] Valid Officer login redirects to the Officer dashboard.
- [ ] Valid Personnel login redirects to the Personnel dashboard.
- [ ] Invalid password shows a validation error and does not log in.
- [ ] Logout ends the session and protected URLs redirect to `/login`.
- [ ] Personnel opening `/officer/users`, `/officer/reports`, or
      `/officer/activity-logs` directly gets **403**.
- [ ] An inactive account cannot log in (use Officer → Users to deactivate one,
      then try logging in as that user).

### Equipment

- [ ] List shows all non-archived equipment; search matches code, name,
      category, and serial number (case-insensitive).
- [ ] Condition filter returns only matching items.
- [ ] Officer can create and edit equipment; required fields are enforced.
- [ ] Duplicate asset code is rejected.
- [ ] Archive toggle hides the item from the default list and restores it.
- [ ] Personnel can view the list and detail page but sees no edit controls.

### Personnel and assignments

- [ ] Search matches name, badge number, and position.
- [ ] Officer can create/edit personnel and toggle active status.
- [ ] Officer can add an assignment; it appears on the personnel detail page.
- [ ] Validation rejects missing required fields.

### Vehicles

- [ ] List, search, condition filter, create, edit, and archive work.
- [ ] Duplicate unit code and plate number are rejected.
- [ ] Personnel have read-only access.

### Supplies and inventory

- [ ] Low-stock filter shows only items at or below the reorder threshold.
- [ ] Personnel can record Stock In and Stock Out transactions.
- [ ] Stock In increases the balance and writes a transaction.
- [ ] Stock Out decreases the balance and writes a transaction.
- [ ] Stock Out larger than the current balance is rejected.
- [ ] Stock Out that crosses the threshold adds a low-stock alert to the
      dashboard.
- [ ] Transaction history shows recorder, quantity, date, and remarks.

### Issue reports

- [ ] Personnel can submit a report for equipment or a vehicle, with an optional
      photo (JPG/PNG/WebP, max 4 MB).
- [ ] The photo opens from the report detail page.
- [ ] The submitted report appears on the Personnel dashboard.
- [ ] Personnel cannot view another Personnel user's report (**403**).
- [ ] Officer sees the report in the review queue and on the dashboard.
- [ ] Rejecting without remarks shows a validation error.
- [ ] Approving with "update asset condition" changes the asset's condition.
- [ ] Personnel cannot call the review endpoint (**403**).

### Inspections

- [ ] Inspection list highlights overdue items.
- [ ] Officer can schedule an inspection for equipment or a vehicle.
- [ ] Personnel can open pending inspections and record a result.
- [ ] Recording a result sets the inspection date and result.
- [ ] Recording a result recalculates the asset's next inspection due date.
- [ ] Overdue inspections appear in the dashboard alerts.

### Maintenance

- [ ] Officer can create preventive maintenance.
- [ ] Officer can create corrective maintenance linked to an issue report.
- [ ] Status transitions (pending → scheduled → in progress → completed)
      update the record.
- [ ] Upcoming maintenance appears on the dashboard.
- [ ] Personnel have read-only access.

### Reports and activity logs

- [ ] Officer report page shows counts for issue statuses, inspections, and
      inventory.
- [ ] Date filters narrow the results.
- [ ] CSV export downloads and opens correctly.
- [ ] Activity log lists actions with user, timestamp, and description.
- [ ] Activity log search and date filters work.

### User management

- [ ] Officer can create an Officer or Personnel account.
- [ ] Duplicate username is rejected.
- [ ] Password confirmation and minimum length are enforced.
- [ ] Officer can edit an account and deactivate it.
- [ ] Deactivated users are blocked by the active-account middleware.

### PWA / offline shell

- [ ] The app is installable (manifest and icons load).
- [ ] With the network offline, the service worker serves the offline page for
      navigation requests.

### Known gaps (do not file as new bugs)

- The `alerts` table exists but is not used; dashboard alerts are computed live.
- Asset detail pages do not yet show inspection, maintenance, or issue history.
- `next_inspection_due` does not itself generate alerts; overdue inspections do.
- Maintenance records cannot yet be edited or rescheduled.
- An Officer can change their own role.
- There is no CI pipeline.
- `README.md` still says Laravel 11 (the app runs Laravel 12).

## Recorded demo script (about 6–8 minutes)

1. **Officer login** — show the dashboard: readiness %, the attention-needed
   inspection, low stock, pending issues, upcoming maintenance.
2. **Equipment** — compare the healthy SCBA (`GFR-EQ-001`) with the unavailable
   hose (`GFR-EQ-004`) and its attention-needed inspection. Mention that edit
   controls are Officer-only.
3. **Personnel** — open the demo Personnel account's profile and show the
   Duty Crew — Station 1 assignment.
4. **Vehicles** — open Fire Truck 1 (`GFR-V-01`) and show its upcoming
   inspection.
5. **Supplies** — as Personnel, filter low stock, open Medical Gauze Rolls,
   record a Stock Out, and show the updated balance.
6. **Inspections** — as Personnel, open the hose inspection and review its
   attention-needed result.
7. **Maintenance** — open the corrective record linked to the hose issue and
   move it to In Progress.
8. **Issue reports** — open the submitted hose report, approve it with an
   asset-condition update, and show the activity log entry.
9. **Reports** — apply a date range and export the CSV.
10. **Activity log** — show the audit trail for the actions just performed.
11. **Personnel login** — show the Personnel dashboard, submit a new issue report
    with a photo, open it, and demonstrate that Officer-only URLs return 403.

## Free-tier limitations to expect during QA

- The app sleeps after 15 minutes without traffic; the next request takes about
  a minute.
- Render may restart a free service at any time.
- Free Postgres has 1 GB of storage and **expires 30 days after creation**.
  After expiry there is a 14-day grace period to upgrade or lose the data.
- Free services have no shell/SSH access, so database resets are done by
  redeploying or recreating the database.
- The service URL is public. Treat the demo credentials as public within the
  group and do not put real data in the demo.

## Moving to a longer-lived database later

If QA continues past 30 days, create a free Neon Postgres database
(<https://neon.tech>) and replace the `flame-db` references in `render.yaml`
with Neon connection values (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`,
`DB_PASSWORD`, and `DB_SSLMODE=require`). No application code changes are
needed.
