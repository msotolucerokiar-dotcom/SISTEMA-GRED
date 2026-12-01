# Locador V1 completion notes

This implementation continues from `main` after the Locador V2 integration. It preserves the existing PHP/PostgreSQL layered architecture and does not incorporate the Responsable CSI review branch.

## Added in the completion branch

- Personal reports at `/technician/reports`, gated by the individual `report.personal` permission. The report supports date, office, category, and status filters, pagination, CSV, and PDF. It distinguishes intervention count from distinct request count and exports only events performed by the signed-in technician.
- The technician landing page is the operational summary **Mi jornada**; **Mis atenciones** remains the full assignment catalog with search, state filters, sorting, and pagination. Pending cases offer a direct link that opens the quick-attention form when the account can update status and no intern task is outstanding.
- Retrospective intervention entries use `request_history.occurred_at` for the declared event time. `created_at` remains the server capture time. Future dates are rejected.
- Explicit close transition from resolved to closed, requiring `request.close`, a reason, and no outstanding intern tasks. The CSI manager receives the role permission; locador grants remain individually controlled.
- `request.record_retroactive` and `report.personal` are available in the CSI user permission controls and are not granted to technicians by default.
- Email was added to the third-party request intake channels. The assigned-request search now also matches the optional asset code.
- Personal activity uses paginated own-event summaries. A request link is shown only while the technician retains an active assignment.
- Older history entries remain available, but the new office/category/status snapshot filters apply only to entries recorded after this migration. No past values are inferred from the request's current data.
- The Locador theme uses the requested blue, petroleum, and light-surface palette without changing other role screens.

## Migration

`database/migrations/015_locador_completion.sql` adds optional permissions, the email channel constraint, the event effective-time column/index, and close notifications. Existing records are preserved. Apply it through the standard migration runner (`docker compose exec -T app composer migrate`).

## Validation status

Automated tests are included for email intake, retrospective timestamps, personal report scoping, and close transition. They still need execution in an environment with the Docker engine running; PHP and Composer are not installed on the host used for this implementation session.

## Institutional controls

The CSI manager should explicitly grant personal reporting and retrospective-entry permissions to locador accounts after confirming local policy. Close authority for locadors is likewise opt-in. Formal SLA, inventory integrations, and official report formats remain outside this change.
