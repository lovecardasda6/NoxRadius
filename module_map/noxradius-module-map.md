# NoxRadius Module Mapper — Module Map

Generated: 2026-11-29T14:30:46+08:00
Source: `C:\laragon\www\NoxRadius\module_map\module_map.json`

Modules: 381 | Entries: 13 | Connections: 25

## Module tree

1. **Dashboard** — `Sidebar Menu` — `dashboard.php`
   Primary dashboard item: dashboard.php, or pages/teams/technician-dashboard.php for the technician role.
2. **Main** — `Area` — `templates/partials/sidebar.php`
   Main operations dashboard, internal IP records and ONU monitoring.
   1. **Internal** — `Sidebar Menu` — `pages/main/internal.php`
      Sidebar page key 'internal'. Permission: internal.view.
   2. **IP Configuration Detail (aux)** — `Page` — `pages/main/ip-config-view.php`
      Auxiliary/detail page reached from another module.
   3. **Monitoring (unlinked)** — `Page` — `pages/main/monitoring.php`
      Auxiliary/detail page reached from another module.
3. **Masterfile** — `Area` — `templates/partials/sidebar.php`
   Supplier and items/services master records.
   1. **Supplier** — `Sidebar Menu` — `pages/suppliers/index.php`
      Sidebar page key 'supplier'. Permission: (none declared).
      1. **Supplier Index** — `Page` — `pages/suppliers/index.php`
         Direct sidebar target page.
   2. **Items and Services** — `Sidebar Menu` — `pages/items/index.php`
      Sidebar page key 'items-services'. Permission: (none declared).
      1. **Items Index** — `Page` — `pages/items/index.php`
         Direct sidebar target page.
      2. **Internet Plan Form (aux)** — `Page` — `pages/items/internet-plan-form.php`
         Auxiliary/detail page reached from another module.
   3. **Masterfile Placeholder (unreferenced)** — `Page` — `pages/masterfile/index.php`
      No in-app link found; requires manual verification.
4. **CRM** — `Area` — `templates/partials/sidebar.php`
   CRM group in the application sidebar.
   1. **Subscribers** — `Sidebar Menu` — `pages/subscribers/index.php`
      Subscriber Menu: list, add, edit and read/update.
      1. **Subscriber List** — `Page` — `pages/subscribers/index.php`
         Searchable subscriber list.
      2. **Add Subscriber** — `Page` — `pages/subscribers/add.php`
         Create a subscriber record.
      3. **Edit Subscriber** — `Page` — `pages/subscribers/edit.php`
         Update subscriber record fields.
      4. **Read/Update** — `Section` — `pages/subscribers/view.php`
         Subscriber profile with tabbed read/update sections.
         1. **Personal** — `Tab` — `pages/subscribers/view.php`
            Existing 'Personal' tab in the subscriber profile.
         2. **Network** — `Tab` — `pages/subscribers/view.php`
            Existing 'Network' tab in the subscriber profile.
         3. **Billing** — `Tab` — `pages/subscribers/view.php`
            Existing 'Billing' tab in the subscriber profile.
         4. **Monitoring** — `Tab` — `pages/subscribers/view.php`
            Existing 'Monitoring' tab in the subscriber profile.
         5. **Auth** — `Tab` — `pages/subscribers/view.php`
            Existing 'Auth' tab in the subscriber profile.
         6. **Tickets** — `Tab` — `pages/subscribers/view.php`
            Existing 'Tickets' tab in the subscriber profile.
         7. **Documents** — `Tab` — `pages/subscribers/view.php`
            Existing 'Documents' tab in the subscriber profile.
         8. **Inventory** — `Tab` — `pages/subscribers/view.php`
            Existing 'Inventory' tab in the subscriber profile.
         9. **Audit** — `Tab` — `pages/subscribers/view.php`
            Existing 'Audit' tab in the subscriber profile.
         10. **New Tab (example: Bla Bla Bla)** — `Tab` — `pages/subscribers/view.php`
            Planned tab. Replace the placeholder name and details with the real requirement before implementation.
   2. **Live Maps** — `Sidebar Menu` — `pages/live-maps/index.php`
      Existing live node/subscriber maps.
      1. **Live Maps Index** — `Page` — `pages/live-maps/index.php`
         Direct sidebar target page.
   3. **Monitoring** — `Sidebar Menu` — `pages/subscribers/monitoring/index.php`
      1. **Monitoring** — `Page` — `pages/subscribers/monitoring/index.php`
         View Subscriber Account ID, Subscriber Name, Radius Status[Online/Offline], Status [Online or Offline]/(if offline show the onu deregistration cause [Power Off or Onu Los/Wired Down], MAC Address, Serial, ONU RX, OLT RX, and view button
         1. **Authorized** — `Tab` — `pages/subscribers/monitoring/authorized.php`
            View all authorized onu from the olt, by default show all onus  from offline, online no matter the status is
            1. **Online** — `Other`
               ajax, pull online onu
            2. **Long Offline** — `Tab`
               ajax, show long offline minumum of 7days offline, no matter the status if power off or onu los/wired down.
            3. **Onu Los/Wired Down** — `Tab`
               Offline [Onu Los/Wired Down] onus
         2. **Unathorized** — `Tab` — `pages/subscribers/monitoring/unauthorized.php`
            List of onu that need to be authorized from the OLT
   4. **LOS Subscribers (unlinked)** — `Page` — `pages/networks/los-subscribers.php`
      No in-app link found; CRM sidebar menu removed.
   5. **Subscriber Form Partial** — `Page` — `pages/subscribers/_form.php`
      Included view partial, not a standalone route.
5. **Finance** — `Area` — `templates/partials/sidebar.php`
   Payments, collections and retention.
   1. **Transactions** — `Sidebar Menu` — `pages/finance/transactions.php`
      Sidebar page key 'finance-transactions'. Permission: payments.reconcile.
   2. **Field Collections** — `Sidebar Menu` — `pages/finance/field-collections.php`
      Sidebar page key 'finance-payments'. Permission: payments.reconcile.
   3. **Retention Pipeline** — `Sidebar Menu` — `pages/finance/retention-pipeline.php`
      Sidebar page key 'retention-pipeline'. Permission: subscribers.view.
   4. **Field Collection Detail (aux)** — `Page` — `pages/finance/field-collection-detail.php`
      Auxiliary/detail page reached from another module.
   5. **Payment Proofs (unlinked)** — `Page` — `pages/finance/payment-proofs.php`
      No in-app link found; requires manual verification.
   6. **Statement of Account (aux)** — `Page` — `pages/finance/soa.php`
      Auxiliary/detail page reached from another module.
6. **Networks** — `Area` — `templates/partials/sidebar.php`
   NAS, OLT, zones, nodes, topology and health monitoring.
   1. **NAS** — `Sidebar Menu` — `pages/networks/nas.php`
      Sidebar page key 'nas'. Permission: networks.view.
   2. **OLT Management** — `Sidebar Menu` — `pages/networks/olt-management.php`
      Sidebar page key 'olt-management'. Permission: networks.view.
   3. **Zones** — `Sidebar Menu` — `pages/networks/zones.php`
      Sidebar page key 'zones'. Permission: networks.view.
   4. **Nodes** — `Sidebar Menu` — `pages/networks/nodes.php`
      Sidebar page key 'nodes'. Permission: networks.view.
   5. **Topology Tree** — `Sidebar Menu` — `pages/networks/topology-tree.php`
      Sidebar page key 'topology-tree'. Permission: (none declared).
   6. **Live Map** — `Sidebar Menu` — `pages/networks/live-map.php`
      Sidebar page key 'live-map'. Permission: networks.view.
   7. **Health Monitoring** — `Sidebar Menu` — `pages/networks/health-monitoring.php`
      Sidebar page key 'health-monitoring'. Permission: (none declared).
   8. **High Readings (unlinked)** — `Page` — `pages/networks/high-readings.php`
      No in-app link found; sidebar menu removed.
   9. **IP Pool Placeholder (unreferenced)** — `Page` — `pages/networks/ip-pool.php`
      No in-app link found; requires manual verification.
   10. **NAS Detail (aux)** — `Page` — `pages/networks/nas-view.php`
      Auxiliary/detail page reached from another module.
   11. **Node Detail (aux)** — `Page` — `pages/networks/node-view.php`
      Auxiliary/detail page reached from another module.
   12. **ONU Authorize (aux)** — `Page` — `pages/networks/onu-authorize.php`
      Auxiliary/detail page reached from another module.
   13. **ONU Info (aux from Monitoring)** — `Page` — `pages/networks/onu-info.php`
      Auxiliary/detail page reached from another module.
   14. **Unauthorized ONU Detail (aux)** — `Page` — `pages/networks/unauthorized-onu-view.php`
      Auxiliary/detail page reached from another module.
   15. **Unauthorized ONU (unlinked)** — `Page` — `pages/networks/unauthorized-onu.php`
      Auxiliary/detail page reached from CRM Monitoring; sidebar menu removed.
   16. **VLANs (unlinked)** — `Page` — `pages/networks/vlans.php`
      No in-app link found; requires manual verification.
   17. **Waiting Authorization (aux)** — `Page` — `pages/networks/waiting-auth.php`
      Auxiliary/detail page reached from another module.
7. **Inventory** — `Area` — `pages/inventory/index.php`
   Standalone top-level inventory menu.
   1. **Inventory** — `Sidebar Menu` — `pages/inventory/index.php`
      Standalone top-level sidebar item between Networks and Ticket.
   2. **Inventory Index** — `Page` — `pages/inventory/index.php`
      Direct sidebar target page.
8. **Ticket** — `Area` — `templates/partials/sidebar.php`
   Support ticket workflow and field teams.
   1. **New** — `Sidebar Menu` — `pages/tickets/new.php`
      Sidebar page key 'ticket-new'. Permission: tickets.create.
   2. **List** — `Sidebar Menu` — `pages/tickets/index.php`
      Sidebar page key 'ticket-list'. Permission: tickets.view.
   3. **Escalated** — `Sidebar Menu` — `pages/tickets/escalated.php`
      Sidebar page key 'ticket-escalated'. Permission: tickets.view.
   4. **Quality of Service** — `Sidebar Menu` — `pages/tickets/qos.php`
      Sidebar page key 'ticket-qos'. Permission: tickets.view.
   5. **Team** — `Sidebar Menu` — `pages/teams/index.php`
      Sidebar page key 'team-list'. Permission: teams.view.
   6. **Team Leader Dashboard (unlinked)** — `Page` — `pages/teams/leader-dashboard.php`
      No in-app link found; requires manual verification.
   7. **Technician Dashboard (role home)** — `Page` — `pages/teams/technician-dashboard.php`
      Direct sidebar target page.
   8. **Escalated Tickets** — `Page` — `pages/tickets/escalated.php`
      Direct sidebar target page.
   9. **Ticket List** — `Page` — `pages/tickets/index.php`
      Direct sidebar target page.
   10. **New Ticket** — `Page` — `pages/tickets/new.php`
      Direct sidebar target page.
   11. **Ticket Detail (aux)** — `Page` — `pages/tickets/view.php`
      Auxiliary/detail page reached from another module.
9. **System** — `Area` — `templates/partials/sidebar.php`
   Administration, gateways, jobs, roles and audit.
   1. **Company Information** — `Sidebar Menu` — `pages/company-info/index.php`
      Sidebar page key 'company-info'. Permission: email_gateway.manage.
   2. **SMS Gateway** — `Sidebar Menu` — `pages/sms-gateway/index.php`
      Sidebar page key 'sms-gateway'. Permission: sms_gateway.view.
   3. **Email Gateway** — `Sidebar Menu` — `pages/email-gateway/index.php`
      Sidebar page key 'email-gateway'. Permission: email_gateway.view.
   4. **CRON Job** — `Sidebar Menu` — `pages/cron-jobs/index.php`
      Sidebar page key 'cron-jobs'. Permission: cron_jobs.view.
   5. **Database Backup** — `Sidebar Menu` — `pages/database-backup/index.php`
      Sidebar page key 'database-backup'. Permission: backups.view.
   6. **Branch** — `Sidebar Menu` — `pages/branches/index.php`
      Sidebar page key 'branches'. Permission: branches.view.
   7. **Department** — `Sidebar Menu` — `pages/departments/index.php`
      Sidebar page key 'departments'. Permission: (none).
   8. **Employee** — `Sidebar Menu` — `pages/employees/index.php`
      Sidebar page key 'employees'. Permission: employees.view.
   9. **Users** — `Sidebar Menu` — `pages/users/index.php`
      Sidebar page key 'users'. Permission: users.view.
   10. **Roles** — `Sidebar Menu` — `pages/roles/index.php`
      Sidebar page key 'roles'. Permission: roles.view.
   11. **Report Manager** — `Sidebar Menu` — `pages/reports/index.php`
      Sidebar page key 'reports'. Permission: (none).
   12. **Audit Log** — `Sidebar Menu` — `pages/audit/index.php`
      Sidebar page key 'audit'. Permission: audit.view.
   13. **CRON Jobs** — `Page` — `pages/cron-jobs/index.php`
      Direct sidebar target page.
10. **Technician Portal** — `Area` — `pages/technician/`
   Separate field-technician portal with its own sidebar.
   1. **Technician Dashboard** — `Page` — `pages/technician/dashboard.php`
      Own sidebar navigation target.
   2. **Technician Tickets** — `Page` — `pages/technician/tickets.php`
      Own sidebar navigation target.
   3. **Technician Live Maps** — `Page` — `pages/technician/live-maps.php`
      Own sidebar navigation target.
   4. **Technician Nodes** — `Page` — `pages/technician/nodes.php`
      Own sidebar navigation target.
   5. **Technician Billing** — `Page` — `pages/technician/billing.php`
      Own sidebar navigation target.
   6. **Ticket Workspace** — `Page` — `pages/technician/ticket.php`
      Auxiliary page reached from the portal.
   7. **Install Ticket** — `Page` — `pages/technician/ticket-install.php`
      Auxiliary page reached from the portal.
   8. **Internal Ticket** — `Page` — `pages/technician/ticket-internal.php`
      Auxiliary page reached from the portal.
   9. **Repair Ticket** — `Page` — `pages/technician/ticket-repair.php`
      Auxiliary page reached from the portal.
   10. **Portal Entry** — `Page` — `pages/technician/index.php`
      Portal authentication route.
   11. **Portal Login** — `Page` — `pages/technician/login.php`
      Portal authentication route.
   12. **Portal Logout** — `Page` — `pages/technician/logout.php`
      Portal authentication route.
   13. **Portal Sidebar Partial** — `Page` — `pages/technician/_sidebar.php`
      Included view partial.
   14. **Portal Topbar Partial** — `Page` — `pages/technician/_topbar.php`
      Included view partial.
   15. **Ticket Affected Table Partial** — `Page` — `pages/technician/_ticket_affected_table.php`
      Included view partial.
   16. **Ticket Page End Partial** — `Page` — `pages/technician/_ticket_page_end.php`
      Included view partial.
   17. **Ticket Page Start Partial** — `Page` — `pages/technician/_ticket_page_start.php`
      Included view partial.
   18. **Ticket Process Form Partial** — `Page` — `pages/technician/_ticket_process_form.php`
      Included view partial.
   19. **Ticket Setup Partial** — `Page` — `pages/technician/_ticket_setup.php`
      Included view partial.
   20. **Ticket Status Cards Partial** — `Page` — `pages/technician/_ticket_status_cards.php`
      Included view partial.
11. **Subscriber Portal** — `Area` — `pages/subscriber-portal/`
   Subscriber self-service portal with its own sidebar.
   1. **My Accounts** — `Page` — `pages/subscriber-portal/index.php`
      Own sidebar navigation target.
   2. **Account Detail** — `Page` — `pages/subscriber-portal/account.php`
      Auxiliary page reached from the portal.
   3. **Portal Login** — `Page` — `pages/subscriber-portal/login.php`
      Portal authentication route.
   4. **Portal Register** — `Page` — `pages/subscriber-portal/register.php`
      Portal authentication route.
   5. **Portal Logout** — `Page` — `pages/subscriber-portal/logout.php`
      Portal authentication route.
   6. **Portal Sidebar Partial** — `Page` — `pages/subscriber-portal/_sidebar.php`
      Included view partial.
   7. **Portal Topbar Partial** — `Page` — `pages/subscriber-portal/_topbar.php`
      Included view partial.
12. **Application Entry Points** — `Area` — `.`
   Root bootstrap, authentication, setup and migration runners.
   1. **index.php** — `Page` — `index.php`
      Login / entry redirect
   2. **login.php** — `Page` — `login.php`
      Authentication
   3. **logout.php** — `Page` — `logout.php`
      Session termination
   4. **dashboard.php** — `Page` — `dashboard.php`
      Main dashboard
   5. **bootstrap.php** — `Page` — `bootstrap.php`
      Shared bootstrap
   6. **setup.php** — `Page` — `setup.php`
      Installation wizard
   7. **migration.php** — `Page` — `migration.php`
      Migration runner
   8. **seeder.php** — `Page` — `seeder.php`
      Seed runner
13. **Backend (AJAX Endpoints)** — `Area` — `ajax/`
   JSON endpoints backing the UI modules.
   1. **ajax/branches/** — `Section` — `ajax/branches/`
      2 AJAX endpoint(s).
      1. **delete.php** — `Page` — `ajax/branches/delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **save.php** — `Page` — `ajax/branches/save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   2. **ajax/company-info/** — `Section` — `ajax/company-info/`
      1 AJAX endpoint(s).
      1. **config_save.php** — `Page` — `ajax/company-info/config_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   3. **ajax/cron-jobs/** — `Section` — `ajax/cron-jobs/`
      9 AJAX endpoint(s).
      1. **delete.php** — `Page` — `ajax/cron-jobs/delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **olt_poll_config_save.php** — `Page` — `ajax/cron-jobs/olt_poll_config_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      3. **onu_alert_config_save.php** — `Page` — `ajax/cron-jobs/onu_alert_config_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      4. **onu_alert_resolve.php** — `Page` — `ajax/cron-jobs/onu_alert_resolve.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      5. **ping_check.php** — `Page` — `ajax/cron-jobs/ping_check.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      6. **ping_delete.php** — `Page` — `ajax/cron-jobs/ping_delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      7. **ping_save.php** — `Page` — `ajax/cron-jobs/ping_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      8. **run.php** — `Page` — `ajax/cron-jobs/run.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      9. **save.php** — `Page` — `ajax/cron-jobs/save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   4. **ajax/database-backup/** — `Section` — `ajax/database-backup/`
      3 AJAX endpoint(s).
      1. **create.php** — `Page` — `ajax/database-backup/create.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **delete.php** — `Page` — `ajax/database-backup/delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      3. **download.php** — `Page` — `ajax/database-backup/download.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   5. **ajax/email-gateway/** — `Section` — `ajax/email-gateway/`
      2 AJAX endpoint(s).
      1. **config_save.php** — `Page` — `ajax/email-gateway/config_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **send_test.php** — `Page` — `ajax/email-gateway/send_test.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   6. **ajax/employees/** — `Section` — `ajax/employees/`
      2 AJAX endpoint(s).
      1. **delete.php** — `Page` — `ajax/employees/delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **save.php** — `Page` — `ajax/employees/save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   7. **ajax/finance/** — `Section` — `ajax/finance/`
      10 AJAX endpoint(s).
      1. **office_payment_save.php** — `Page` — `ajax/finance/office_payment_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **or_config_save.php** — `Page` — `ajax/finance/or_config_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      3. **payment_proofs.php** — `Page` — `ajax/finance/payment_proofs.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      4. **payment_remit.php** — `Page` — `ajax/finance/payment_remit.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      5. **prepaid_payment_save.php** — `Page` — `ajax/finance/prepaid_payment_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      6. **retention_interaction_save.php** — `Page` — `ajax/finance/retention_interaction_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      7. **retention_interactions_list.php** — `Page` — `ajax/finance/retention_interactions_list.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      8. **send_soa.php** — `Page` — `ajax/finance/send_soa.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      9. **send_soa_payment.php** — `Page` — `ajax/finance/send_soa_payment.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      10. **subscriber_search.php** — `Page` — `ajax/finance/subscriber_search.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   8. **ajax/internal/** — `Section` — `ajax/internal/`
      5 AJAX endpoint(s).
      1. **ip_config_delete.php** — `Page` — `ajax/internal/ip_config_delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **ip_config_note_delete.php** — `Page` — `ajax/internal/ip_config_note_delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      3. **ip_config_note_move.php** — `Page` — `ajax/internal/ip_config_note_move.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      4. **ip_config_note_save.php** — `Page` — `ajax/internal/ip_config_note_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      5. **ip_config_save.php** — `Page` — `ajax/internal/ip_config_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   9. **ajax/items/** — `Section` — `ajax/items/`
      2 AJAX endpoint(s).
      1. **plan_delete.php** — `Page` — `ajax/items/plan_delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **plan_save.php** — `Page` — `ajax/items/plan_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   10. **ajax/message-queue/** — `Section` — `ajax/message-queue/`
      1 AJAX endpoint(s).
      1. **process.php** — `Page` — `ajax/message-queue/process.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   11. **ajax/networks/** — `Section` — `ajax/networks/`
      25 AJAX endpoint(s).
      1. **delete.php** — `Page` — `ajax/networks/delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **delete_nas.php** — `Page` — `ajax/networks/delete_nas.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      3. **node_approve.php** — `Page` — `ajax/networks/node_approve.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      4. **node_image_delete.php** — `Page` — `ajax/networks/node_image_delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      5. **node_image_upload.php** — `Page` — `ajax/networks/node_image_upload.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      6. **node_images.php** — `Page` — `ajax/networks/node_images.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      7. **olt_delete.php** — `Page` — `ajax/networks/olt_delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      8. **olt_poll.php** — `Page` — `ajax/networks/olt_poll.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      9. **olt_poll_all.php** — `Page` — `ajax/networks/olt_poll_all.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      10. **olt_save.php** — `Page` — `ajax/networks/olt_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      11. **onu_authorize.php** — `Page` — `ajax/networks/onu_authorize.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      12. **onu_config_push.php** — `Page` — `ajax/networks/onu_config_push.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      13. **onu_live_fetch.php** — `Page` — `ajax/networks/onu_live_fetch.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      14. **ppp_profile_delete.php** — `Page` — `ajax/networks/ppp_profile_delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      15. **ppp_profile_save.php** — `Page` — `ajax/networks/ppp_profile_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      16. **save.php** — `Page` — `ajax/networks/save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      17. **save_nas.php** — `Page` — `ajax/networks/save_nas.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      18. **search_nodes.php** — `Page` — `ajax/networks/search_nodes.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      19. **tag_onu.php** — `Page` — `ajax/networks/tag_onu.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      20. **unauthorized_onu_remove.php** — `Page` — `ajax/networks/unauthorized_onu_remove.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      21. **unauthorized_onu_tag.php** — `Page` — `ajax/networks/unauthorized_onu_tag.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      22. **vlan_delete.php** — `Page` — `ajax/networks/vlan_delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      23. **vlan_save.php** — `Page` — `ajax/networks/vlan_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      24. **zone_delete.php** — `Page` — `ajax/networks/zone_delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      25. **zone_save.php** — `Page` — `ajax/networks/zone_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   12. **ajax/roles/** — `Section` — `ajax/roles/`
      2 AJAX endpoint(s).
      1. **delete.php** — `Page` — `ajax/roles/delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **save.php** — `Page` — `ajax/roles/save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   13. **ajax/sms-gateway/** — `Section` — `ajax/sms-gateway/`
      4 AJAX endpoint(s).
      1. **config_save.php** — `Page` — `ajax/sms-gateway/config_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **send.php** — `Page` — `ajax/sms-gateway/send.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      3. **template_delete.php** — `Page` — `ajax/sms-gateway/template_delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      4. **template_save.php** — `Page` — `ajax/sms-gateway/template_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   14. **ajax/subscriber-portal/** — `Section` — `ajax/subscriber-portal/`
      1 AJAX endpoint(s).
      1. **add_account.php** — `Page` — `ajax/subscriber-portal/add_account.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   15. **ajax/subscribers/** — `Section` — `ajax/subscribers/`
      9 AJAX endpoint(s).
      1. **delete.php** — `Page` — `ajax/subscribers/delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **execute_ppp.php** — `Page` — `ajax/subscribers/execute_ppp.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      3. **nas_profiles.php** — `Page` — `ajax/subscribers/nas_profiles.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      4. **plan_attributes.php** — `Page` — `ajax/subscribers/plan_attributes.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      5. **quick_update.php** — `Page` — `ajax/subscribers/quick_update.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      6. **radius_push.php** — `Page` — `ajax/subscribers/radius_push.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      7. **save.php** — `Page` — `ajax/subscribers/save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      8. **save_profile.php** — `Page` — `ajax/subscribers/save_profile.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      9. **search.php** — `Page` — `ajax/subscribers/search.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   16. **ajax/teams/** — `Section` — `ajax/teams/`
      3 AJAX endpoint(s).
      1. **delete.php** — `Page` — `ajax/teams/delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **save.php** — `Page` — `ajax/teams/save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      3. **toggle.php** — `Page` — `ajax/teams/toggle.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   17. **ajax/technician/** — `Section` — `ajax/technician/`
      15 AJAX endpoint(s).
      1. **composition_save.php** — `Page` — `ajax/technician/composition_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **document_image.php** — `Page` — `ajax/technician/document_image.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      3. **location_update.php** — `Page` — `ajax/technician/location_update.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      4. **node_images.php** — `Page` — `ajax/technician/node_images.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      5. **node_save.php** — `Page` — `ajax/technician/node_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      6. **payment_proofs.php** — `Page` — `ajax/technician/payment_proofs.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      7. **payment_save.php** — `Page` — `ajax/technician/payment_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      8. **payment_subscriber_search.php** — `Page` — `ajax/technician/payment_subscriber_search.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      9. **roster_save.php** — `Page` — `ajax/technician/roster_save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      10. **ticket_account_lookup.php** — `Page` — `ajax/technician/ticket_account_lookup.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      11. **ticket_download.php** — `Page` — `ajax/technician/ticket_download.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      12. **ticket_health.php** — `Page` — `ajax/technician/ticket_health.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      13. **ticket_process.php** — `Page` — `ajax/technician/ticket_process.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      14. **ticket_subscriber_search.php** — `Page` — `ajax/technician/ticket_subscriber_search.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      15. **ticket_tag_subscriber.php** — `Page` — `ajax/technician/ticket_tag_subscriber.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   18. **ajax/tickets/** — `Section` — `ajax/tickets/`
      7 AJAX endpoint(s).
      1. **close.php** — `Page` — `ajax/tickets/close.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **delete.php** — `Page` — `ajax/tickets/delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      3. **process.php** — `Page` — `ajax/tickets/process.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      4. **save.php** — `Page` — `ajax/tickets/save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      5. **subscriber_health.php** — `Page` — `ajax/tickets/subscriber_health.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      6. **team_location.php** — `Page` — `ajax/tickets/team_location.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      7. **technician_location.php** — `Page` — `ajax/tickets/technician_location.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
   19. **ajax/users/** — `Section` — `ajax/users/`
      3 AJAX endpoint(s).
      1. **delete.php** — `Page` — `ajax/users/delete.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      2. **employee_search.php** — `Page` — `ajax/users/employee_search.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
      3. **save.php** — `Page` — `ajax/users/save.php`
         AJAX endpoint; mutating requests require permission check and CSRF.
14. **Helpers & Configuration** — `Area` — `helpers/`
   Shared libraries and configuration loaded by the PHP app.
   1. **audit** — `Other` — `helpers/audit.php`
      Shared helper; no direct UI route.
   2. **auth** — `Other` — `helpers/auth.php`
      Shared helper; no direct UI route.
   3. **company** — `Other` — `helpers/company.php`
      Shared helper; no direct UI route.
   4. **cron_jobs** — `Other` — `helpers/cron_jobs.php`
      Shared helper; no direct UI route.
   5. **csrf** — `Other` — `helpers/csrf.php`
      Shared helper; no direct UI route.
   6. **database_backup** — `Other` — `helpers/database_backup.php`
      Shared helper; no direct UI route.
   7. **db_helper** — `Other` — `helpers/db_helper.php`
      Shared helper; no direct UI route.
   8. **email_gateway** — `Other` — `helpers/email_gateway.php`
      Shared helper; no direct UI route.
   9. **env** — `Other` — `helpers/env.php`
      Shared helper; no direct UI route.
   10. **freeradius** — `Other` — `helpers/freeradius.php`
      Shared helper; no direct UI route.
   11. **ip_configuration** — `Other` — `helpers/ip_configuration.php`
      Shared helper; no direct UI route.
   12. **message_queue** — `Other` — `helpers/message_queue.php`
      Shared helper; no direct UI route.
   13. **mikrotik** — `Other` — `helpers/mikrotik.php`
      Shared helper; no direct UI route.
   14. **olt** — `Other` — `helpers/olt.php`
      Shared helper; no direct UI route.
   15. **onu_alert** — `Other` — `helpers/onu_alert.php`
      Shared helper; no direct UI route.
   16. **onu_config** — `Other` — `helpers/onu_config.php`
      Shared helper; no direct UI route.
   17. **payments** — `Other` — `helpers/payments.php`
      Shared helper; no direct UI route.
   18. **permissions** — `Other` — `helpers/permissions.php`
      Shared helper; no direct UI route.
   19. **ping_monitor** — `Other` — `helpers/ping_monitor.php`
      Shared helper; no direct UI route.
   20. **subscriber_portal** — `Other` — `helpers/subscriber_portal.php`
      Shared helper; no direct UI route.
   21. **subscribers** — `Other` — `helpers/subscribers.php`
      Shared helper; no direct UI route.
   22. **sms_gateway** — `Other` — `helpers/sms_gateway.php`
      Shared helper; no direct UI route.
   23. **soa_pdf** — `Other` — `helpers/soa_pdf.php`
      Shared helper; no direct UI route.
   24. **technician** — `Other` — `helpers/technician.php`
      Shared helper; no direct UI route.
   25. **teams** — `Other` — `helpers/teams.php`
      Shared helper; no direct UI route.
   26. **validation** — `Other` — `helpers/validation.php`
      Shared helper; no direct UI route.
   27. **PhpTelnet** — `Other` — `helpers/vendor/PhpTelnet.php`
      Shared helper; no direct UI route.
   28. **config.php** — `Other` — `config/config.php`
      Application configuration / database factory.
   29. **database.php** — `Other` — `config/database.php`
      Application configuration / database factory.
15. **Scheduled Jobs** — `Area` — `cron/`
   CLI jobs run by cron/scheduler.php or the OS scheduler.
   1. **expire_suspender.php** — `Other` — `cron/expire_suspender.php`
      Scheduled job.
   2. **gps_sync.php** — `Other` — `cron/gps_sync.php`
      Scheduled job.
   3. **olt_onu_status.php** — `Other` — `cron/olt_onu_status.php`
      Scheduled job.
   4. **olt_poll.php** — `Other` — `cron/olt_poll.php`
      Scheduled job.
   5. **ping_monitor.php** — `Other` — `cron/ping_monitor.php`
      Scheduled job.
   6. **process_queue.php** — `Other` — `cron/process_queue.php`
      Scheduled job.
   7. **reminders.php** — `Other` — `cron/reminders.php`
      Scheduled job.
   8. **scheduler.php** — `Other` — `cron/scheduler.php`
      Scheduled job.
   9. **soa_cleanup.php** — `Other` — `cron/soa_cleanup.php`
      Scheduled job.
   10. **generate_pwa_icons.php** — `Other` — `scripts/generate_pwa_icons.php`
      Maintenance/utility script.
   11. **olt_poller.php** — `Other` — `scripts/olt_poller.php`
      Maintenance/utility script.
16. **Database Tables** — `Area` — `database/migrations/`
   Tables created by append-only migrations.
   1. **Identity & Access** — `Section` — `database/migrations/`
      5 table(s).
      1. **users** — `Other` — `database/migrations/`
         Table mapped from migration history.
      2. **branches** — `Other` — `database/migrations/`
         Table mapped from migration history.
      3. **employees** — `Other` — `database/migrations/`
         Table mapped from migration history.
      4. **roles** — `Other` — `database/migrations/`
         Table mapped from migration history.
      5. **role_permissions** — `Other` — `database/migrations/`
         Table mapped from migration history.
   2. **Network & ONU** — `Section` — `database/migrations/`
      15 table(s).
      1. **nodes** — `Other` — `database/migrations/`
         Table mapped from migration history.
      2. **olt_devices** — `Other` — `database/migrations/`
         Table mapped from migration history.
      3. **zones** — `Other` — `database/migrations/`
         Table mapped from migration history.
      4. **vlans** — `Other` — `database/migrations/`
         Table mapped from migration history.
      5. **nas** — `Other` — `database/migrations/`
         Table mapped from migration history.
      6. **nas_ppp_profiles** — `Other` — `database/migrations/`
         Table mapped from migration history.
      7. **subscriber_onu** — `Other` — `database/migrations/`
         Table mapped from migration history.
      8. **onu_link_status** — `Other` — `database/migrations/`
         Table mapped from migration history.
      9. **onu_config** — `Other` — `database/migrations/`
         Table mapped from migration history.
      10. **onu_service_ports** — `Other` — `database/migrations/`
         Table mapped from migration history.
      11. **onu_ethernet_ports** — `Other` — `database/migrations/`
         Table mapped from migration history.
      12. **onu_wifi_ssids** — `Other` — `database/migrations/`
         Table mapped from migration history.
      13. **node_images** — `Other` — `database/migrations/`
         Table mapped from migration history.
      14. **ip_configurations** — `Other` — `database/migrations/`
         Table mapped from migration history.
      15. **ip_configuration_notes** — `Other` — `database/migrations/`
         Table mapped from migration history.
   3. **Subscribers & CRM** — `Section` — `database/migrations/`
      10 table(s).
      1. **internet_plans** — `Other` — `database/migrations/`
         Table mapped from migration history.
      2. **subscribers** — `Other` — `database/migrations/`
         Table mapped from migration history.
      3. **subscriber_reply** — `Other` — `database/migrations/`
         Table mapped from migration history.
      4. **subscriber_check** — `Other` — `database/migrations/`
         Table mapped from migration history.
      5. **internet_plan_reply** — `Other` — `database/migrations/`
         Table mapped from migration history.
      6. **internet_plan_check** — `Other` — `database/migrations/`
         Table mapped from migration history.
      7. **subscriber_documents** — `Other` — `database/migrations/`
         Table mapped from migration history.
      8. **retention_interactions** — `Other` — `database/migrations/`
         Table mapped from migration history.
      9. **subscriber_portal_users** — `Other` — `database/migrations/`
         Table mapped from migration history.
      10. **subscriber_portal_accounts** — `Other` — `database/migrations/`
         Table mapped from migration history.
   4. **Tickets & Teams** — `Section` — `database/migrations/`
      12 table(s).
      1. **tickets** — `Other` — `database/migrations/`
         Table mapped from migration history.
      2. **ticket_subscribers** — `Other` — `database/migrations/`
         Table mapped from migration history.
      3. **ticket_images** — `Other` — `database/migrations/`
         Table mapped from migration history.
      4. **ticket_qos_images** — `Other` — `database/migrations/`
         Table mapped from migration history.
      5. **teams** — `Other` — `database/migrations/`
         Table mapped from migration history.
      6. **team_members** — `Other` — `database/migrations/`
         Table mapped from migration history.
      7. **team_rosters** — `Other` — `database/migrations/`
         Table mapped from migration history.
      8. **team_compositions** — `Other` — `database/migrations/`
         Table mapped from migration history.
      9. **technicians** — `Other` — `database/migrations/`
         Table mapped from migration history.
      10. **technician_locations** — `Other` — `database/migrations/`
         Table mapped from migration history.
      11. **team** — `Other` — `database/migrations/`
         Table mapped from migration history.
      12. **team_composition** — `Other` — `database/migrations/`
         Table mapped from migration history.
   5. **Finance & Payments** — `Section` — `database/migrations/`
      6 table(s).
      1. **technician_payments** — `Other` — `database/migrations/`
         Table mapped from migration history.
      2. **technician_payment_proofs** — `Other` — `database/migrations/`
         Table mapped from migration history.
      3. **office_payments** — `Other` — `database/migrations/`
         Table mapped from migration history.
      4. **transactions** — `Other` — `database/migrations/`
         Table mapped from migration history.
      5. **transaction_mode_information** — `Other` — `database/migrations/`
         Table mapped from migration history.
      6. **transaction_proof** — `Other` — `database/migrations/`
         Table mapped from migration history.
   6. **Messaging & Notifications** — `Section` — `database/migrations/`
      9 table(s).
      1. **sms_gateway_config** — `Other` — `database/migrations/`
         Table mapped from migration history.
      2. **sms_logs** — `Other` — `database/migrations/`
         Table mapped from migration history.
      3. **sms_templates** — `Other` — `database/migrations/`
         Table mapped from migration history.
      4. **sms_blasts** — `Other` — `database/migrations/`
         Table mapped from migration history.
      5. **email_gateway_config** — `Other` — `database/migrations/`
         Table mapped from migration history.
      6. **email_logs** — `Other` — `database/migrations/`
         Table mapped from migration history.
      7. **message_queue** — `Other` — `database/migrations/`
         Table mapped from migration history.
      8. **onu_alerts** — `Other` — `database/migrations/`
         Table mapped from migration history.
      9. **onu_alert_config** — `Other` — `database/migrations/`
         Table mapped from migration history.
   7. **System & Audit** — `Section` — `database/migrations/`
      6 table(s).
      1. **audit_logs** — `Other` — `database/migrations/`
         Table mapped from migration history.
      2. **cron_jobs** — `Other` — `database/migrations/`
         Table mapped from migration history.
      3. **cron_job_runs** — `Other` — `database/migrations/`
         Table mapped from migration history.
      4. **ping_targets** — `Other` — `database/migrations/`
         Table mapped from migration history.
      5. **db_backups** — `Other` — `database/migrations/`
         Table mapped from migration history.
      6. **company_info** — `Other` — `database/migrations/`
         Table mapped from migration history.
   8. **FreeRADIUS** — `Section` — `database/migrations/`
      10 table(s).
      1. **radacct** — `Other` — `database/migrations/`
         Table mapped from migration history.
      2. **radcheck** — `Other` — `database/migrations/`
         Table mapped from migration history.
      3. **radgroupcheck** — `Other` — `database/migrations/`
         Table mapped from migration history.
      4. **radgroupreply** — `Other` — `database/migrations/`
         Table mapped from migration history.
      5. **radreply** — `Other` — `database/migrations/`
         Table mapped from migration history.
      6. **radusergroup** — `Other` — `database/migrations/`
         Table mapped from migration history.
      7. **radpostauth** — `Other` — `database/migrations/`
         Table mapped from migration history.
      8. **radgroupmember** — `Other` — `database/migrations/`
         Table mapped from migration history.
      9. **radippool** — `Other` — `database/migrations/`
         Table mapped from migration history.
      10. **nasreload** — `Other` — `database/migrations/`
         Table mapped from migration history.

## Features and change logs

### Main

| # | Type | Title | Status | Source table | Columns | Linked module |
|---|------|-------|--------|--------------|---------|---------------|
| 1 | Change Log | Implemented: Hide four sidebar menu entries | Done | — | — | CRM |

- **Implemented: Hide four sidebar menu entries**: Recorded: 2026-11-29T14:30:46+08:00

Implementation summary: Removed Main Monitoring, High Readings, Unauthorized ONU, and CRM LOS Subscribers from the sidebar after a reference audit. Page files were retained; unused badge queries and markup were removed; module map builder, seed, live map and report were reconciled.
Files changed: templates/partials/sidebar.php, scripts/build_full_module_map.py, module_map_app/model.py, module_map/module_map.json, module_map/noxradius-module-map.md, tests/test_hidden_sidebar_menus_20261129_142258.php
Migration / schema change: none
Tests performed: php -l templates/partials/sidebar.php; php tests/test_hidden_sidebar_menus_20261129_142258.php; php tests/test_menu_order_20261129_122025.php; python -m unittest discover -s tests -p test_*.py; python -m module_map_app validate
Documentation: docs/prompts/raw/2026-11-29_142258_hide-sidebar-menus.md, docs/prompts/2026-11-29_142258_hide-sidebar-menus.md, docs/walkthroughs/2026-11-29_142258_hide-sidebar-menus.md, docs/feature/changelog/navigation/change_log_2026-11-29_142258.md, docs/changes/2026-11-29_142258_hide-sidebar-menus.md, docs/history/2026-11-29_142258_hide-sidebar-menus.md

Audit: recorded by the Module Mapper implementation workflow.
| 2 | Feature | Hide four sidebar menu entries after reference audit | Done | — | — | CRM |

- **Hide four sidebar menu entries after reference audit**: Original requirement:
please remove or hide the Monitoring. High Readings and Unauthorized ONU, please check first before removing it if its unsuded. and also remove the LOS Subscriber under the CRM. before changing or removing trhe menu, check if is unused or if it unreference from other pages.

Audit: Monitoring and Unauthorized ONU pages have inbound app links; High Readings and LOS Subscribers have no inbound app links beyond the sidebar. Decision: remove the four menu entries and retain all page files.

---
IMPLEMENTATION RESULT

Recorded: 2026-11-29T14:30:46+08:00

Implementation summary: Removed Main Monitoring, High Readings, Unauthorized ONU, and CRM LOS Subscribers from the sidebar after a reference audit. Page files were retained; unused badge queries and markup were removed; module map builder, seed, live map and report were reconciled.
Files changed: templates/partials/sidebar.php, scripts/build_full_module_map.py, module_map_app/model.py, module_map/module_map.json, module_map/noxradius-module-map.md, tests/test_hidden_sidebar_menus_20261129_142258.php
Migration / schema change: none
Tests performed: php -l templates/partials/sidebar.php; php tests/test_hidden_sidebar_menus_20261129_142258.php; php tests/test_menu_order_20261129_122025.php; python -m unittest discover -s tests -p test_*.py; python -m module_map_app validate
Documentation: docs/prompts/raw/2026-11-29_142258_hide-sidebar-menus.md, docs/prompts/2026-11-29_142258_hide-sidebar-menus.md, docs/walkthroughs/2026-11-29_142258_hide-sidebar-menus.md, docs/feature/changelog/navigation/change_log_2026-11-29_142258.md, docs/changes/2026-11-29_142258_hide-sidebar-menus.md, docs/history/2026-11-29_142258_hide-sidebar-menus.md

Audit: recorded by the Module Mapper implementation workflow.
| 3 | Idea | Verify pages with no sidebar link | Planned | — | — | — |

- **Verify pages with no sidebar link**: Unlinked pages found: pages/masterfile/index.php, pages/networks/vlans.php, pages/networks/ip-pool.php, pages/teams/leader-dashboard.php, pages/finance/payment-proofs.php and pages/finance/soa.php. Decide whether to expose, redirect or  retire them. Do not delete code without user approval.

### Application Entry Points

| # | Type | Title | Status | Source table | Columns | Linked module |
|---|------|-------|--------|--------------|---------|---------------|
| 1 | Change Log | Mapped the entire NoxRadius repository | Done | — | — | — |

- **Mapped the entire NoxRadius repository**: Generated from a full inventory of templates/partials/sidebar.php, all pages/**/*.php, ajax/**/*.php, helpers, config, cron, scripts and all CREATE TABLE statements in database/migrations/. UI menus, auxiliary pages, portals, endpoints and tables are now represented as modules. No NoxRadius source, migration or database record was changed.

### Networks / Unauthorized ONU Detail (aux)

| # | Type | Title | Status | Source table | Columns | Linked module |
|---|------|-------|--------|--------------|---------|---------------|
| 1 | Change Log | Implemented: List-page tag modal NAP fields | Done | subscribers | node_id, port_number | unauthorized_onu_tag.php |

- **Implemented: List-page tag modal NAP fields**: Recorded: 2026-11-29T14:16:14+08:00

Implementation summary: Follow-up: added the same required NAP box and NAP port fields to the Unauthorized ONU list tag modal so both callers of the shared tag endpoint supply the required values.
Files changed: pages/networks/unauthorized-onu.php, tests/test_unauthorized_onu_nap_fields_20261129_140826.php
Migration / schema change: none
Tests performed: php-back.exe -l pages/networks/unauthorized-onu.php; php-back.exe tests/test_unauthorized_onu_nap_fields_20261129_140826.php
Documentation: docs/walkthroughs/2026-11-29_141548_unauthorized-onu-list-tag-nap-fields.md, docs/changes/2026-11-29_141548_unauthorized-onu-list-tag-nap-fields.md, docs/history/2026-11-29_141548_unauthorized-onu-list-tag-nap-fields.md

Audit: recorded by the Module Mapper implementation workflow.
| 2 | Change Log | Implemented: NAP box and port on Unauthorized ONU | Done | subscribers | node_id, port_number | unauthorized_onu_tag.php |

- **Implemented: NAP box and port on Unauthorized ONU**: Recorded: 2026-11-29T14:14:34+08:00

Implementation summary: Added required NAP box and NAP port fields to the Unauthorized ONU tag form. Values are validated server-side, saved to subscribers.node_id and port_number, included in the audit record, and displayed in ONU Details and Quick Info. No migration.
Files changed: pages/networks/unauthorized-onu-view.php, ajax/networks/unauthorized_onu_tag.php, tests/test_unauthorized_onu_nap_fields_20261129_140826.php
Migration / schema change: none
Tests performed: php-back.exe -l pages/networks/unauthorized-onu-view.php; php-back.exe -l ajax/networks/unauthorized_onu_tag.php; php-back.exe tests/test_unauthorized_onu_nap_fields_20261129_140826.php; python -m unittest discover -s tests -p test_*.py; python -m module_map_app validate; live render with requested URL parameters
Documentation: docs/prompts/raw/2026-11-29_140826_unauthorized-onu-nap-fields.md, docs/prompts/2026-11-29_140826_unauthorized-onu-nap-fields.md, docs/walkthroughs/2026-11-29_140826_unauthorized-onu-nap-fields.md, docs/feature/changelog/networks/change_log_2026-11-29_140826.md, docs/changes/2026-11-29_140826_unauthorized-onu-nap-fields.md, docs/history/2026-11-29_140826_unauthorized-onu-nap-fields.md, docs/technical/2026-11-29_140826_unauthorized-onu-nap-fields-usage.md

Audit: recorded by the Module Mapper implementation workflow.
| 3 | Feature | NAP box and port field on unauthorized ONU view | Done | subscribers | node_id, port_number | unauthorized_onu_tag.php |

- **NAP box and port field on unauthorized ONU view**: Original requirement:
https://noxradius.test/pages/networks/unauthorized-onu-view.php?olt_id=1&pon_port=1&onu_index=1&ont_serial=FHTT99D176D0, can you add field, what nap box and what port it is inserted to.

Confirmed: store on subscriber via tag form (no migration); NAP box and port are required.

---
IMPLEMENTATION RESULT

Recorded: 2026-11-29T14:14:34+08:00

Implementation summary: Added required NAP box and NAP port fields to the Unauthorized ONU tag form. Values are validated server-side, saved to subscribers.node_id and port_number, included in the audit record, and displayed in ONU Details and Quick Info. No migration.
Files changed: pages/networks/unauthorized-onu-view.php, ajax/networks/unauthorized_onu_tag.php, tests/test_unauthorized_onu_nap_fields_20261129_140826.php
Migration / schema change: none
Tests performed: php-back.exe -l pages/networks/unauthorized-onu-view.php; php-back.exe -l ajax/networks/unauthorized_onu_tag.php; php-back.exe tests/test_unauthorized_onu_nap_fields_20261129_140826.php; python -m unittest discover -s tests -p test_*.py; python -m module_map_app validate; live render with requested URL parameters
Documentation: docs/prompts/raw/2026-11-29_140826_unauthorized-onu-nap-fields.md, docs/prompts/2026-11-29_140826_unauthorized-onu-nap-fields.md, docs/walkthroughs/2026-11-29_140826_unauthorized-onu-nap-fields.md, docs/feature/changelog/networks/change_log_2026-11-29_140826.md, docs/changes/2026-11-29_140826_unauthorized-onu-nap-fields.md, docs/history/2026-11-29_140826_unauthorized-onu-nap-fields.md, docs/technical/2026-11-29_140826_unauthorized-onu-nap-fields-usage.md

Audit: recorded by the Module Mapper implementation workflow.

---
IMPLEMENTATION RESULT

Recorded: 2026-11-29T14:16:14+08:00

Implementation summary: Follow-up: added the same required NAP box and NAP port fields to the Unauthorized ONU list tag modal so both callers of the shared tag endpoint supply the required values.
Files changed: pages/networks/unauthorized-onu.php, tests/test_unauthorized_onu_nap_fields_20261129_140826.php
Migration / schema change: none
Tests performed: php-back.exe -l pages/networks/unauthorized-onu.php; php-back.exe tests/test_unauthorized_onu_nap_fields_20261129_140826.php
Documentation: docs/walkthroughs/2026-11-29_141548_unauthorized-onu-list-tag-nap-fields.md, docs/changes/2026-11-29_141548_unauthorized-onu-list-tag-nap-fields.md, docs/history/2026-11-29_141548_unauthorized-onu-list-tag-nap-fields.md

Audit: recorded by the Module Mapper implementation workflow.

### CRM / Monitoring / Monitoring

| # | Type | Title | Status | Source table | Columns | Linked module |
|---|------|-------|--------|--------------|---------|---------------|
| 1 | Change Log | Implemented: Subscriber Monitoring | Done | — | Account ID, Radius Status [Online/Offline], Account Name, MAC Address, Serial, ONU Status (this will be based from the polled data from VSOL OLT, [Online/Offline with Cause of Offline either Power Off/Onu Los or Wired Down], Last Deregistered, ONU RX, OLT RX. Action | Monitoring |

- **Implemented: Subscriber Monitoring**: Recorded: 2026-11-29T13:33:25+08:00

Implementation summary: Added a read-only CRM Monitoring page with Authorized and Unauthorized tabs, OLT-side MAC/serial/status/offline cause/disconnect time/ONU RX/OLT RX, and FreeRADIUS session and authentication cross-checks.
Files changed: helpers/monitoring.php, pages/subscribers/monitoring/index.php, pages/subscribers/monitoring/authorized.php, pages/subscribers/monitoring/unauthorized.php, templates/partials/sidebar.php, tests/test_crm_subscriber_monitoring_20261129_132823.php
Migration / schema change: none
Tests performed: php-back.exe -l helpers/monitoring.php pages/subscribers/monitoring/index.php pages/subscribers/monitoring/authorized.php pages/subscribers/monitoring/unauthorized.php; php-back.exe tests/test_crm_subscriber_monitoring_20261129_132823.php; python -m unittest discover -s tests -p test_*.py; python -m module_map_app validate
Documentation: docs/prompts/raw/2026-11-29_132823_crm-subscriber-monitoring.md, docs/prompts/2026-11-29_132823_crm-subscriber-monitoring.md, docs/walkthroughs/2026-11-29_132823_crm-subscriber-monitoring.md, docs/feature/changelog/crm/change_log_2026-11-29_132823.md, docs/changes/2026-11-29_132823_crm-subscriber-monitoring.md, docs/history/2026-11-29_132823_crm-subscriber-monitoring.md, docs/technical/2026-11-29_132823_crm-subscriber-monitoring-usage.md

Audit: recorded by the Module Mapper implementation workflow.
| 2 | Feature | Subscriber Monitoring | Done | — | Account ID, Radius Status [Online/Offline], Account Name, MAC Address, Serial, ONU Status (this will be based from the polled data from VSOL OLT, [Online/Offline with Cause of Offline either Power Off/Onu Los or Wired Down], Last Deregistered, ONU RX, OLT RX. Action | Monitoring |

- **Subscriber Monitoring**: Original requirement:
List all ONU that is polled from OLT.
I want also a tabs for Authorized Onu and Unathorized  Onu.
Under the Authorized Onu. i want a filter for Online/Active Onu, Long Offline, High Reading, LOS Onu/Wired Down.

---
IMPLEMENTATION RESULT

Recorded: 2026-11-29T13:33:25+08:00

Implementation summary: Added a read-only CRM Monitoring page with Authorized and Unauthorized tabs, OLT-side MAC/serial/status/offline cause/disconnect time/ONU RX/OLT RX, and FreeRADIUS session and authentication cross-checks.
Files changed: helpers/monitoring.php, pages/subscribers/monitoring/index.php, pages/subscribers/monitoring/authorized.php, pages/subscribers/monitoring/unauthorized.php, templates/partials/sidebar.php, tests/test_crm_subscriber_monitoring_20261129_132823.php
Migration / schema change: none
Tests performed: php-back.exe -l helpers/monitoring.php pages/subscribers/monitoring/index.php pages/subscribers/monitoring/authorized.php pages/subscribers/monitoring/unauthorized.php; php-back.exe tests/test_crm_subscriber_monitoring_20261129_132823.php; python -m unittest discover -s tests -p test_*.py; python -m module_map_app validate
Documentation: docs/prompts/raw/2026-11-29_132823_crm-subscriber-monitoring.md, docs/prompts/2026-11-29_132823_crm-subscriber-monitoring.md, docs/walkthroughs/2026-11-29_132823_crm-subscriber-monitoring.md, docs/feature/changelog/crm/change_log_2026-11-29_132823.md, docs/changes/2026-11-29_132823_crm-subscriber-monitoring.md, docs/history/2026-11-29_132823_crm-subscriber-monitoring.md, docs/technical/2026-11-29_132823_crm-subscriber-monitoring-usage.md

Audit: recorded by the Module Mapper implementation workflow.

### CRM / Subscribers / Read/Update

| # | Type | Title | Status | Source table | Columns | Linked module |
|---|------|-------|--------|--------------|---------|---------------|
| 1 | Change Log | Mapped existing Read/Update tabs | Done | — | — | — |

- **Mapped existing Read/Update tabs**: Captured the nine existing tabs in pages/subscribers/view.php: Personal, Network, Billing, Monitoring, Auth, Tickets, Documents, Inventory and Audit. Mapping only; no application code changed.

### CRM / Monitoring / Monitoring / Authorized

| # | Type | Title | Status | Source table | Columns | Linked module |
|---|------|-------|--------|--------------|---------|---------------|
| 1 | Change Log | Implemented: OLT and PON Filter | Done | — | — | — |

- **Implemented: OLT and PON Filter**: Recorded: 2026-11-29T13:58:59+08:00

Implementation summary: Added a read-only OLT/PON filter to the CRM Monitoring Authorized tab. Live OLT/PON wins with mapped fallback, invalid values reset to All, PON options depend on the selected OLT, and Authorized stats and badges are scoped to the filter.
Files changed: helpers/monitoring.php, pages/subscribers/monitoring/index.php, tests/test_crm_subscriber_monitoring_20261129_132823.php, tests/test_crm_monitoring_olt_pon_filter_20261129_135606.php
Migration / schema change: none
Tests performed: php-back.exe -l helpers/monitoring.php; php-back.exe -l pages/subscribers/monitoring/index.php; php-back.exe tests/test_crm_monitoring_olt_pon_filter_20261129_135606.php; php-back.exe tests/test_crm_subscriber_monitoring_20261129_132823.php; python -m unittest discover -s tests -p test_*.py; python -m module_map_app validate
Documentation: docs/prompts/raw/2026-11-29_135606_crm-monitoring-olt-pon-filter.md, docs/prompts/2026-11-29_135606_crm-monitoring-olt-pon-filter.md, docs/walkthroughs/2026-11-29_135606_crm-monitoring-olt-pon-filter.md, docs/feature/changelog/crm/change_log_2026-11-29_135606.md, docs/changes/2026-11-29_135606_crm-monitoring-olt-pon-filter.md, docs/history/2026-11-29_135606_crm-monitoring-olt-pon-filter.md, docs/technical/2026-11-29_135606_crm-monitoring-olt-pon-filter-usage.md

Audit: recorded by the Module Mapper implementation workflow.
| 2 | Feature | Filter Onu by OLT and PON | Done | — | — | — |

- **Filter Onu by OLT and PON**: Original requirement:
Add New Filter.
Filter Onu by OLT and PON Number

---
IMPLEMENTATION RESULT

Recorded: 2026-11-29T13:58:59+08:00

Implementation summary: Added a read-only OLT/PON filter to the CRM Monitoring Authorized tab. Live OLT/PON wins with mapped fallback, invalid values reset to All, PON options depend on the selected OLT, and Authorized stats and badges are scoped to the filter.
Files changed: helpers/monitoring.php, pages/subscribers/monitoring/index.php, tests/test_crm_subscriber_monitoring_20261129_132823.php, tests/test_crm_monitoring_olt_pon_filter_20261129_135606.php
Migration / schema change: none
Tests performed: php-back.exe -l helpers/monitoring.php; php-back.exe -l pages/subscribers/monitoring/index.php; php-back.exe tests/test_crm_monitoring_olt_pon_filter_20261129_135606.php; php-back.exe tests/test_crm_subscriber_monitoring_20261129_132823.php; python -m unittest discover -s tests -p test_*.py; python -m module_map_app validate
Documentation: docs/prompts/raw/2026-11-29_135606_crm-monitoring-olt-pon-filter.md, docs/prompts/2026-11-29_135606_crm-monitoring-olt-pon-filter.md, docs/walkthroughs/2026-11-29_135606_crm-monitoring-olt-pon-filter.md, docs/feature/changelog/crm/change_log_2026-11-29_135606.md, docs/changes/2026-11-29_135606_crm-monitoring-olt-pon-filter.md, docs/history/2026-11-29_135606_crm-monitoring-olt-pon-filter.md, docs/technical/2026-11-29_135606_crm-monitoring-olt-pon-filter-usage.md

Audit: recorded by the Module Mapper implementation workflow.

### CRM / Subscribers / Read/Update / New Tab (example: Bla Bla Bla)

| # | Type | Title | Status | Source table | Columns | Linked module |
|---|------|-------|--------|--------------|---------|---------------|
| 1 | Feature | Add a new tab to Subscriber Read/Update | Planned | subscribers | id, first_name, last_name, status | Read/Update |

- **Add a new tab to Subscriber Read/Update**: Add a new tab in pages/subscribers/view.php. Placeholder request: "this tab is bla bla bla". Replace it with the real purpose, fields, actions, permission check and read-only/edit behaviour. Update the tab whitelist, tab button and matching pane together. Any DataTable on the tab must start with a sequential # column.

## Connections

| # | From | Relation | To | Table | Columns | Note |
|---|------|----------|----|-------|---------|------|
| 1 | New Tab (example: Bla Bla Bla) | connected to | Read/Update | subscribers | id, status | Example data source for the planned tab; replace with real fields. |
| 2 | Subscribers | pulls from | subscribers | subscribers | id, first_name, last_name, status, plan_id, zone_id, node_id, pppoe_username, expiration_date | CRM Subscriber list and Read/Update profile. |
| 3 | Subscribers | connected to | nas | nas | id, name, nas_ip | PPPoE / RADIUS NAS selection. |
| 4 | LOS Subscribers (unlinked) | pulls from | subscriber_onu | subscriber_onu | subscriber_id, olt_id, pon_port, onu_index, ont_serial | Maps a LOS-affected ONU back to a subscriber. |
| 5 | LOS Subscribers (unlinked) | connected to | onu_link_status | onu_link_status | olt_id, pon_port, onu_index, state, last_seen | Latest ONU link state. |
| 6 | Live Maps | pulls from | nodes | nodes | id, parent_id, name, latitude, longitude, coverage_m, is_active | Map pins, coverage circles and parent links. |
| 7 | OLT Management | pulls from | olt_devices | olt_devices | id, name, node_id, ip_address | OLT management list. |
| 8 | Nodes | connected to | node_images | node_images | node_id, image_path | Node photo attachments. |
| 9 | List | connected to | tickets | tickets | id, subscriber_id, status, category, assigned_to | Ticket list and detail workflow. |
| 10 | List | pulls from | ticket_subscribers | ticket_subscribers | ticket_id, subscriber_id, health_snapshot | All subscribers affected by a ticket. |
| 11 | Transactions | pulls from | transactions | transactions | id, subscriber_id, plan_id, amount, mode, collector_id | Unified payment ledger. |
| 12 | Field Collections | pulls from | technician_payments | technician_payments | id, subscriber_id, collected_by, amount, remitted_at | Field collections and remittance. |
| 13 | Retention Pipeline | pulls from | retention_interactions | retention_interactions | subscriber_id, channel, notes, created_by | Suspended subscriber touchpoints. |
| 14 | Employee | connected to | employees | employees | id, user_id, branch_id, full_name | Employee records with branch assignment. |
| 15 | Roles | pulls from | role_permissions | role_permissions | role_id, permission | Database-driven permission grants. |
| 16 | SMS Gateway | pulls from | sms_logs | sms_logs | id, recipient, message, status, created_at | SMS delivery history. |
| 17 | Email Gateway | pulls from | email_logs | email_logs | id, recipient, subject, status, created_at | Email delivery history. |
| 18 | CRON Job | writes to | cron_job_runs | cron_job_runs | job_id, status, started_at, finished_at | Cron execution log. |
| 19 | Database Backup | writes to | db_backups | db_backups | id, file_name, size_bytes, status | Backup registry. |
| 20 | Company Information | pulls from | company_info | company_info | company_name, address, contact, logo_path | Company / OR settings. |
| 21 | Audit Log | pulls from | audit_logs | audit_logs | id, user_id, module, action, prev_record, new_record, created_at | Append-only audit trail. |
| 22 | Internal | pulls from | ip_configurations | ip_configurations | id, label, cidr, created_by | Internal IP configuration records. |
| 23 | Health Monitoring | pulls from | onu_alerts | onu_alerts | olt_id, subscriber_id, state, created_at | ONU alert history. |
| 24 | Technician Portal | pulls from | technicians | technicians | employee_id, date, team_id | Technician portal attendance and tracking. |
| 25 | Subscriber Portal | pulls from | subscriber_portal_accounts | subscriber_portal_accounts | portal_user_id, subscriber_id | Subscriber self-service account links. |

---

This map is a planning artifact. It does not modify the NoxRadius database, migrations or application code.
