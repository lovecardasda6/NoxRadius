-- NoxRadius public-release data sanitation migration.
-- Preserves users.id = 1 profile fields, replaces only its password hash with a demo hash.
-- Removes all other operational records and inserts a small fictional demo dataset.
-- Schema and migration history are intentionally untouched.

SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM `audit_logs`;
DELETE FROM `branches`;
DELETE FROM `cable_spans`;
DELETE FROM `cables`;
DELETE FROM `company_info`;
DELETE FROM `cron_job_runs`;
DELETE FROM `cron_jobs`;
DELETE FROM `db_backups`;
DELETE FROM `django_session`;
DELETE FROM `drop_cables`;
DELETE FROM `email_gateway_config`;
DELETE FROM `email_logs`;
DELETE FROM `employees`;
DELETE FROM `internet_plan_check`;
DELETE FROM `internet_plan_reply`;
DELETE FROM `internet_plans`;
DELETE FROM `ip_configuration_notes`;
DELETE FROM `ip_configurations`;
DELETE FROM `message_queue`;
DELETE FROM `nas`;
DELETE FROM `nas_ppp_profiles`;
DELETE FROM `nasreload`;
DELETE FROM `node_images`;
DELETE FROM `node_ports`;
DELETE FROM `nodes`;
DELETE FROM `olt_devices`;
DELETE FROM `onu_alert_config`;
DELETE FROM `onu_alerts`;
DELETE FROM `onu_config`;
DELETE FROM `onu_ethernet_ports`;
DELETE FROM `onu_link_status`;
DELETE FROM `onu_service_ports`;
DELETE FROM `onu_wifi_ssids`;
DELETE FROM `ping_targets`;
DELETE FROM `plant_events`;
DELETE FROM `plant_photos`;
DELETE FROM `pole_owners`;
DELETE FROM `poles`;
DELETE FROM `radacct`;
DELETE FROM `radcheck`;
DELETE FROM `radgroupcheck`;
DELETE FROM `radgroupmember`;
DELETE FROM `radgroupreply`;
DELETE FROM `radippool`;
DELETE FROM `radpostauth`;
DELETE FROM `radreply`;
DELETE FROM `radusergroup`;
DELETE FROM `retention_interactions`;
DELETE FROM `sms_blasts`;
DELETE FROM `sms_gateway_config`;
DELETE FROM `sms_logs`;
DELETE FROM `sms_templates`;
DELETE FROM `spans`;
DELETE FROM `subscriber_check`;
DELETE FROM `subscriber_documents`;
DELETE FROM `subscriber_onu`;
DELETE FROM `subscriber_portal_accounts`;
DELETE FROM `subscriber_portal_users`;
DELETE FROM `subscriber_reply`;
DELETE FROM `subscribers`;
DELETE FROM `team`;
DELETE FROM `team_composition`;
DELETE FROM `team_compositions`;
DELETE FROM `team_members`;
DELETE FROM `team_rosters`;
DELETE FROM `teams`;
DELETE FROM `technician_locations`;
DELETE FROM `technicians`;
DELETE FROM `ticket_images`;
DELETE FROM `ticket_plant_links`;
DELETE FROM `ticket_qos_images`;
DELETE FROM `ticket_subscribers`;
DELETE FROM `tickets`;
DELETE FROM `transaction_mode_information`;
DELETE FROM `transaction_proof`;
DELETE FROM `transactions`;
DELETE FROM `vlans`;
DELETE FROM `zones`;

DELETE FROM `users` WHERE `id` <> 1;

-- Demo password for all seeded accounts: admin123
UPDATE `users`
SET `password_hash` = '$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC'
WHERE `id` = 1;

INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `email`, `branch_id`, `role`, `is_active`, `created_by`, `updated_by`) VALUES
(2, 'staff_demo',   '$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC', 'Staff Demo',       'staff.demo@example.test',   1, 'staff',       1, 1, 1),
(3, 'viewer_demo',  '$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC', 'Viewer Demo',      'viewer.demo@example.test',  1, 'viewer',      1, 1, 1),
(4, 'leader_demo',  '$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC', 'Field Leader Demo','leader.demo@example.test',  1, 'field_leader',1, 1, 1),
(5, 'admin_demo',   '$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC', 'Admin Demo',       'admin.demo@example.test',   1, 'admin',      1, 1, 1);

INSERT INTO `branches` (`id`, `name`, `code`, `address`, `city`, `status`, `created_by`, `updated_by`) VALUES
(1, 'Demo Main Branch', 'DEMO-MAIN', '1 Demo Street', 'Demo City', 'active', 1, 1),
(2, 'Demo North Branch', 'DEMO-NORTH', '2 Demo Avenue', 'Demo City', 'active', 1, 1);

INSERT INTO `employees` (`id`, `branch_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `position`, `status`, `created_by`, `updated_by`) VALUES
(1, 1, 2, 'Demo', 'Staff', 'demo.staff@example.test', '000-000-0001', 'Demo Technician', 'active', 1, 1),
(2, 1, 4, 'Demo', 'Leader', 'demo.leader@example.test', '000-000-0002', 'Demo Field Leader', 'active', 1, 1);

INSERT INTO `company_info` (`id`, `company_name`, `tagline`, `company_address`, `company_phone`, `company_email`, `company_logo`, `or_enabled`, `or_prefix`, `or_from`, `or_to`, `or_current`, `created_by`, `updated_by`) VALUES
(1, 'NoxRadius Demo', 'Demo build for public release', '1 Demo Street, Demo City', '000-000-0000', 'demo@example.test', NULL, 1, 'DEMO', 1000, 9999, 1001, 1, 1);

INSERT INTO `internet_plans` (`id`, `name`, `speed`, `monthly_fee`, `category`, `duration_days`, `description`, `is_active`, `created_by`, `updated_by`) VALUES
(1, 'Demo 50 Mbps', '50 Mbps', 599.00, 'Postpaid', 30, 'Fictional demo plan', 1, 1, 1),
(2, 'Demo 100 Mbps', '100 Mbps', 899.00, 'Postpaid', 30, 'Fictional demo plan', 1, 1, 1),
(3, 'Demo 200 Mbps', '200 Mbps', 1299.00, 'Postpaid', 30, 'Fictional demo plan', 1, 1, 1);

INSERT INTO `zones` (`id`, `zone_code`, `zone_description`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'DEMO-ZONE-1', 'Fictional demo zone 1', NOW(), NOW(), 1, 1),
(2, 'DEMO-ZONE-2', 'Fictional demo zone 2', NOW(), NOW(), 1, 1);

INSERT INTO `pole_owners` (`id`, `code`, `name`, `owner_type`, `contact_person`, `contact_no`, `address`, `rental_rate_per_position`, `notes`, `created_by`, `updated_by`) VALUES
(1, 'DEMO-OWNER-1', 'Demo Utility Owner', 'utility', 'Demo Contact', '000-000-0000', '1 Demo Road', 0.00, 'Fictional demo record', 1, 1);

INSERT INTO `poles` (`id`, `code`, `owner_id`, `owner_pole_no`, `branch_id`, `zone_id`, `latitude`, `longitude`, `address`, `barangay`, `lgu`, `pole_type`, `height_m`, `condition_status`, `attachment_height_m`, `status`, `qr_token`, `installed_at`, `notes`, `created_by`, `updated_by`) VALUES
(1, 'DEMO-POLE-1', 1, 'DEMO-P-1', 1, 1, 14.5995124, 120.9842195, '1 Demo Street', 'Demo Barangay', 'Demo City', 'concrete', 9.00, 'good', 6.00, 'active', 'POLEQRDEMO1', '2026-01-01', 'Fictional demo record', 1, 1),
(2, 'DEMO-POLE-2', 1, 'DEMO-P-2', 1, 1, 14.6006124, 120.9853195, '2 Demo Street', 'Demo Barangay', 'Demo City', 'concrete', 9.00, 'good', 6.00, 'active', 'POLEQRDEMO2', '2026-01-01', 'Fictional demo record', 1, 1);

INSERT INTO `spans` (`id`, `code`, `from_pole_id`, `to_pole_id`, `length_m`, `geometry_json`, `span_type`, `status`, `notes`, `created_by`, `updated_by`) VALUES
(1, 'DEMO-SPAN-1', 1, 2, 120.00, '[]', 'aerial', 'active', 'Fictional demo span', 1, 1);

INSERT INTO `vlans` (`id`, `vlan_id`, `name`, `description`, `created_by`, `updated_by`) VALUES
(1, 100, 'Demo Management', 'Fictional demo VLAN', 1, 1),
(2, 200, 'Demo Subscriber', 'Fictional demo VLAN', 1, 1);

INSERT INTO `ip_configurations` (`id`, `cidr`, `ip_range_from`, `ip_range_to`, `notes`, `created_by`, `updated_by`) VALUES
(1, '192.0.2.0/24', '192.0.2.10', '192.0.2.200', 'Documentation-range demo network', 1, 1);

INSERT INTO `nodes` (`id`, `parent_id`, `pole_id`, `name`, `node_code`, `type`, `ports`, `in_reading`, `out_reading`, `port_reading`, `latitude`, `longitude`, `coverage_m`, `line_color`, `qr_token`, `zone_id`, `is_active`, `status`, `installed_at`, `is_approved`, `note`, `created_by`, `updated_by`) VALUES
(1, NULL, 1, 'Demo NAP Box 1', 'NAP-DEMO-1', 'nap', 8, -19.50, -18.20, 5, 14.5995124, 120.9842195, 150.00, '#2563eb', 'NODEQRDEMO1', 1, 1, 'active', '2026-02-01', 1, 'Fictional demo node', 1, 1),
(2, 1, 2, 'Demo Distribution Node 2', 'DIST-DEMO-2', 'distribution', 4, -17.10, -16.80, 2, 14.6006124, 120.9853195, 200.00, '#16a34a', 'NODEQRDEMO2', 1, 1, 'active', '2026-02-02', 1, 'Fictional demo node', 1, 1);

INSERT INTO `cables` (`id`, `code`, `cable_type`, `fiber_count`, `diameter_mm`, `weight_kg_per_m`, `from_node_id`, `to_node_id`, `installed_at`, `status`, `notes`, `created_by`, `updated_by`) VALUES
(1, 'CABLE-DEMO-1', 'adss', 12, 6.50, 0.045, 1, 2, '2026-02-03', 'active', 'Fictional demo cable', 1, 1);

INSERT INTO `cable_spans` (`id`, `cable_id`, `span_id`, `sequence`, `attachment_height_m`, `slack_m`, `notes`, `created_by`, `updated_by`) VALUES
(1, 1, 1, 1, 6.00, 0.50, 'Fictional demo cable span', 1, 1);

INSERT INTO `olt_devices` (`id`, `node_id`, `model`, `firmware_version`, `device_type`, `device_code`, `management_ip`, `management_port`, `management_protocol`, `snmp_version`, `snmp_community`, `ssh_username`, `ssh_password`, `pon_port_count`, `board_index`, `number_of_boards`, `onu_max`, `is_active`, `poller_enabled`, `note`, `created_by`, `updated_by`) VALUES
(1, 1, 'Demo OLT 8 Port', 'DEMO-1.0', 'VSOL', 'OLT-DEMO-1', '192.0.2.10', 23, 'telnet', '2c', 'demo', 'demo', 'demo', 4, 0, 1, 64, 1, 0, 'Fictional demo OLT', 1, 1);

INSERT INTO `subscribers` (`id`, `first_name`, `middle_name`, `last_name`, `suffix`, `gender`, `country`, `email`, `phone`, `mobile_number`, `secondary_mobile_number`, `house_no`, `street`, `subdivision`, `barangay`, `city`, `province`, `date_of_birth`, `place_of_birth`, `latitude`, `longitude`, `general_address`, `client_type`, `branch_id`, `plan_id`, `zone_id`, `node_id`, `port_number`, `expiration_date`, `status`, `notes`, `additional_notes`, `pppoe_username`, `radius_password`, `simultaneous_use`, `auth_type`, `auth_field`, `mac_address`, `radius_username`, `created_by`, `updated_by`) VALUES
(1, 'Demo', '', 'Subscriber One', '', '', 'Philippines', 'demo.subscriber1@example.test', '000-000-0001', '000-000-0001', '', '1', 'Demo Street', 'Demo Subdivision', 'Demo Barangay', 'Demo City', 'Demo Province', '1990-01-01', 'Demo City', 14.5995124, 120.9842195, '1 Demo Street, Demo City', 'Residential', 1, 1, 1, 1, '1', '2027-01-01 00:00:00', 'active', 'Fictional demo subscriber', 'Demo notes', 'demo_user_1', 'demo123', 1, 'pppoe', 'radius', '00:11:22:33:44:01', 'demo_user_1', 1, 1),
(2, 'Demo', '', 'Subscriber Two', '', '', 'Philippines', 'demo.subscriber2@example.test', '000-000-0002', '000-000-0002', '', '2', 'Demo Street', 'Demo Subdivision', 'Demo Barangay', 'Demo City', 'Demo Province', '1991-02-02', 'Demo City', 14.5996124, 120.9853195, '2 Demo Street, Demo City', 'Residential', 1, 2, 1, 1, '2', '2027-02-02 00:00:00', 'active', 'Fictional demo subscriber', 'Demo notes', 'demo_user_2', 'demo123', 1, 'pppoe', 'radius', '00:11:22:33:44:02', 'demo_user_2', 1, 1),
(3, 'Demo', '', 'Subscriber Three', '', '', 'Philippines', 'demo.subscriber3@example.test', '000-000-0003', '000-000-0003', '', '3', 'Demo Street', 'Demo Subdivision', 'Demo Barangay', 'Demo City', 'Demo Province', '1992-03-03', 'Demo City', 14.5997124, 120.9854195, '3 Demo Street, Demo City', 'Residential', 2, 3, 2, 2, '3', '2027-03-03 00:00:00', 'pending', 'Fictional demo subscriber', 'Demo notes', 'demo_user_3', 'demo123', 1, 'pppoe', 'radius', '00:11:22:33:44:03', 'demo_user_3', 1, 1);

INSERT INTO `node_ports` (`id`, `node_id`, `port_no`, `status`, `subscriber_id`, `notes`, `created_by`, `updated_by`) VALUES
(1, 1, '1', 'used', 1, 'Fictional demo port', 1, 1),
(2, 1, '2', 'used', 2, 'Fictional demo port', 1, 1),
(3, 1, '3', 'free', NULL, 'Fictional demo port', 1, 1),
(4, 2, '1', 'used', 3, 'Fictional demo port', 1, 1);

INSERT INTO `drop_cables` (`id`, `code`, `node_port_id`, `subscriber_id`, `length_m`, `route_json`, `status`, `installed_at`, `installed_by`, `notes`, `created_by`, `updated_by`) VALUES
(1, 'DROP-DEMO-1', 1, 1, 25.00, '[]', 'active', '2026-03-01', 1, 'Fictional demo drop cable', 1, 1);

INSERT INTO `subscriber_onu` (`id`, `subscriber_id`, `olt_id`, `pon_port`, `onu_index`, `ont_serial`, `vlan`, `authorized_at`, `authorized_by`, `note`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 1, 1, 1, 1, 'DEMOONU000001', 100, '2026-03-01 08:00:00', 1, 'Fictional demo ONU', NOW(), NOW(), 1, 1),
(2, 2, 1, 1, 2, 'DEMOONU000002', 100, '2026-03-01 08:05:00', 1, 'Fictional demo ONU', NOW(), NOW(), 1, 1),
(3, 3, 1, 2, 1, 'DEMOONU000003', 200, NULL, NULL, 'Fictional demo ONU', NOW(), NOW(), 1, 1);

INSERT INTO `onu_link_status` (`id`, `olt_id`, `pon_port`, `onu_index`, `ont_serial`, `mac_address`, `state`, `raw_state`, `last_seen`, `last_change`, `source`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 'DEMOONU000001', '00:11:22:33:44:01', 'online', 'working', NOW(), NOW(), 'poller', NOW(), NOW()),
(2, 1, 1, 2, 'DEMOONU000002', '00:11:22:33:44:02', 'offline_los', 'los', NOW(), NOW(), 'poller', NOW(), NOW());

INSERT INTO `onu_alerts` (`id`, `olt_id`, `pon_port`, `onu_index`, `ont_serial`, `subscriber_id`, `state`, `raw_state`, `message`, `status`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 2, 'DEMOONU000002', 2, 'offline_los', 'los', 'Demo LOS alert', 'open', 1, 1, NOW(), NOW());

INSERT INTO `subscriber_check` (`id`, `subscriber_id`, `attribute_name`, `op`, `value`, `created_by`, `updated_by`) VALUES
(1, 1, 'Fiber-Indicator', ':=', 'Demo-Check', 1, 1);

INSERT INTO `subscriber_reply` (`id`, `subscriber_id`, `attribute_name`, `op`, `value`, `is_removed`, `created_by`, `updated_by`) VALUES
(1, 1, 'Demo-Reply', '=', 'Demo-Value', 0, 1, 1);

INSERT INTO `subscriber_portal_users` (`id`, `email`, `password_hash`, `full_name`, `is_active`, `created_by`, `updated_by`) VALUES
(1, 'demo.portal@example.test', '$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC', 'Demo Portal User', 1, 1, 1);

INSERT INTO `subscriber_portal_accounts` (`id`, `portal_user_id`, `subscriber_id`, `created_by`, `updated_by`) VALUES
(1, 1, 1, 1, 1);

INSERT INTO `retention_interactions` (`id`, `subscriber_id`, `interaction_type`, `contact_value`, `outcome`, `notes`, `created_by`, `updated_by`) VALUES
(1, 1, 'call', '000-000-0001', 'contacted', 'Fictional demo retention call', 1, 1),
(2, 2, 'sms', '000-000-0002', 'contacted', 'Fictional demo retention SMS', 1, 1);

INSERT INTO `teams` (`id`, `branch_id`, `name`, `description`, `username`, `password_hash`, `longitude`, `latitude`, `is_active`, `created_by`, `updated_by`) VALUES
(1, 1, 'Demo Field Team', 'Fictional demo team', 'team_demo', '$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC', 120.9842195, 14.5995124, 1, 1, 1);

INSERT INTO `team_members` (`id`, `team_id`, `employee_id`, `team_role`, `created_by`, `updated_by`) VALUES
(1, 1, 1, 'team_member', 1, 1),
(2, 1, 2, 'team_leader', 1, 1);

INSERT INTO `team_composition` (`id`, `user_id`, `position`, `created_by`, `updated_by`) VALUES
(1, 4, 'leader', 1, 1);

INSERT INTO `team_compositions` (`id`, `employee_id`, `team_role`, `created_by`, `updated_by`) VALUES
(1, 2, 'team_leader', 1, 1);

INSERT INTO `team_rosters` (`id`, `roster_date`, `team_id`, `employee_id`, `team_role`, `created_by`, `updated_by`) VALUES
(1, '2026-11-29', 1, 2, 'team_leader', 1, 1);

INSERT INTO `team` (`id`, `user_id`, `branch_id`, `longitude`, `latitude`, `recorded_at`, `created_at`, `updated_at`) VALUES
(1, 4, 1, 120.9842195, 14.5995124, NOW(), NOW(), NOW());

INSERT INTO `technicians` (`id`, `employee_id`, `gps_coordinate`, `team_role`, `by_user_id`, `work_date`, `created_by`, `updated_by`) VALUES
(1, 1, '14.5995124,120.9842195', 'member', 1, '2026-11-29', 1, 1);

INSERT INTO `technician_locations` (`id`, `employee_id`, `team_role`, `latitude`, `longitude`, `by_user_id`, `recorded_at`) VALUES
(1, 1, 'member', 14.5995124, 120.9842195, 1, NOW());

INSERT INTO `tickets` (`id`, `subscriber_id`, `subject`, `description`, `status`, `ticket_status`, `priority`, `category`, `type`, `scheduled_at`, `contact_person`, `contact_number`, `address`, `location_longitude`, `location_latitude`, `branch_id`, `plan_id`, `remarks`, `agent_name`, `assigned_to`, `team_id`, `created_by`, `updated_by`) VALUES
(1, 1, 'Demo connectivity check', 'Fictional demo ticket description', 'open', 'on_going', 'medium', 'network', 'repair', '2026-11-30 09:00:00', 'Demo Subscriber One', '000-000-0001', '1 Demo Street, Demo City', 120.9842195, 14.5995124, 1, 1, 'Fictional demo ticket', 'Staff Demo', 2, 1, 1, 1),
(2, 2, 'Demo LOS follow-up', 'Fictional demo LOS ticket', 'open', 'on_going', 'high', 'network', 'repair', '2026-12-01 09:00:00', 'Demo Subscriber Two', '000-000-0002', '2 Demo Street, Demo City', 120.9853195, 14.6006124, 1, 2, 'Fictional demo ticket', 'Staff Demo', 2, 1, 1, 1);

INSERT INTO `ticket_subscribers` (`id`, `ticket_id`, `subscriber_id`, `link_state`, `link_last_seen`, `link_checked_at`, `checked_by`, `notes`, `created_by`, `updated_by`) VALUES
(1, 1, 1, 'online', NOW(), NOW(), 1, 'Fictional demo link', 1, 1);

INSERT INTO `transactions` (`id`, `subscriber_id`, `plan_id`, `amount`, `date_time`, `status`, `period_from`, `period_to`, `source`, `collector_id`, `updated_by`, `payment_mode`, `notes`, `is_remitted`, `or_number`, `signature_data`) VALUES
(1, 1, 1, 599.00, '2026-11-01 09:00:00', 'paid', '2026-11-01', '2026-11-30', 'office', 2, 1, 'cash', 'Fictional demo payment', 1, 'OR-DEMO-1001', NULL),
(2, 2, 2, 899.00, '2026-11-02 09:00:00', 'paid', '2026-11-01', '2026-11-30', 'office', 2, 1, 'cash', 'Fictional demo payment', 1, 'OR-DEMO-1002', NULL),
(3, 3, 3, 1299.00, '2026-11-03 09:00:00', 'paid', '2026-11-01', '2026-11-30', 'office', 2, 1, 'cash', 'Fictional demo payment', 0, 'OR-DEMO-1003', NULL);

INSERT INTO `transaction_mode_information` (`id`, `transaction_id`, `payment_reference`, `provider`, `cardholder_name`) VALUES
(1, 1, 'DEMO-REF-001', 'Demo Provider', 'Demo Cardholder');

INSERT INTO `audit_logs` (`id`, `user_id`, `username`, `module`, `action`, `description`, `prev_record`, `new_record`, `created_at`) VALUES
(1, 1, 'admin', 'employees', 'add', 'Added demo employee', NULL, '{"id":1}', NOW()),
(2, 1, 'admin', 'subscribers', 'add', 'Added demo subscriber', NULL, '{"id":1}', NOW()),
(3, 1, 'admin', 'transactions', 'add', 'Added demo transaction', NULL, '{"id":1}', NOW());

INSERT INTO `message_queue` (`id`, `type`, `recipient`, `subject`, `body`, `status`, `priority`, `max_retries`, `retry_count`, `sent_at`, `created_by`) VALUES
(1, 'sms', '000-000-0001', 'Demo SMS', 'Fictional demo SMS body', 'sent', 10, 3, 0, NOW(), 1),
(2, 'email', 'demo.subscriber1@example.test', 'Demo Email', 'Fictional demo email body', 'sent', 10, 3, 0, NOW(), 1);

INSERT INTO `sms_logs` (`id`, `recipient`, `message`, `status`, `response`, `error_message`, `sent_by`, `created_by`, `updated_by`) VALUES
(1, '000-000-0001', 'Fictional demo SMS', 'sent', 'OK', NULL, 1, 1, 1),
(2, '000-000-0002', 'Fictional demo SMS', 'sent', 'OK', NULL, 1, 1, 1);

INSERT INTO `email_logs` (`id`, `recipient_email`, `subject`, `body`, `status`, `sent_by`, `response`, `error_message`) VALUES
(1, 'demo.subscriber1@example.test', 'Fictional demo email', 'Fictional demo email body', 'sent', 1, 'OK', NULL),
(2, 'demo.subscriber2@example.test', 'Fictional demo email', 'Fictional demo email body', 'sent', 1, 'OK', NULL);

INSERT INTO `nas` (`id`, `nasname`, `shortname`, `type`, `ports`, `secret`, `server`, `community`, `login_protocol`, `login_username`, `login_password`, `description`, `created_by`, `updated_by`) VALUES
(1, '192.0.2.10', 'demo-nas', 'other', 4, 'demo-secret', NULL, 'demo', NULL, NULL, NULL, 'Fictional demo NAS', 1, 1);

INSERT INTO `nas_ppp_profiles` (`id`, `nas_id`, `name`, `created_by`, `updated_by`) VALUES
(1, 1, 'demo-profile', 1, 1);

INSERT INTO `radcheck` (`id`, `username`, `attribute`, `op`, `value`, `created_by`, `updated_by`) VALUES
(1, 'demo_user_1', 'Cleartext-Password', ':=', 'demo123', 1, 1),
(2, 'demo_user_2', 'Cleartext-Password', ':=', 'demo123', 1, 1),
(3, 'demo_user_3', 'Cleartext-Password', ':=', 'demo123', 1, 1);

INSERT INTO `radreply` (`id`, `username`, `attribute`, `op`, `value`, `created_by`, `updated_by`) VALUES
(1, 'demo_user_1', 'Mikrotik-Rate-Limit', '=', '50M/50M', 1, 1),
(2, 'demo_user_2', 'Mikrotik-Rate-Limit', '=', '100M/100M', 1, 1),
(3, 'demo_user_3', 'Mikrotik-Rate-Limit', '=', '200M/200M', 1, 1);

INSERT INTO `radacct` (`radacctid`, `acctsessionid`, `acctuniqueid`, `username`, `nasipaddress`, `nasportid`, `nasporttype`, `acctstarttime`, `acctupdatetime`, `acctstoptime`, `acctinterval`, `acctsessiontime`, `acctinputoctets`, `acctoutputoctets`, `calledstationid`, `callingstationid`, `acctterminatecause`, `servicetype`, `framedprotocol`, `framedipaddress`, `created_at`, `updated_at`) VALUES
(1, 'DEMOSESSION1', 'DEMOUNIQUE1', 'demo_user_1', '192.0.2.10', '1', 'Ethernet', NOW(), NOW(), NOW(), 300, 3600, 1000000, 2000000, 'DEMO-NAS', '00:11:22:33:44:01', 'User-Request', 'Framed-User', 'PPP', '192.0.2.101', NOW(), NOW()),
(2, 'DEMOSESSION2', 'DEMOUNIQUE2', 'demo_user_2', '192.0.2.10', '2', 'Ethernet', NOW(), NOW(), NOW(), 300, 1800, 500000, 1000000, 'DEMO-NAS', '00:11:22:33:44:02', 'User-Request', 'Framed-User', 'PPP', '192.0.2.102', NOW(), NOW());

INSERT INTO `radpostauth` (`id`, `username`, `pass`, `reply`, `authdate`, `class`, `created_at`, `updated_at`) VALUES
(1, 'demo_user_1', 'demo123', 'Access-Accept', NOW(6), 'DEMOCLASS1', NOW(), NOW()),
(2, 'demo_user_2', 'demo123', 'Access-Accept', NOW(6), 'DEMOCLASS2', NOW(), NOW());

INSERT INTO `sms_gateway_config` (`id`, `gateway_name`, `gateway_url`, `auth_token`, `username`, `password`, `sms_template`, `is_active`, `created_by`, `updated_by`) VALUES
(1, 'Demo SMS Gateway', '', '', '', '', 'Fictional demo notification', 0, 1, 1);

INSERT INTO `email_gateway_config` (`id`, `gateway_name`, `smtp_host`, `smtp_port`, `smtp_encryption`, `smtp_username`, `smtp_password`, `from_email`, `from_name`, `is_active`) VALUES
(1, 'Demo SMTP Gateway', '', 587, 'tls', '', '', 'no-reply@example.test', 'NoxRadius Demo', 0);

INSERT INTO `onu_alert_config` (`id`, `webhook_url`, `webhook_secret`, `webhook_enabled`, `sms_enabled`, `alert_recipients`, `trigger_states`, `poll_interval_minutes`, `message_prefix`, `created_by`, `updated_by`) VALUES
(1, '', '', 0, 0, 'demo@example.test', 'offline_los', 5, 'DEMO', 1, 1);

INSERT INTO `sms_templates` (`id`, `template_name`, `body`, `is_active`, `created_by`, `updated_by`) VALUES
(1, 'Demo Notice', 'Fictional demo notice for subscriber.', 1, 1, 1);

INSERT INTO `cron_jobs` (`id`, `job_name`, `command`, `schedule`, `description`, `is_active`, `created_by`, `updated_by`) VALUES
(1, 'Demo health check', 'php -v', '*/5 * * * *', 'Fictional demo cron job', 0, 1, 1);

INSERT INTO `cron_job_runs` (`id`, `script_key`, `script_name`, `status`, `output`, `error_message`, `duration_ms`, `ran_by`, `created_by`, `updated_by`) VALUES
(1, 'demo_health', 'Demo health check', 'success', 'ok', NULL, 1, 1, 1, 1);

INSERT INTO `ping_targets` (`id`, `name`, `target`, `packet_count`, `interval_seconds`, `timeout_action`, `success_action`, `is_active`, `last_status`, `created_by`, `updated_by`) VALUES
(1, 'Demo Gateway', '192.0.2.1', 4, 30, 'log', 'log', 1, 'online', 1, 1);

INSERT INTO `db_backups` (`id`, `file_name`, `file_path`, `file_size`, `table_count`, `format`, `status`, `notes`, `created_by`, `updated_by`) VALUES
(1, 'noxradius_20260819_161753_mysql.sql', 'C:/laragon/www/NoxRadius/resources/uploads/backups/noxradius_20260819_161753_mysql.sql', 0, 83, 'mysql', 'success', 'Sanitized public-release demo backup', 1, 1),
(2, 'noxradius_20260819_174926_mysql.sql', 'C:/laragon/www/NoxRadius/resources/uploads/backups/noxradius_20260819_174926_mysql.sql', 0, 83, 'mysql', 'success', 'Sanitized public-release demo backup', 1, 1),
(3, 'noxradius_20260820_181113_mysql.sql', 'C:/laragon/www/NoxRadius/resources/uploads/backups/noxradius_20260820_181113_mysql.sql', 0, 83, 'mysql', 'success', 'Sanitized public-release demo backup', 1, 1),
(4, 'noxradius_20260821_035459_mysql.sql', 'C:/laragon/www/NoxRadius/resources/uploads/backups/noxradius_20260821_035459_mysql.sql', 0, 83, 'mysql', 'success', 'Sanitized public-release demo backup', 1, 1);

SET FOREIGN_KEY_CHECKS = 1;
