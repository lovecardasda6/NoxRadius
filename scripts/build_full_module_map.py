"""Build the complete NoxRadius module map from the curated repository inventory.

This is a one-time generator for the standalone Module Mapper. It preserves the
existing CRM starter seed (nodes, entries and links) and appends the remaining
UI, backend, scheduled-job and database-table modules. It is idempotent: running
it again does not duplicate nodes or connections.

Run: python scripts/build_full_module_map.py
"""

from __future__ import annotations

import argparse
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT))

from module_map_app.model import Store, ValidationError  # noqa: E402


def slug(text: str) -> str:
    return "".join(char.lower() if char.isalnum() else "-" for char in text).strip("-")


# These seed nodes already exist and must not be duplicated.
NAV_ALIASES = {
    "subscribers": "n-crm-subscribers",
    "live-maps": "n-crm-livemaps",
}
PAGE_ALIASES = {
    "pages/subscribers/index.php": "n-crm-subscribers",
    "pages/subscribers/add.php": "n-crm-subscribers-add",
    "pages/subscribers/edit.php": "n-crm-subscribers-edit",
    "pages/subscribers/view.php": "n-crm-subscribers-readupdate",
}

SIDEBAR_SECTIONS = [
    ("Main", "area-main", "templates/partials/sidebar.php", "Main operations dashboard, internal IP records and ONU monitoring."),
    ("Masterfile", "area-masterfile", "templates/partials/sidebar.php", "Supplier and items/services master records."),
    ("CRM", "n-crm", "templates/partials/sidebar.php", "Customer relationship modules."),
    ("Finance", "area-finance", "templates/partials/sidebar.php", "Payments, collections and retention."),
    ("Networks", "area-networks", "templates/partials/sidebar.php", "NAS, OLT, zones, nodes, topology and health monitoring."),
    ("Inventory", "area-inventory", "pages/inventory/index.php", "Standalone top-level inventory menu."),
    ("Ticket", "area-ticket", "templates/partials/sidebar.php", "Support ticket workflow and field teams."),
    ("System", "area-system", "templates/partials/sidebar.php", "Administration, gateways, jobs, roles and audit."),
]

SIDEBAR_ITEMS = [
    ("area-main", "internal", "Internal", "pages/main/internal.php", "internal.view", 0),
    ("area-masterfile", "supplier", "Supplier", "pages/suppliers/index.php", "(none declared)", 0),
    ("area-masterfile", "items-services", "Items and Services", "pages/items/index.php", "(none declared)", 1),
    ("n-crm", "subscribers", "Subscribers", "pages/subscribers/index.php", "subscribers.view", 0),
    ("n-crm", "live-maps", "Live Maps", "pages/live-maps/index.php", "(none declared)", 1),
    ("area-finance", "finance-transactions", "Transactions", "pages/finance/transactions.php", "payments.reconcile", 0),
    ("area-finance", "finance-payments", "Field Collections", "pages/finance/field-collections.php", "payments.reconcile", 1),
    ("area-finance", "retention-pipeline", "Retention Pipeline", "pages/finance/retention-pipeline.php", "subscribers.view", 2),
    ("area-networks", "nas", "NAS", "pages/networks/nas.php", "networks.view", 0),
    ("area-networks", "olt-management", "OLT Management", "pages/networks/olt-management.php", "networks.view", 1),
    ("area-networks", "zones", "Zones", "pages/networks/zones.php", "networks.view", 2),
    ("area-networks", "nodes", "Nodes", "pages/networks/nodes.php", "networks.view", 3),
    ("area-networks", "topology-tree", "Topology Tree", "pages/networks/topology-tree.php", "(none declared)", 4),
    ("area-networks", "live-map", "Live Map", "pages/networks/live-map.php", "networks.view", 5),
    ("area-networks", "health-monitoring", "Health Monitoring", "pages/networks/health-monitoring.php", "(none declared)", 6),
    ("area-ticket", "ticket-new", "New", "pages/tickets/new.php", "tickets.create", 0),
    ("area-ticket", "ticket-list", "List", "pages/tickets/index.php", "tickets.view", 1),
    ("area-ticket", "ticket-escalated", "Escalated", "pages/tickets/escalated.php", "tickets.view", 2),
    ("area-ticket", "ticket-qos", "Quality of Service", "pages/tickets/qos.php", "tickets.view", 3),
    ("area-ticket", "team-list", "Team", "pages/teams/index.php", "teams.view", 4),
    ("area-system", "company-info", "Company Information", "pages/company-info/index.php", "email_gateway.manage", 0),
    ("area-system", "sms-gateway", "SMS Gateway", "pages/sms-gateway/index.php", "sms_gateway.view", 1),
    ("area-system", "email-gateway", "Email Gateway", "pages/email-gateway/index.php", "email_gateway.view", 2),
    ("area-system", "cron-jobs", "CRON Job", "pages/cron-jobs/index.php", "cron_jobs.view", 3),
    ("area-system", "database-backup", "Database Backup", "pages/database-backup/index.php", "backups.view", 4),
    ("area-system", "branches", "Branch", "pages/branches/index.php", "branches.view", 5),
    ("area-system", "departments", "Department", "pages/departments/index.php", "(none)", 6),
    ("area-system", "employees", "Employee", "pages/employees/index.php", "employees.view", 7),
    ("area-system", "users", "Users", "pages/users/index.php", "users.view", 8),
    ("area-system", "roles", "Roles", "pages/roles/index.php", "roles.view", 9),
    ("area-system", "reports", "Report Manager", "pages/reports/index.php", "(none)", 10),
    ("area-system", "audit", "Audit Log", "pages/audit/index.php", "audit.view", 11),
]

# Every PHP page file under pages/, mapped to the module that owns it.
# ("aux" entries are reachable through links rather than a sidebar item.)
PAGES = [
    ("area-main", "pages/main/internal.php", "Internal", "nav"),
    ("area-main", "pages/main/monitoring.php", "Monitoring (unlinked)", "aux"),
    ("area-main", "pages/main/ip-config-view.php", "IP Configuration Detail (aux)", "aux"),
    ("area-masterfile", "pages/masterfile/index.php", "Masterfile Placeholder (unreferenced)", "orphan"),
    ("nav-supplier", "pages/suppliers/index.php", "Supplier Index", "nav"),
    ("nav-items-services", "pages/items/index.php", "Items Index", "nav"),
    ("nav-items-services", "pages/items/internet-plan-form.php", "Internet Plan Form (aux)", "aux"),
    ("n-crm", "pages/subscribers/_form.php", "Subscriber Form Partial", "partial"),
    ("n-crm", "pages/networks/los-subscribers.php", "LOS Subscribers (unlinked)", "orphan"),
    ("n-crm-livemaps", "pages/live-maps/index.php", "Live Maps Index", "nav"),
    ("area-finance", "pages/finance/transactions.php", "Transactions", "nav"),
    ("area-finance", "pages/finance/field-collections.php", "Field Collections", "nav"),
    ("area-finance", "pages/finance/retention-pipeline.php", "Retention Pipeline", "nav"),
    ("area-finance", "pages/finance/field-collection-detail.php", "Field Collection Detail (aux)", "aux"),
    ("area-finance", "pages/finance/soa.php", "Statement of Account (aux)", "aux"),
    ("area-finance", "pages/finance/payment-proofs.php", "Payment Proofs (unlinked)", "orphan"),
    ("area-networks", "pages/networks/high-readings.php", "High Readings (unlinked)", "orphan"),
    ("area-networks", "pages/networks/unauthorized-onu.php", "Unauthorized ONU (unlinked)", "aux"),
    ("area-networks", "pages/networks/unauthorized-onu-view.php", "Unauthorized ONU Detail (aux)", "aux"),
    ("area-networks", "pages/networks/nas.php", "NAS", "nav"),
    ("area-networks", "pages/networks/nas-view.php", "NAS Detail (aux)", "aux"),
    ("area-networks", "pages/networks/olt-management.php", "OLT Management", "nav"),
    ("area-networks", "pages/networks/zones.php", "Zones", "nav"),
    ("area-networks", "pages/networks/nodes.php", "Nodes", "nav"),
    ("area-networks", "pages/networks/node-view.php", "Node Detail (aux)", "aux"),
    ("area-networks", "pages/networks/topology-tree.php", "Topology Tree", "nav"),
    ("area-networks", "pages/networks/live-map.php", "Live Map", "nav"),
    ("area-networks", "pages/networks/health-monitoring.php", "Health Monitoring", "nav"),
    ("area-networks", "pages/networks/onu-info.php", "ONU Info (aux from Monitoring)", "aux"),
    ("area-networks", "pages/networks/waiting-auth.php", "Waiting Authorization (aux)", "aux"),
    ("area-networks", "pages/networks/onu-authorize.php", "ONU Authorize (aux)", "aux"),
    ("area-networks", "pages/networks/vlans.php", "VLANs (unlinked)", "orphan"),
    ("area-networks", "pages/networks/ip-pool.php", "IP Pool Placeholder (unreferenced)", "orphan"),
    ("area-inventory", "pages/inventory/index.php", "Inventory Index", "nav"),
    ("area-ticket", "pages/tickets/new.php", "New Ticket", "nav"),
    ("area-ticket", "pages/tickets/index.php", "Ticket List", "nav"),
    ("area-ticket", "pages/tickets/view.php", "Ticket Detail (aux)", "aux"),
    ("area-ticket", "pages/tickets/escalated.php", "Escalated Tickets", "nav"),
    ("area-ticket", "pages/tickets/qos.php", "Quality of Service", "nav"),
    ("area-ticket", "pages/teams/index.php", "Team List", "nav"),
    ("area-ticket", "pages/teams/technician-dashboard.php", "Technician Dashboard (role home)", "nav"),
    ("area-ticket", "pages/teams/leader-dashboard.php", "Team Leader Dashboard (unlinked)", "orphan"),
    ("area-system", "pages/company-info/index.php", "Company Information", "nav"),
    ("area-system", "pages/sms-gateway/index.php", "SMS Gateway", "nav"),
    ("area-system", "pages/email-gateway/index.php", "Email Gateway", "nav"),
    ("area-system", "pages/cron-jobs/index.php", "CRON Jobs", "nav"),
    ("area-system", "pages/database-backup/index.php", "Database Backup", "nav"),
    ("area-system", "pages/branches/index.php", "Branch", "nav"),
    ("area-system", "pages/departments/index.php", "Department", "nav"),
    ("area-system", "pages/employees/index.php", "Employee", "nav"),
    ("area-system", "pages/users/index.php", "Users", "nav"),
    ("area-system", "pages/roles/index.php", "Roles", "nav"),
    ("area-system", "pages/reports/index.php", "Report Manager", "nav"),
    ("area-system", "pages/audit/index.php", "Audit Log", "nav"),
]

PORTAL_PAGES = [
    ("area-tech-portal", "pages/technician/dashboard.php", "Technician Dashboard", "sub-nav"),
    ("area-tech-portal", "pages/technician/tickets.php", "Technician Tickets", "sub-nav"),
    ("area-tech-portal", "pages/technician/live-maps.php", "Technician Live Maps", "sub-nav"),
    ("area-tech-portal", "pages/technician/nodes.php", "Technician Nodes", "sub-nav"),
    ("area-tech-portal", "pages/technician/billing.php", "Technician Billing", "sub-nav"),
    ("area-tech-portal", "pages/technician/ticket.php", "Ticket Workspace", "aux"),
    ("area-tech-portal", "pages/technician/ticket-install.php", "Install Ticket", "aux"),
    ("area-tech-portal", "pages/technician/ticket-internal.php", "Internal Ticket", "aux"),
    ("area-tech-portal", "pages/technician/ticket-repair.php", "Repair Ticket", "aux"),
    ("area-tech-portal", "pages/technician/index.php", "Portal Entry", "auth"),
    ("area-tech-portal", "pages/technician/login.php", "Portal Login", "auth"),
    ("area-tech-portal", "pages/technician/logout.php", "Portal Logout", "auth"),
    ("area-tech-portal", "pages/technician/_sidebar.php", "Portal Sidebar Partial", "partial"),
    ("area-tech-portal", "pages/technician/_topbar.php", "Portal Topbar Partial", "partial"),
    ("area-tech-portal", "pages/technician/_ticket_affected_table.php", "Ticket Affected Table Partial", "partial"),
    ("area-tech-portal", "pages/technician/_ticket_page_end.php", "Ticket Page End Partial", "partial"),
    ("area-tech-portal", "pages/technician/_ticket_page_start.php", "Ticket Page Start Partial", "partial"),
    ("area-tech-portal", "pages/technician/_ticket_process_form.php", "Ticket Process Form Partial", "partial"),
    ("area-tech-portal", "pages/technician/_ticket_setup.php", "Ticket Setup Partial", "partial"),
    ("area-tech-portal", "pages/technician/_ticket_status_cards.php", "Ticket Status Cards Partial", "partial"),
    ("area-sub-portal", "pages/subscriber-portal/index.php", "My Accounts", "sub-nav"),
    ("area-sub-portal", "pages/subscriber-portal/account.php", "Account Detail", "aux"),
    ("area-sub-portal", "pages/subscriber-portal/login.php", "Portal Login", "auth"),
    ("area-sub-portal", "pages/subscriber-portal/register.php", "Portal Register", "auth"),
    ("area-sub-portal", "pages/subscriber-portal/logout.php", "Portal Logout", "auth"),
    ("area-sub-portal", "pages/subscriber-portal/_sidebar.php", "Portal Sidebar Partial", "partial"),
    ("area-sub-portal", "pages/subscriber-portal/_topbar.php", "Portal Topbar Partial", "partial"),
]

ROOT_ENTRY_POINTS = [
    ("index.php", "Login / entry redirect"),
    ("login.php", "Authentication"),
    ("logout.php", "Session termination"),
    ("dashboard.php", "Main dashboard"),
    ("bootstrap.php", "Shared bootstrap"),
    ("setup.php", "Installation wizard"),
    ("migration.php", "Migration runner"),
    ("seeder.php", "Seed runner"),
]

AJAX_FOLDERS = [
    ("branches", ["delete", "save"]),
    ("company-info", ["config_save"]),
    ("cron-jobs", ["delete", "olt_poll_config_save", "onu_alert_config_save", "onu_alert_resolve", "ping_check", "ping_delete", "ping_save", "run", "save"]),
    ("database-backup", ["create", "delete", "download"]),
    ("email-gateway", ["config_save", "send_test"]),
    ("employees", ["delete", "save"]),
    ("finance", ["office_payment_save", "or_config_save", "payment_proofs", "payment_remit", "prepaid_payment_save", "retention_interaction_save", "retention_interactions_list", "send_soa", "send_soa_payment", "subscriber_search"]),
    ("internal", ["ip_config_delete", "ip_config_note_delete", "ip_config_note_move", "ip_config_note_save", "ip_config_save"]),
    ("items", ["plan_delete", "plan_save"]),
    ("message-queue", ["process"]),
    ("networks", ["delete", "delete_nas", "node_approve", "node_image_delete", "node_image_upload", "node_images", "olt_delete", "olt_poll", "olt_poll_all", "olt_save", "onu_authorize", "onu_config_push", "onu_live_fetch", "ppp_profile_delete", "ppp_profile_save", "save", "save_nas", "search_nodes", "tag_onu", "unauthorized_onu_remove", "unauthorized_onu_tag", "vlan_delete", "vlan_save", "zone_delete", "zone_save"]),
    ("roles", ["delete", "save"]),
    ("sms-gateway", ["config_save", "send", "template_delete", "template_save"]),
    ("subscriber-portal", ["add_account"]),
    ("subscribers", ["delete", "execute_ppp", "nas_profiles", "plan_attributes", "quick_update", "radius_push", "save", "save_profile", "search"]),
    ("teams", ["delete", "save", "toggle"]),
    ("technician", ["composition_save", "document_image", "location_update", "node_images", "node_save", "payment_proofs", "payment_save", "payment_subscriber_search", "roster_save", "ticket_account_lookup", "ticket_download", "ticket_health", "ticket_process", "ticket_subscriber_search", "ticket_tag_subscriber"]),
    ("tickets", ["close", "delete", "process", "save", "subscriber_health", "team_location", "technician_location"]),
    ("users", ["delete", "employee_search", "save"]),
]

HELPERS = [
    "audit", "auth", "company", "cron_jobs", "csrf", "database_backup", "db_helper",
    "email_gateway", "env", "freeradius", "ip_configuration", "message_queue", "mikrotik",
    "olt", "onu_alert", "onu_config", "payments", "permissions", "ping_monitor",
    "subscriber_portal", "subscribers", "sms_gateway", "soa_pdf", "technician", "teams",
    "validation", "vendor/PhpTelnet",
]

CRON_FILES = [
    "expire_suspender", "gps_sync", "olt_onu_status", "olt_poll", "ping_monitor",
    "process_queue", "reminders", "scheduler", "soa_cleanup",
]

SCRIPT_FILES = ["generate_pwa_icons", "olt_poller"]

DB_DOMAINS = [
    ("db-identity", "Identity & Access", ["users", "branches", "employees", "roles", "role_permissions"]),
    ("db-network", "Network & ONU", ["nodes", "olt_devices", "zones", "vlans", "nas", "nas_ppp_profiles", "subscriber_onu", "onu_link_status", "onu_config", "onu_service_ports", "onu_ethernet_ports", "onu_wifi_ssids", "node_images", "ip_configurations", "ip_configuration_notes"]),
    ("db-crm", "Subscribers & CRM", ["internet_plans", "subscribers", "subscriber_reply", "subscriber_check", "internet_plan_reply", "internet_plan_check", "subscriber_documents", "retention_interactions", "subscriber_portal_users", "subscriber_portal_accounts"]),
    ("db-tickets", "Tickets & Teams", ["tickets", "ticket_subscribers", "ticket_images", "ticket_qos_images", "teams", "team_members", "team_rosters", "team_compositions", "technicians", "technician_locations", "team", "team_composition"]),
    ("db-finance", "Finance & Payments", ["technician_payments", "technician_payment_proofs", "office_payments", "transactions", "transaction_mode_information", "transaction_proof"]),
    ("db-messaging", "Messaging & Notifications", ["sms_gateway_config", "sms_logs", "sms_templates", "sms_blasts", "email_gateway_config", "email_logs", "message_queue", "onu_alerts", "onu_alert_config"]),
    ("db-system", "System & Audit", ["audit_logs", "cron_jobs", "cron_job_runs", "ping_targets", "db_backups", "company_info"]),
    ("db-freeradius", "FreeRADIUS", ["radacct", "radcheck", "radgroupcheck", "radgroupreply", "radreply", "radusergroup", "radpostauth", "radgroupmember", "radippool", "nasreload"]),
]

# Desired display order, taken from templates/partials/sidebar.php. Sidebar
# menus come first in each area; auxiliary pages and technical layers follow.
PROJECT_ORDERS: dict[str | None, list[str]] = {
    None: [
        "nav-dashboard",
        "area-main",
        "area-masterfile",
        "n-crm",
        "area-finance",
        "area-networks",
        "area-inventory",
        "area-ticket",
        "area-system",
        "area-tech-portal",
        "area-sub-portal",
        "area-entry",
        "area-backend",
        "area-support",
        "area-cron",
        "area-database",
    ],
    "n-crm": [
        "n-crm-subscribers",
        "n-crm-livemaps",
        "n-crm-monitor",
        "n-98e860050e",
        "page-n-crm-los-subscribers",
        "page-n-crm-form",
    ],
    "n-crm-subscribers": [
        "n-crm-subscribers-list",
        "n-crm-subscribers-add",
        "n-crm-subscribers-edit",
        "n-crm-subscribers-readupdate",
    ],
    "n-crm-subscribers-readupdate": [
        "n-tab-personal",
        "n-tab-network",
        "n-tab-billing",
        "n-tab-monitoring",
        "n-tab-auth",
        "n-tab-tickets",
        "n-tab-documents",
        "n-tab-inventory",
        "n-tab-audit",
        "n-tab-proposed",
    ],
    "n-crm-monitor": ["n-monitor-overview", "n-monitor-onu"],
    "nav-supplier": ["page-nav-supplier-index"],
    "nav-items-services": [
        "page-nav-items-services-index",
        "page-nav-items-services-internet-plan-form",
    ],
    "n-crm-livemaps": ["page-n-crm-livemaps-index"],
    "area-inventory": ["nav-inventory", "page-area-inventory-index"],
    "area-tech-portal": [
        f"page-{slug(parent)}-{slug(Path(path).stem)}"
        for parent, path, _name, _role in PORTAL_PAGES
        if parent == "area-tech-portal"
    ],
    "area-sub-portal": [
        f"page-{slug(parent)}-{slug(Path(path).stem)}"
        for parent, path, _name, _role in PORTAL_PAGES
        if parent == "area-sub-portal"
    ],
    "area-entry": [
        f"entry-{slug(Path(path).stem)}" for path, _description in ROOT_ENTRY_POINTS
    ],
    "area-backend": [f"ajax-{slug(folder)}" for folder, _actions in AJAX_FOLDERS],
    "area-support": [
        f"helper-{slug(helper)}" for helper in HELPERS
    ] + [
        f"config-{slug(Path(config).stem)}"
        for config in ("config/config.php", "config/database.php")
    ],
    "area-cron": [
        f"cron-{slug(name)}" for name in CRON_FILES
    ] + [
        f"script-{slug(name)}" for name in SCRIPT_FILES
    ],
    "area-database": [domain_id for domain_id, _name, _tables in DB_DOMAINS],
}

for _parent, _key, _label, _path, _permission, _order in SIDEBAR_ITEMS:
    _node_id = NAV_ALIASES.get(_key, f"nav-{_key}")
    _bucket = PROJECT_ORDERS.setdefault(_parent, [])
    if _node_id not in _bucket:
        _bucket.append(_node_id)

for _folder, _actions in AJAX_FOLDERS:
    _folder_id = f"ajax-{slug(_folder)}"
    PROJECT_ORDERS[_folder_id] = [
        f"endpoint-{slug(_folder)}-{slug(action)}" for action in _actions
    ]

for _domain_id, _name, _tables in DB_DOMAINS:
    PROJECT_ORDERS[_domain_id] = [f"tbl-{slug(table)}" for table in _tables]

CONNECTIONS = [
    ("subscribers-menu", "n-crm-subscribers", "pulls from", "tbl-subscribers", "subscribers", ["id", "first_name", "last_name", "status", "plan_id", "zone_id", "node_id", "pppoe_username", "expiration_date"], "CRM Subscriber list and Read/Update profile."),
    ("subscribers-nas", "n-crm-subscribers", "connected to", "tbl-nas", "nas", ["id", "name", "nas_ip"], "PPPoE / RADIUS NAS selection."),
    ("los-onu", "page-n-crm-los-subscribers", "pulls from", "tbl-subscriber-onu", "subscriber_onu", ["subscriber_id", "olt_id", "pon_port", "onu_index", "ont_serial"], "Maps a LOS-affected ONU back to a subscriber."),
    ("los-alerts", "page-n-crm-los-subscribers", "connected to", "tbl-onu-link-status", "onu_link_status", ["olt_id", "pon_port", "onu_index", "state", "last_seen"], "Latest ONU link state."),
    ("live-map-nodes", "n-crm-livemaps", "pulls from", "tbl-nodes", "nodes", ["id", "parent_id", "name", "latitude", "longitude", "coverage_m", "is_active"], "Map pins, coverage circles and parent links."),
    ("olt-devices", "nav-olt-management", "pulls from", "tbl-olt-devices", "olt_devices", ["id", "name", "node_id", "ip_address"], "OLT management list."),
    ("node-images", "nav-nodes", "connected to", "tbl-node-images", "node_images", ["node_id", "image_path"], "Node photo attachments."),
    ("tickets-subscribers", "nav-ticket-list", "connected to", "tbl-tickets", "tickets", ["id", "subscriber_id", "status", "category", "assigned_to"], "Ticket list and detail workflow."),
    ("ticket-affected", "nav-ticket-list", "pulls from", "tbl-ticket-subscribers", "ticket_subscribers", ["ticket_id", "subscriber_id", "health_snapshot"], "All subscribers affected by a ticket."),
    ("finance-transactions", "nav-finance-transactions", "pulls from", "tbl-transactions", "transactions", ["id", "subscriber_id", "plan_id", "amount", "mode", "collector_id"], "Unified payment ledger."),
    ("finance-collections", "nav-finance-payments", "pulls from", "tbl-technician-payments", "technician_payments", ["id", "subscriber_id", "collected_by", "amount", "remitted_at"], "Field collections and remittance."),
    ("retention", "nav-retention-pipeline", "pulls from", "tbl-retention-interactions", "retention_interactions", ["subscriber_id", "channel", "notes", "created_by"], "Suspended subscriber touchpoints."),
    ("employees-branches", "nav-employees", "connected to", "tbl-employees", "employees", ["id", "user_id", "branch_id", "full_name"], "Employee records with branch assignment."),
    ("roles-permissions", "nav-roles", "pulls from", "tbl-role-permissions", "role_permissions", ["role_id", "permission"], "Database-driven permission grants."),
    ("sms-gateway", "nav-sms-gateway", "pulls from", "tbl-sms-logs", "sms_logs", ["id", "recipient", "message", "status", "created_at"], "SMS delivery history."),
    ("email-gateway", "nav-email-gateway", "pulls from", "tbl-email-logs", "email_logs", ["id", "recipient", "subject", "status", "created_at"], "Email delivery history."),
    ("cron", "nav-cron-jobs", "writes to", "tbl-cron-job-runs", "cron_job_runs", ["job_id", "status", "started_at", "finished_at"], "Cron execution log."),
    ("backups", "nav-database-backup", "writes to", "tbl-db-backups", "db_backups", ["id", "file_name", "size_bytes", "status"], "Backup registry."),
    ("company", "nav-company-info", "pulls from", "tbl-company-info", "company_info", ["company_name", "address", "contact", "logo_path"], "Company / OR settings."),
    ("audit", "nav-audit", "pulls from", "tbl-audit-logs", "audit_logs", ["id", "user_id", "module", "action", "prev_record", "new_record", "created_at"], "Append-only audit trail."),
    ("internal-ip", "nav-internal", "pulls from", "tbl-ip-configurations", "ip_configurations", ["id", "label", "cidr", "created_by"], "Internal IP configuration records."),
    ("health-onu", "nav-health-monitoring", "pulls from", "tbl-onu-alerts", "onu_alerts", ["olt_id", "subscriber_id", "state", "created_at"], "ONU alert history."),
    ("tech-portal", "area-tech-portal", "pulls from", "tbl-technicians", "technicians", ["employee_id", "date", "team_id"], "Technician portal attendance and tracking."),
    ("sub-portal", "area-sub-portal", "pulls from", "tbl-subscriber-portal-accounts", "subscriber_portal_accounts", ["portal_user_id", "subscriber_id"], "Subscriber self-service account links."),
]


def ensure_node(store: Store, node_id: str, parent_id: str | None, kind: str,
                name: str, path: str = "", description: str = "",
                order: int = 0) -> str:
    existing = store.by_id(node_id)
    if existing:
        return node_id
    for node in store.data["nodes"]:
        if node.get("parent_id") == parent_id and node.get("name") == name:
            return node["id"]
    store.data["nodes"].append(dict(
        id=node_id, parent_id=parent_id, kind=kind, name=name, path=path,
        description=description, order=order,
    ))
    return node_id


def ensure_link(store: Store, link_id: str, source: str, relation: str,
                target: str, table: str, columns: list[str], note: str) -> None:
    if any(link.get("id") == link_id for link in store.data["links"]):
        return
    store.data["links"].append(dict(
        id=link_id, from_node_id=source, relation=relation, to_node_id=target,
        table=table, columns=columns, note=note, created_at=store.data["generated_at"],
    ))


def apply_project_order(store: Store) -> None:
    """Apply the sidebar-derived order to every generated node."""

    by_id = {node.get("id"): node for node in store.data["nodes"]}
    kind_rank = {
        "Sidebar Menu": 0,
        "Page": 1,
        "Section": 2,
        "Tab": 3,
        "Other": 4,
        "Area": 5,
    }

    for parent, desired in PROJECT_ORDERS.items():
        children = [node for node in store.data["nodes"]
                    if node.get("parent_id") == parent]
        ordered_ids: list[str] = []
        for node_id in desired:
            node = by_id.get(node_id)
            if (node is not None and node.get("parent_id") == parent
                    and node_id not in ordered_ids):
                ordered_ids.append(node_id)

        planned = set(ordered_ids)
        remaining = sorted(
            (node for node in children if node.get("id") not in planned),
            key=lambda n: (
                kind_rank.get(str(n.get("kind")), 9),
                str(n.get("path", "")),
                str(n.get("name", "")),
            ),
        )
        ordered_ids.extend(str(node.get("id")) for node in remaining)

        for order, node_id in enumerate(ordered_ids):
            by_id[node_id]["order"] = order


def build(path: str | Path | None = None) -> None:
    store = Store(path)
    store.load()

    for name, node_id, path, description in SIDEBAR_SECTIONS:
        ensure_node(store, node_id, None, "Area", name, path, description,
                    [item[1] for item in SIDEBAR_SECTIONS].index(node_id) + 1)

    ensure_node(store, "nav-dashboard", None, "Sidebar Menu", "Dashboard",
                "dashboard.php",
                "Primary dashboard item: dashboard.php, or "
                "pages/teams/technician-dashboard.php for the technician role.", 0)

    for parent, key, label, path, permission, order in SIDEBAR_ITEMS:
        node_id = NAV_ALIASES.get(key, f"nav-{key}")
        ensure_node(store, node_id, parent, "Sidebar Menu", label, path,
                    f"Sidebar page key '{key}'. Permission: {permission}.", order)

    ensure_node(store, "nav-inventory", "area-inventory", "Sidebar Menu",
                "Inventory", "pages/inventory/index.php",
                "Standalone top-level sidebar item between Networks and Ticket.", 0)

    for parent, path, name, role in PAGES:
        if path in PAGE_ALIASES:
            continue
        suffix = slug(Path(path).stem)
        node_id = f"page-{parent}-{suffix}"
        description = {
            "nav": "Direct sidebar target page.",
            "aux": "Auxiliary/detail page reached from another module.",
            "orphan": "No in-app link found; requires manual verification.",
            "partial": "Included view partial, not a standalone route.",
        }[role]
        ensure_node(store, node_id, parent, "Page", name, path, description, 0)

    ensure_node(store, "area-tech-portal", None, "Area", "Technician Portal",
                "pages/technician/", "Separate field-technician portal with its own sidebar.", 9)
    ensure_node(store, "area-sub-portal", None, "Area", "Subscriber Portal",
                "pages/subscriber-portal/", "Subscriber self-service portal with its own sidebar.", 10)
    for parent, path, name, role in PORTAL_PAGES:
        node_id = f"page-{slug(parent)}-{slug(Path(path).stem)}"
        description = {
            "sub-nav": "Own sidebar navigation target.",
            "aux": "Auxiliary page reached from the portal.",
            "auth": "Portal authentication route.",
            "partial": "Included view partial.",
        }[role]
        ensure_node(store, node_id, parent, "Page", name, path, description, 0)

    ensure_node(store, "area-entry", None, "Area", "Application Entry Points",
                ".", "Root bootstrap, authentication, setup and migration runners.", 11)
    for order, (path, description) in enumerate(ROOT_ENTRY_POINTS):
        ensure_node(store, f"entry-{slug(Path(path).stem)}", "area-entry", "Page",
                    path, path, description, order)

    ensure_node(store, "area-backend", None, "Area", "Backend (AJAX Endpoints)",
                "ajax/", "JSON endpoints backing the UI modules.", 12)
    for folder, actions in AJAX_FOLDERS:
        folder_id = f"ajax-{slug(folder)}"
        ensure_node(store, folder_id, "area-backend", "Section", f"ajax/{folder}/",
                    f"ajax/{folder}/", f"{len(actions)} AJAX endpoint(s).", 0)
        for order, action in enumerate(actions):
            path = f"ajax/{folder}/{action}.php"
            ensure_node(store, f"endpoint-{slug(folder)}-{slug(action)}", folder_id,
                        "Page", f"{action}.php", path,
                        "AJAX endpoint; mutating requests require permission check and CSRF.", order)

    ensure_node(store, "area-support", None, "Area", "Helpers & Configuration",
                "helpers/", "Shared libraries and configuration loaded by the PHP app.", 13)
    for order, helper in enumerate(HELPERS):
        path = f"helpers/{helper}.php"
        ensure_node(store, f"helper-{slug(helper)}", "area-support", "Other",
                    Path(helper).name, path, "Shared helper; no direct UI route.", order)
    for order, config in enumerate(("config/config.php", "config/database.php")):
        ensure_node(store, f"config-{slug(Path(config).stem)}", "area-support", "Other",
                    Path(config).name, config, "Application configuration / database factory.", order)

    ensure_node(store, "area-cron", None, "Area", "Scheduled Jobs",
                "cron/", "CLI jobs run by cron/scheduler.php or the OS scheduler.", 14)
    for order, name in enumerate(CRON_FILES):
        ensure_node(store, f"cron-{slug(name)}", "area-cron", "Other", f"{name}.php",
                    f"cron/{name}.php", "Scheduled job.", order)
    for order, name in enumerate(SCRIPT_FILES):
        ensure_node(store, f"script-{slug(name)}", "area-cron", "Other", f"{name}.php",
                    f"scripts/{name}.php", "Maintenance/utility script.", order)

    ensure_node(store, "area-database", None, "Area", "Database Tables",
                "database/migrations/", "Tables created by append-only migrations.", 15)
    for domain_index, (domain_id, domain_name, tables) in enumerate(DB_DOMAINS):
        ensure_node(store, domain_id, "area-database", "Section", domain_name,
                    "database/migrations/", f"{len(tables)} table(s).", domain_index)
        for order, table in enumerate(tables):
            ensure_node(store, f"tbl-{slug(table)}", domain_id, "Other", table,
                        "database/migrations/", "Table mapped from migration history.", order)

    for link_id, source, relation, target, table, columns, note in CONNECTIONS:
        ensure_link(store, f"link-{link_id}", source, relation, target, table, columns, note)

    change_id = "e-full-map-20261129-120151"
    if not any(entry.get("id") == change_id for entry in store.data["entries"]):
        store.data["entries"].append(dict(
            id=change_id, node_id="area-entry", type="Change Log",
            title="Mapped the entire NoxRadius repository",
            details=(
                "Generated from a full inventory of templates/partials/sidebar.php, "
                "all pages/**/*.php, ajax/**/*.php, helpers, config, cron, scripts "
                "and all CREATE TABLE statements in database/migrations/. "
                "UI menus, auxiliary pages, portals, endpoints and tables are now "
                "represented as modules. No NoxRadius source, migration or "
                "database record was changed."
            ),
            status="Done", target_table="", target_columns=[], linked_node_id=None,
            author="Module Mapper generator", created_at=store.data["generated_at"],
        ))

    orphan_id = "e-orphan-pages-20261129-120151"
    if not any(entry.get("id") == orphan_id for entry in store.data["entries"]):
        store.data["entries"].append(dict(
            id=orphan_id, node_id="area-main", type="Idea",
            title="Verify pages with no sidebar link",
            details=(
                "Unlinked pages found: pages/masterfile/index.php, "
                "pages/networks/vlans.php, pages/networks/ip-pool.php, "
                "pages/teams/leader-dashboard.php, pages/finance/payment-proofs.php "
                "and pages/finance/soa.php. Decide whether to expose, redirect or "
                " retire them. Do not delete code without user approval."
            ),
            status="Planned", target_table="", target_columns=[], linked_node_id=None,
            author="Module Mapper generator", created_at=store.data["generated_at"],
        ))

    apply_project_order(store)
    store.validate()
    store.save()
    nodes, entries, links = store.counts()
    print(f"Full map saved to {store.path}")
    print(f"Modules: {nodes} | Entries: {entries} | Connections: {links}")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="Build the complete NoxRadius module map.")
    parser.add_argument("--data", help="Target JSON map (default: module_map/module_map.json)")
    args = parser.parse_args()
    try:
        build(args.data)
    except ValidationError as exc:
        raise SystemExit(f"Generated map is invalid: {exc}") from exc
