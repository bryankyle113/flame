# FLAME — Agreed Architecture & Development Decisions

> **Partner organization:** Gaffud Fire and Rescue Volunteer Brigade  
> **Last updated:** November 25, 2026

This document records the technical and data-model decisions agreed upon during project kickoff.

## 1. Confirmed Tech Stack
- **Backend Framework:** Laravel 11 (PHP 8.3)
- **Frontend UI:** Laravel Blade + Bootstrap 5 + Bootstrap Icons + Vite
- **Database:** MySQL 8.0 (InnoDB, foreign keys, MySQL `CHECK` constraints)
- **Progressive Web App (PWA):** Installable App Shell (`manifest.webmanifest`, PNG icons, standalone display) + Service Worker (`sw.js`) caching static Vite assets and providing an `/offline.html` fallback. All data mutations remain online-only in the MVP.
- **Local Development Environment:** Docker Compose (`app` PHP 8.3-FPM, `web` Nginx, `db` MySQL 8.0, `node` Node 20 for Vite builds).

## 2. Confirmed Domain & Data-Model Decisions
- **Equipment Modeling:** Individual trackable items (1 row = 1 physical unit with `asset_code`, `serial_number`, `condition_status`, `availability_status`, and inspection schedule). Bulk/consumable items are tracked in `supplies` and `supply_transactions`.
- **Single-Asset Foreign Key Integrity:** `issue_reports`, `inspections`, and `maintenance_records` each use nullable `equipment_id` and `vehicle_id` foreign keys enforced by a MySQL `CHECK` constraint so every record references exactly one valid asset.
- **Issue Report Attachments:** Optional single-photo upload on `issue_reports`, validated by file type and size and served only through authorized Laravel routes.
- **Authentication & Provisioning:** Officer-provisioned user accounts using `username` + `password` (`email` optional), with server-side `role` (`officer`, `personnel`) and `active.account` middleware enforcement.
- **Personnel Operational Actions:** Personnel may record supply stock-in/stock-out transactions and completed inspection results. Officers retain supply/item master management, inspection scheduling, report approval, maintenance management, personnel management, and account administration.

## 3. Slice Progress
- **Slice 0 (Project Foundation):** Completed — Docker Compose, Laravel 12 structure, Bootstrap 5 + Vite, PWA shell, and full core MySQL migrations.
- **Slice 1 (Auth & Permissions):** Completed — Login/Logout with session regeneration, Role & Active Account middleware, Officer User Management, Activity logging, and Feature tests (`AuthAndRolesTest`).
- **Slice 2 (Core Records):** Completed — Equipment, Personnel & Assignments, Vehicles, and Supplies (`CoreRecordsTest`).
- **Slice 3 (Issue Reporting & Review):** Completed — Issue submission with private photo upload, Officer review queue, and conditional asset updates (`IssueReportsTest`).
- **Slice 4 (Inspections & Maintenance):** Completed — Scheduled/overdue inspections with auto next-due calculation, plus preventive & issue-linked maintenance (`InspectionsAndMaintenanceTest`).
- **Slice 5 & 6 (Inventory Transactions & Dashboard Alerts):** Completed — Atomic stock-in/stock-out ledger and role-specific dashboards with live alerts (`InventoryAndAlertsTest`).
- **Slice 7 (Reports & Activity History):** Completed — Officer management reports, CSV export, print styles, audit log viewer, and backup/restore docs (`ReportsAndActivityTest`).
- **Demo/QA Deployment:** Free Render Blueprint (`render.yaml`) using Render Postgres, with realistic seeded demo data for QA and the recorded walkthrough — see [`docs/demo-qa.md`](demo-qa.md).
- **Next:** Slice 8 — Hardening, UAT with Gaffud Fire & Rescue Volunteer Brigade, and production deployment.
