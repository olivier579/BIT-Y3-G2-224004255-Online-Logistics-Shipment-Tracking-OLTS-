# Demo walkthrough (2–3 minutes)

Use the seeded accounts in the README after importing both SQL files. Keep the demo on the local XAMPP installation and avoid showing the password field while typing. Reset the database (import `schema.sql`, then `seed.sql`) before recording.

1. **0:00–0:15 — Landing and login:** Show the landing page and log in as the client `amani@olts.test`.
2. **0:15–0:45 — Client shipment flow:** Show the dashboard, create a shipment with different origin and destination, and point out the generated tracking number and the first Pending history row.
3. **0:45–1:05 — Async search:** Type a route or tracking fragment in live search; results appear without a page reload.
4. **1:05–1:45 — Staff operations:** Log out, log in as staff `operator@olts.test`. Open the shipment and add a status update with a location. Show the new history row and the new status.
5. **1:45–2:15 — Admin:** Log out, log in as admin `staff@olts.test`. Open Clients, create a new client (company, contact, phone, email). Then create a shipment for that client. Open the Accounts page to show staff/admin management.
6. **2:15–2:40 — Security and finish:** Show that a client cannot open a staff page (access denied), mention CSRF, prepared statements and password hashing, and end on the README setup steps.

For a recording, capture the browser and narrate the flow. This guide is only the script; record the video yourself and add the link or file to the submission.
