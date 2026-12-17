# ERP Support Desk

An independent PHP and SQLite portfolio application inspired by my work as a Full-Stack Developer & QA Automation Intern at XSoftUs Software & Technology Company (February–July 2026), where I helped maintain and support ERP workflows across procurement, inventory, and finance. I built this application after the internship using fictional cases and records. It covers incident intake, role-based ticket visibility, response targets, status transitions, and an auditable investigation timeline.

## Run locally

Requires PHP 8.3 with PDO SQLite. No .env file is required. Set the local test password in your shell. The app creates its SQLite database under the ignored var directory.

```powershell
$env:SUPPORT_DEMO_PASSWORD = 'Choose-A-Local-Test-Password'
php seed.php
php -S 127.0.0.1:5190 -t public
```

Open http://127.0.0.1:5190 and sign in as agent@example.test or reporter@example.test. Both accounts use the password supplied on the first seed run. New incidents start Open. An agent can move a ticket to Investigating, add evidence, move it to Waiting or Resolved, and reopen it for investigation. Reporters can view and comment on their own tickets. The local SQLite database is created under var, outside the document root.

Run `php tests/support.php` to check access rules, deadline calculations, rejected transitions, and timeline consistency. GitHub Actions runs PHP syntax checks and the same test script.

## Project structure

| Component | Responsibility |
| --- | --- |
| public/index.php | Session handling, form actions, access checks and the JSON read endpoint |
| src/SupportDesk.php | Incident rules, prepared SQL statements and transactional timeline writes |
| src/schema.sql | Tables and query indexes |
| src/view.php | Queue, reporting form and ticket timeline |
| tests/support.php | Workflow and permission regression checks |
| docs/incident-walkthrough.md | Reproducible support exercise and diagnostic SQL |

While signed in, the read-only JSON endpoint is available at `/index.php/api/ticket?ticket=1`. It returns the incident and investigation timeline and enforces the same ownership rules as the UI. The incident queue can be filtered by both status and ERP module.

I chose plain PHP and SQLite for a low-dependency local installation. This repository illustrates incident handling and the steps of a maintenance investigation. It was developed as a current portfolio project based on the topics listed in my CV.

## ERP integration exercise

The [incident walkthrough](docs/incident-walkthrough.md) includes a Python replay of fictional ERPNext-style API responses. It demonstrates failure logs, SQL reconciliation, all-or-nothing imports, and repeatable recovery. PHP 8.3 and SQLite power the running support desk. The replay models a Frappe integration using local fixtures.
