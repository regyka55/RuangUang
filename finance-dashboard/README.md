# Finance database reference

The active dashboard, login system, and API are implemented by the Laravel app in the repository root. Start it with the instructions in [the root README](../README.md); the Express server has been retired so it cannot bypass account isolation.

`schema.sql`, `seed.sql`, and `migrations/` are retained as database setup/reference files. The Laravel `finance` database connection reads the `finance_dashboard` database. Existing shared dashboard rows are left unassigned and are not exposed to registered accounts.
