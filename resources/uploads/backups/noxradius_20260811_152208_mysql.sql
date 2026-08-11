-- NoxRadius database backup
-- Generated: 2026-08-11 15:22:08
-- Driver: mysql
-- Tables: 51

SET FOREIGN_KEY_CHECKS = 0;

--
-- Table: audit_logs
--
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `module` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employees',
  `action` enum('add','update','delete') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `prev_record` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `new_record` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_module` (`module`),
  KEY `idx_audit_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=558 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audit_logs` (`id`, `user_id`, `username`, `module`, `action`, `description`, `prev_record`, `new_record`, `created_at`) VALUES
(101, 1, 'admin', 'nodes', 'add', 'Added node NAP', NULL, '\"{\\\"id\\\":30,\\\"parent_id\\\":null,\\\"name\\\":\\\"NAP\\\",\\\"type\\\":\\\"Access Point\\\",\\\"ports\\\":null,\\\"latitude\\\":\\\"14.5688000\\\",\\\"longitude\\\":\\\"121.0827000\\\",\\\"coverage_m\\\":\\\"300.00\\\",\\\"line_color\\\":\\\"#2563eb\\\",\\\"is_active\\\":1,\\\"note\\\":\\\"\\\",\\\"created_at\\\":\\\"2026-08-01 11:26:26\\\",\\\"updated_at\\\":\\\"2026-08-01 11:26:26\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-01 11:26:26'),
(102, 1, 'admin', 'nodes', 'add', 'Added node NAP1', NULL, '\"{\\\"id\\\":31,\\\"parent_id\\\":30,\\\"name\\\":\\\"NAP1\\\",\\\"type\\\":\\\"Access Point\\\",\\\"ports\\\":null,\\\"latitude\\\":\\\"14.5488000\\\",\\\"longitude\\\":\\\"121.0837000\\\",\\\"coverage_m\\\":null,\\\"line_color\\\":\\\"#eb244b\\\",\\\"is_active\\\":1,\\\"note\\\":\\\"\\\",\\\"created_at\\\":\\\"2026-08-01 11:26:50\\\",\\\"updated_at\\\":\\\"2026-08-01 11:26:50\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-01 11:26:50'),
(103, 1, 'admin', 'nodes', 'update', 'Updated node NAP1', '\"{\\\"id\\\":31,\\\"parent_id\\\":30,\\\"name\\\":\\\"NAP1\\\",\\\"type\\\":\\\"Access Point\\\",\\\"ports\\\":null,\\\"latitude\\\":\\\"14.5488000\\\",\\\"longitude\\\":\\\"121.0837000\\\",\\\"coverage_m\\\":null,\\\"line_color\\\":\\\"#eb244b\\\",\\\"is_active\\\":1,\\\"note\\\":\\\"\\\",\\\"created_at\\\":\\\"2026-08-01 11:26:50\\\",\\\"updated_at\\\":\\\"2026-08-01 11:26:50\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":31,\\\"parent_id\\\":30,\\\"name\\\":\\\"NAP1\\\",\\\"type\\\":\\\"Access Point\\\",\\\"ports\\\":null,\\\"latitude\\\":\\\"14.5488000\\\",\\\"longitude\\\":\\\"121.0837000\\\",\\\"coverage_m\\\":\\\"300.00\\\",\\\"line_color\\\":\\\"#eb244b\\\",\\\"is_active\\\":1,\\\"note\\\":\\\"\\\",\\\"created_at\\\":\\\"2026-08-01 11:26:50\\\",\\\"updated_at\\\":\\\"2026-08-01 11:27:01\\\",\\\"created_by\\\":1,\\\"updated_by\\\":1,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-01 11:27:01'),
(104, 1, 'admin', 'nodes', 'add', 'Added node NAP2', NULL, '\"{\\\"id\\\":32,\\\"parent_id\\\":30,\\\"name\\\":\\\"NAP2\\\",\\\"type\\\":\\\"Access Point\\\",\\\"ports\\\":null,\\\"latitude\\\":\\\"14.5488000\\\",\\\"longitude\\\":\\\"121.0807000\\\",\\\"coverage_m\\\":null,\\\"line_color\\\":\\\"#2563eb\\\",\\\"is_active\\\":1,\\\"note\\\":\\\"\\\",\\\"created_at\\\":\\\"2026-08-01 11:27:29\\\",\\\"updated_at\\\":\\\"2026-08-01 11:27:29\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-01 11:27:29'),
(105, 1, 'admin', 'nodes', 'update', 'Updated node NAP2', '\"{\\\"id\\\":32,\\\"parent_id\\\":30,\\\"name\\\":\\\"NAP2\\\",\\\"type\\\":\\\"Access Point\\\",\\\"ports\\\":null,\\\"latitude\\\":\\\"14.5488000\\\",\\\"longitude\\\":\\\"121.0807000\\\",\\\"coverage_m\\\":null,\\\"line_color\\\":\\\"#2563eb\\\",\\\"is_active\\\":1,\\\"note\\\":\\\"\\\",\\\"created_at\\\":\\\"2026-08-01 11:27:29\\\",\\\"updated_at\\\":\\\"2026-08-01 11:27:29\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":32,\\\"parent_id\\\":30,\\\"name\\\":\\\"NAP2\\\",\\\"type\\\":\\\"Access Point\\\",\\\"ports\\\":null,\\\"latitude\\\":\\\"14.5488000\\\",\\\"longitude\\\":\\\"121.0807000\\\",\\\"coverage_m\\\":\\\"300.00\\\",\\\"line_color\\\":\\\"#2563eb\\\",\\\"is_active\\\":1,\\\"note\\\":\\\"\\\",\\\"created_at\\\":\\\"2026-08-01 11:27:29\\\",\\\"updated_at\\\":\\\"2026-08-01 11:27:37\\\",\\\"created_by\\\":1,\\\"updated_by\\\":1,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-01 11:27:37'),
(106, 1, 'admin', 'subscribers', 'add', 'Added subscriber PAUL JAMES MICULOB CARTAJENA JR', NULL, '\"{\\\"id\\\":1,\\\"first_name\\\":\\\"PAUL JAMES\\\",\\\"middle_name\\\":\\\"MICULOB\\\",\\\"last_name\\\":\\\"CARTAJENA\\\",\\\"suffix\\\":\\\"JR\\\",\\\"gender\\\":\\\"Male\\\",\\\"country\\\":\\\"Philippines\\\",\\\"email\\\":\\\"cardasda@gmail.com\\\",\\\"phone\\\":\\\"\\\",\\\"mobile_number\\\":\\\"09099575101\\\",\\\"secondary_mobile_number\\\":\\\"09926330882\\\",\\\"house_no\\\":\\\"\\\",\\\"street\\\":\\\"PUROK 2\\\",\\\"subdivision\\\":\\\"\\\",\\\"barangay\\\":\\\"MAYACABAC\\\",\\\"city\\\":\\\"DAUIS\\\",\\\"province\\\":\\\"BOHOL\\\",\\\"date_of_birth\\\":\\\"2026-08-04\\\",\\\"place_of_birth\\\":\\\"TAGOLOAN MISAMIS ORIENTAL\\\",\\\"latitude\\\":\\\"14.5688000\\\",\\\"longitude\\\":\\\"121.0827000\\\",\\\"general_address\\\":\\\"PUROK 2 BAGONG SILANG MAYACABAC, DAUIS, BOHOL\\\",\\\"client_type\\\":\\\"Residential\\\",\\\"branch_id\\\":21,\\\"plan_id\\\":3,\\\"zone_id\\\":null,\\\"node_id\\\":null,\\\"port_number\\\":null,\\\"expiration_date\\\":null,\\\"status\\\":\\\"pending\\\",\\\"notes\\\":\\\"\\\",\\\"additional_notes\\\":\\\"\\\",\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-04 19:43:36\\\",\\\"updated_at\\\":\\\"2026-08-04 19:43:36\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-04 19:43:36'),
(107, 1, 'admin', 'subscribers', 'update', 'Updated expiration date for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"expiration_date\\\":null,\\\"status\\\":\\\"pending\\\"}\"', '\"{\\\"expiration_date\\\":null,\\\"status\\\":\\\"pending\\\"}\"', '2026-08-04 19:45:02'),
(108, 1, 'admin', 'nodes', 'update', 'Updated node NAP', '\"{\\\"id\\\":30,\\\"parent_id\\\":null,\\\"name\\\":\\\"NAP\\\",\\\"type\\\":\\\"Access Point\\\",\\\"ports\\\":null,\\\"latitude\\\":\\\"14.5688000\\\",\\\"longitude\\\":\\\"121.0827000\\\",\\\"coverage_m\\\":\\\"300.00\\\",\\\"line_color\\\":\\\"#2563eb\\\",\\\"is_active\\\":1,\\\"note\\\":\\\"\\\",\\\"created_at\\\":\\\"2026-08-01 11:26:26\\\",\\\"updated_at\\\":\\\"2026-08-01 11:26:26\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":30,\\\"parent_id\\\":null,\\\"name\\\":\\\"NAP\\\",\\\"type\\\":\\\"Access Point\\\",\\\"ports\\\":null,\\\"latitude\\\":\\\"14.5682090\\\",\\\"longitude\\\":\\\"121.0828430\\\",\\\"coverage_m\\\":\\\"300.00\\\",\\\"line_color\\\":\\\"#2563eb\\\",\\\"is_active\\\":1,\\\"note\\\":\\\"San Miguel\\\\r\\\\nPasig, Metro Manila\\\\r\\\\n14.568209, 121.082843\\\",\\\"created_at\\\":\\\"2026-08-01 11:26:26\\\",\\\"updated_at\\\":\\\"2026-08-04 19:51:24\\\",\\\"created_by\\\":1,\\\"updated_by\\\":1,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-04 19:51:24'),
(109, 1, 'admin', 'nas', 'update', 'Updated NAS 10.100.0.1', '\"{\\\"id\\\":1,\\\"nasname\\\":\\\"192.168.56.145\\\",\\\"shortname\\\":\\\"TAGB-BRAS-01\\\",\\\"type\\\":\\\"mikrotik\\\",\\\"ports\\\":1812,\\\"secret\\\":\\\"secret_nas\\\",\\\"server\\\":\\\"\\\",\\\"community\\\":\\\"\\\",\\\"description\\\":\\\"TAGBILARAN-BRAS-VRRF\\\",\\\"created_at\\\":\\\"2026-08-01 11:18:58\\\",\\\"updated_at\\\":\\\"2026-08-01 11:18:58\\\",\\\"created_by\\\":null,\\\"updated_by\\\":null,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":1,\\\"nasname\\\":\\\"10.100.0.1\\\",\\\"shortname\\\":\\\"TAGB-BRAS-01\\\",\\\"type\\\":\\\"mikrotik\\\",\\\"ports\\\":1812,\\\"secret\\\":\\\"testing123\\\",\\\"server\\\":\\\"\\\",\\\"community\\\":\\\"\\\",\\\"description\\\":\\\"TAGBILARAN-BRAS-VRRF\\\",\\\"created_at\\\":\\\"2026-08-01 11:18:58\\\",\\\"updated_at\\\":\\\"2026-08-04 20:13:05\\\",\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-04 20:13:05'),
(120, 1, 'admin', 'subscribers', 'add', 'Added subscriber KHRISTIAN CAMARILLO', NULL, '\"{\\\"id\\\":10,\\\"first_name\\\":\\\"KHRISTIAN\\\",\\\"middle_name\\\":\\\"\\\",\\\"last_name\\\":\\\"CAMARILLO\\\",\\\"suffix\\\":\\\"\\\",\\\"gender\\\":\\\"Female\\\",\\\"country\\\":\\\"Philippines\\\",\\\"email\\\":\\\"\\\",\\\"phone\\\":\\\"\\\",\\\"mobile_number\\\":\\\"\\\",\\\"secondary_mobile_number\\\":\\\"\\\",\\\"house_no\\\":\\\"\\\",\\\"street\\\":\\\"\\\",\\\"subdivision\\\":\\\"\\\",\\\"barangay\\\":\\\"MAYACABAC\\\",\\\"city\\\":\\\"TAGBILARAN CITY\\\",\\\"province\\\":\\\"BOHOL\\\",\\\"date_of_birth\\\":null,\\\"place_of_birth\\\":\\\"\\\",\\\"latitude\\\":null,\\\"longitude\\\":null,\\\"general_address\\\":\\\"TAMBLOT COGON, TAGBILARAN CITY, BOHOL\\\",\\\"client_type\\\":\\\"Residential\\\",\\\"branch_id\\\":21,\\\"plan_id\\\":null,\\\"zone_id\\\":null,\\\"node_id\\\":null,\\\"port_number\\\":null,\\\"expiration_date\\\":null,\\\"status\\\":\\\"pending\\\",\\\"notes\\\":\\\"\\\",\\\"additional_notes\\\":\\\"\\\",\\\"pppoe_username\\\":\\\"khristiancamarillo\\\",\\\"radius_password\\\":\\\"5440146447\\\",\\\"simultaneous_use\\\":1,\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-04 20:56:06\\\",\\\"updated_at\\\":\\\"2026-08-04 20:56:06\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-04 20:56:06'),
(121, 1, 'admin', 'nas', 'update', 'Updated NAS 10.100.0.252', '\"{\\\"id\\\":1,\\\"nasname\\\":\\\"10.100.0.1\\\",\\\"shortname\\\":\\\"TAGB-BRAS-01\\\",\\\"type\\\":\\\"mikrotik\\\",\\\"ports\\\":1812,\\\"secret\\\":\\\"testing123\\\",\\\"server\\\":\\\"\\\",\\\"community\\\":\\\"\\\",\\\"description\\\":\\\"TAGBILARAN-BRAS-VRRF\\\",\\\"created_at\\\":\\\"2026-08-01 11:18:58\\\",\\\"updated_at\\\":\\\"2026-08-04 20:13:05\\\",\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":1,\\\"nasname\\\":\\\"10.100.0.252\\\",\\\"shortname\\\":\\\"TAGB-BRAS-01\\\",\\\"type\\\":\\\"mikrotik\\\",\\\"ports\\\":1812,\\\"secret\\\":\\\"testing123\\\",\\\"server\\\":\\\"\\\",\\\"community\\\":\\\"\\\",\\\"description\\\":\\\"TAGBILARAN-BRAS-VRRF\\\",\\\"created_at\\\":\\\"2026-08-01 11:18:58\\\",\\\"updated_at\\\":\\\"2026-08-05 20:14:36\\\",\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-05 20:14:36'),
(122, 1, 'admin', 'olt_devices', 'update', 'Updated OLT device VSOL V1600GS-F (10.99.0.254)', '\"{\\\"id\\\":4,\\\"node_id\\\":null,\\\"model\\\":\\\"VSOL V1600GS-F\\\",\\\"device_type\\\":\\\"VSOL\\\",\\\"device_code\\\":\\\"\\\",\\\"management_ip\\\":\\\"10.99.0.254\\\",\\\"management_port\\\":23,\\\"management_protocol\\\":\\\"telnet\\\",\\\"snmp_version\\\":\\\"2c\\\",\\\"snmp_community\\\":null,\\\"ssh_username\\\":\\\"paul\\\",\\\"ssh_password\\\":\\\"Cartajena12!\\\",\\\"pon_port_count\\\":1,\\\"onu_max\\\":64,\\\"is_active\\\":1,\\\"poller_enabled\\\":1,\\\"last_polled_at\\\":\\\"2026-08-06 16:47:45\\\",\\\"last_poll_error\\\":null,\\\"note\\\":\\\"VSOL GPON OLT (V1.2.1). Telnet-only access: SSH and SNMP are disabled on the device. username\\\\\\/password = telnet login.\\\",\\\"created_at\\\":\\\"2026-08-07 00:45:20\\\",\\\"updated_at\\\":\\\"2026-08-07 00:47:45\\\",\\\"created_by\\\":null,\\\"updated_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null}\"', '\"{\\\"id\\\":4,\\\"node_id\\\":null,\\\"model\\\":\\\"VSOL V1600GS-F\\\",\\\"device_type\\\":\\\"VSOL\\\",\\\"device_code\\\":\\\"VSOL-OLT1\\\",\\\"management_ip\\\":\\\"10.99.0.254\\\",\\\"management_port\\\":23,\\\"management_protocol\\\":\\\"telnet\\\",\\\"snmp_version\\\":\\\"2c\\\",\\\"snmp_community\\\":null,\\\"ssh_username\\\":\\\"paul\\\",\\\"ssh_password\\\":\\\"Cartajena12!\\\",\\\"pon_port_count\\\":1,\\\"onu_max\\\":64,\\\"is_active\\\":1,\\\"poller_enabled\\\":1,\\\"last_polled_at\\\":\\\"2026-08-06 16:47:45\\\",\\\"last_poll_error\\\":null,\\\"note\\\":\\\"VSOL GPON OLT (V1.2.1). Telnet-only access: SSH and SNMP are disabled on the device. username\\\\\\/password = telnet login.\\\",\\\"created_at\\\":\\\"2026-08-07 00:45:20\\\",\\\"updated_at\\\":\\\"2026-08-07 15:20:10\\\",\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null}\"', '2026-08-07 15:20:10'),
(123, 1, 'admin', 'olt_devices', 'update', 'Updated OLT device VSOL V1600GS-F (10.99.0.254)', '\"{\\\"id\\\":4,\\\"node_id\\\":null,\\\"model\\\":\\\"VSOL V1600GS-F\\\",\\\"device_type\\\":\\\"VSOL\\\",\\\"device_code\\\":\\\"VSOL-OLT1\\\",\\\"management_ip\\\":\\\"10.99.0.254\\\",\\\"management_port\\\":23,\\\"management_protocol\\\":\\\"telnet\\\",\\\"snmp_version\\\":\\\"2c\\\",\\\"snmp_community\\\":null,\\\"ssh_username\\\":\\\"paul\\\",\\\"ssh_password\\\":\\\"Cartajena12!\\\",\\\"pon_port_count\\\":1,\\\"onu_max\\\":64,\\\"is_active\\\":1,\\\"poller_enabled\\\":1,\\\"last_polled_at\\\":\\\"2026-08-07 07:24:36\\\",\\\"last_poll_error\\\":null,\\\"note\\\":\\\"VSOL GPON OLT (V1.2.1). Telnet-only access: SSH and SNMP are disabled on the device. username\\\\\\/password = telnet login.\\\",\\\"created_at\\\":\\\"2026-08-07 00:45:20\\\",\\\"updated_at\\\":\\\"2026-08-07 15:24:36\\\",\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null}\"', '\"{\\\"id\\\":4,\\\"node_id\\\":null,\\\"model\\\":\\\"VSOL V1600GS-F\\\",\\\"device_type\\\":\\\"VSOL\\\",\\\"device_code\\\":\\\"VSOL-OLT1\\\",\\\"management_ip\\\":\\\"10.99.0.254\\\",\\\"management_port\\\":23,\\\"management_protocol\\\":\\\"telnet\\\",\\\"snmp_version\\\":\\\"2c\\\",\\\"snmp_community\\\":null,\\\"ssh_username\\\":\\\"paul\\\",\\\"ssh_password\\\":\\\"Cartajena12!\\\",\\\"pon_port_count\\\":1,\\\"onu_max\\\":128,\\\"is_active\\\":1,\\\"poller_enabled\\\":1,\\\"last_polled_at\\\":\\\"2026-08-07 07:24:36\\\",\\\"last_poll_error\\\":null,\\\"note\\\":\\\"VSOL GPON OLT (V1.2.1). Telnet-only access: SSH and SNMP are disabled on the device. username\\\\\\/password = telnet login.\\\",\\\"created_at\\\":\\\"2026-08-07 00:45:20\\\",\\\"updated_at\\\":\\\"2026-08-07 15:24:40\\\",\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null}\"', '2026-08-07 15:24:40'),
(129, 1, 'admin', 'subscribers', 'add', 'Tagged ONU VSOL V1600GS-F PON 1 / ONU 1 to subscriber PAUL JAMES MICULOB CARTAJENA JR', NULL, '{\"subscriber_id\":1,\"olt_id\":4,\"pon_port\":1,\"onu_index\":1,\"ont_serial\":\"GZTZ42b2d240\"}', '2026-08-07 20:51:52'),
(137, 1, 'admin', 'subscribers', 'add', 'Tagged ONU VSOL V1600GS-F PON 1 / ONU 2 to subscriber KHRISTIAN CAMARILLO', NULL, '{\"subscriber_id\":10,\"olt_id\":4,\"pon_port\":1,\"onu_index\":2,\"ont_serial\":\"HWTC8d135ea8\"}', '2026-08-07 21:31:12'),
(138, 1, 'admin', 'olt_devices', 'update', 'Updated OLT device VSOL V1600GS-F (10.99.0.254)', '\"{\\\"id\\\":4,\\\"node_id\\\":null,\\\"model\\\":\\\"VSOL V1600GS-F\\\",\\\"firmware_version\\\":\\\"\\\",\\\"device_type\\\":\\\"VSOL\\\",\\\"device_code\\\":\\\"VSOL-OLT1\\\",\\\"management_ip\\\":\\\"10.99.0.254\\\",\\\"management_port\\\":23,\\\"management_protocol\\\":\\\"telnet\\\",\\\"snmp_version\\\":\\\"2c\\\",\\\"snmp_community\\\":null,\\\"ssh_username\\\":\\\"paul\\\",\\\"ssh_password\\\":\\\"Cartajena12!\\\",\\\"pon_port_count\\\":1,\\\"onu_max\\\":128,\\\"is_active\\\":1,\\\"poller_enabled\\\":1,\\\"last_polled_at\\\":\\\"2026-08-07 13:36:27\\\",\\\"last_poll_error\\\":null,\\\"note\\\":\\\"VSOL GPON OLT (V1.2.1). Telnet-only access: SSH and SNMP are disabled on the device. username\\\\\\/password = telnet login.\\\",\\\"created_at\\\":\\\"2026-08-07 00:45:20\\\",\\\"updated_at\\\":\\\"2026-08-07 21:36:27\\\",\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null}\"', '\"{\\\"id\\\":4,\\\"node_id\\\":null,\\\"model\\\":\\\"VSOL V1600GS-F\\\",\\\"firmware_version\\\":\\\"1.2.1\\\",\\\"device_type\\\":\\\"VSOL\\\",\\\"device_code\\\":\\\"VSOL-OLT1\\\",\\\"management_ip\\\":\\\"10.99.0.254\\\",\\\"management_port\\\":23,\\\"management_protocol\\\":\\\"telnet\\\",\\\"snmp_version\\\":\\\"2c\\\",\\\"snmp_community\\\":null,\\\"ssh_username\\\":\\\"paul\\\",\\\"ssh_password\\\":\\\"Cartajena12!\\\",\\\"pon_port_count\\\":1,\\\"onu_max\\\":128,\\\"is_active\\\":1,\\\"poller_enabled\\\":1,\\\"last_polled_at\\\":\\\"2026-08-07 13:36:27\\\",\\\"last_poll_error\\\":null,\\\"note\\\":\\\"VSOL GPON OLT (V1.2.1). Telnet-only access: SSH and SNMP are disabled on the device. username\\\\\\/password = telnet login.\\\",\\\"created_at\\\":\\\"2026-08-07 00:45:20\\\",\\\"updated_at\\\":\\\"2026-08-07 21:46:13\\\",\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null}\"', '2026-08-07 21:46:13'),
(141, 1, 'admin', 'subscribers', 'add', 'Added subscriber MA JEAN PAREDES', NULL, '\"{\\\"id\\\":43,\\\"first_name\\\":\\\"MA JEAN\\\",\\\"middle_name\\\":\\\"\\\",\\\"last_name\\\":\\\"PAREDES\\\",\\\"suffix\\\":\\\"\\\",\\\"gender\\\":\\\"Female\\\",\\\"country\\\":\\\"Philippines\\\",\\\"email\\\":\\\"majeanparedes@gmail.com\\\",\\\"phone\\\":\\\"\\\",\\\"mobile_number\\\":\\\"0909950000\\\",\\\"secondary_mobile_number\\\":\\\"\\\",\\\"house_no\\\":\\\"\\\",\\\"street\\\":\\\"\\\",\\\"subdivision\\\":\\\"\\\",\\\"barangay\\\":\\\"MAYACABAC\\\",\\\"city\\\":\\\"TAGBILARAN CITY\\\",\\\"province\\\":\\\"BOHOL\\\",\\\"date_of_birth\\\":null,\\\"place_of_birth\\\":\\\"\\\",\\\"latitude\\\":null,\\\"longitude\\\":null,\\\"general_address\\\":\\\"TAMBLOT COGON, TAGBILARAN CITY, BOHOL\\\",\\\"client_type\\\":\\\"Residential\\\",\\\"branch_id\\\":21,\\\"plan_id\\\":null,\\\"zone_id\\\":null,\\\"node_id\\\":null,\\\"port_number\\\":null,\\\"expiration_date\\\":null,\\\"status\\\":\\\"pending\\\",\\\"notes\\\":\\\"\\\",\\\"additional_notes\\\":\\\"\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-07 22:14:56\\\",\\\"updated_at\\\":\\\"2026-08-07 22:14:56\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-07 22:14:56'),
(142, 1, 'admin', 'subscribers', 'add', 'Tagged ONU VSOL V1600GS-F PON 1 / ONU 3 to subscriber MA JEAN PAREDES', NULL, '{\"subscriber_id\":43,\"olt_id\":4,\"pon_port\":1,\"onu_index\":3,\"ont_serial\":\"FHTT99d176d0\"}', '2026-08-07 22:15:13'),
(143, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":null,\\\"port_number\\\":null,\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":null}\"', '\"{\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":null,\\\"port_number\\\":\\\"\\\",\\\"plan_id\\\":3}\"', '2026-08-07 22:17:09'),
(144, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":null,\\\"port_number\\\":\\\"\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":3}\"', '2026-08-07 22:17:19'),
(145, 1, 'admin', 'subscribers', 'update', 'Updated expiration date for MA JEAN PAREDES.', '\"{\\\"expiration_date\\\":null,\\\"status\\\":\\\"pending\\\"}\"', '\"{\\\"expiration_date\\\":\\\"2026-08-31\\\",\\\"status\\\":\\\"active\\\"}\"', '2026-08-07 22:17:32'),
(149, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":null,\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":3}\"', '2026-08-07 22:46:04'),
(151, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (AA:BB:CC:DD:EE:FF) to radcheck/radreply.', NULL, '{\"username\":\"AA:BB:CC:DD:EE:FF\",\"auth_type\":\"ipoe\",\"radcheck\":2,\"radreply\":1}', '2026-08-07 22:58:04'),
(152, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":3}\"', '2026-08-07 22:58:50'),
(153, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (majeanparedes) to radcheck/radreply.', NULL, '{\"username\":\"majeanparedes\",\"auth_type\":\"pppoe\",\"radcheck\":2,\"radreply\":1}', '2026-08-07 22:58:56'),
(155, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (majeanparedes) to radcheck/radreply.', NULL, '{\"username\":\"majeanparedes\",\"auth_type\":\"pppoe\",\"radcheck\":2,\"radreply\":1}', '2026-08-07 23:08:32'),
(156, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (majeanparedes) to radcheck/radreply.', NULL, '{\"username\":\"majeanparedes\",\"auth_type\":\"pppoe\",\"radcheck\":2,\"radreply\":1}', '2026-08-07 23:08:57'),
(157, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":3}\"', '2026-08-07 23:09:11'),
(158, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (AA:BB:CC:DD:EE:FF) to radcheck/radreply.', NULL, '{\"username\":\"AA:BB:CC:DD:EE:FF\",\"auth_type\":\"ipoe\",\"radcheck\":2,\"radreply\":1}', '2026-08-07 23:09:14'),
(179, 1, 'admin', 'internet_plans', 'update', 'Updated internet plan Fiber 100', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-07 23:42:47'),
(180, 1, 'admin', 'internet_plans', 'update', 'Updated internet plan Fiber 100', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-07 23:42:54'),
(181, 1, 'admin', 'internet_plans', 'update', 'Updated internet plan Fiber 100', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-07 23:43:58'),
(185, 1, 'admin', 'internet_plans', 'update', 'Updated internet plan Fiber 100', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-07 23:44:50'),
(186, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":3}\"', '2026-08-07 23:50:03'),
(187, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":4}\"', '2026-08-07 23:51:00'),
(194, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":4}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":3}\"', '2026-08-08 00:03:45'),
(195, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (AA:BB:CC:DD:EE:FF) to radcheck/radreply.', NULL, '{\"username\":\"AA:BB:CC:DD:EE:FF\",\"auth_type\":\"ipoe\",\"radcheck\":2,\"radreply\":4}', '2026-08-08 00:03:52'),
(196, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":3}\"', '2026-08-08 00:04:04'),
(197, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (majeanparedes) to radcheck/radreply.', NULL, '{\"username\":\"majeanparedes\",\"auth_type\":\"pppoe\",\"radcheck\":2,\"radreply\":4}', '2026-08-08 00:04:07'),
(201, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":3}\"', '2026-08-08 00:08:36'),
(202, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (majeanparedes) to radcheck/radreply.', NULL, '{\"username\":\"majeanparedes\",\"auth_type\":\"pppoe\",\"radcheck\":3,\"radreply\":4}', '2026-08-08 00:08:41'),
(203, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":3}\"', '2026-08-08 00:08:53'),
(204, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (AA:BB:CC:DD:EE:FF) to radcheck/radreply.', NULL, '{\"username\":\"AA:BB:CC:DD:EE:FF\",\"auth_type\":\"ipoe\",\"radcheck\":3,\"radreply\":4}', '2026-08-08 00:08:55'),
(205, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":3}\"', '2026-08-08 00:09:03'),
(206, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (AA:BB:CC:DD:EE:FF) to radcheck/radreply.', NULL, '{\"username\":\"AA:BB:CC:DD:EE:FF\",\"auth_type\":\"ipoe\",\"radcheck\":2,\"radreply\":4}', '2026-08-08 00:09:04'),
(207, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"AA:BB:CC:DD:EE:FF\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":3}\"', '2026-08-08 00:10:06'),
(208, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (58:AE:F1:D1:76:D3) to radcheck/radreply.', NULL, '{\"username\":\"58:AE:F1:D1:76:D3\",\"auth_type\":\"ipoe\",\"radcheck\":2,\"radreply\":4}', '2026-08-08 00:10:09'),
(212, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"port_number\\\":\\\"1\\\",\\\"plan_id\\\":3}\"', '2026-08-08 00:12:22'),
(213, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (58:AE:F1:D1:76:D3) to radcheck/radreply.', NULL, '{\"username\":\"58:AE:F1:D1:76:D3\",\"auth_type\":\"ipoe\",\"radcheck\":2,\"radreply\":3}', '2026-08-08 00:12:23'),
(230, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"plan_id\\\":3}\"', '2026-08-08 00:25:57'),
(231, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (58:AE:F1:D1:76:D3) to radcheck/radreply.', NULL, '{\"username\":\"58:AE:F1:D1:76:D3\",\"auth_type\":\"ipoe\",\"radcheck\":2,\"radreply\":3}', '2026-08-08 00:25:57'),
(232, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"plan_id\\\":3}\"', '2026-08-08 00:28:27'),
(233, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (58:AE:F1:D1:76:D3) to radcheck/radreply.', NULL, '{\"username\":\"58:AE:F1:D1:76:D3\",\"auth_type\":\"ipoe\",\"radcheck\":3,\"radreply\":3}', '2026-08-08 00:28:27'),
(234, 1, 'admin', 'internet_plans', 'update', 'Updated internet plan Fiber 100', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 00:29:10'),
(235, 1, 'admin', 'subscribers', 'update', 'Updated network details for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"node_id\\\":null,\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":null,\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":null,\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":null,\\\"plan_id\\\":3}\"', '2026-08-08 00:29:25'),
(236, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for PAUL JAMES MICULOB CARTAJENA JR (pauljamesmcartajena) to radcheck/radreply.', NULL, '{\"username\":\"pauljamesmcartajena\",\"auth_type\":\"pppoe\",\"radcheck\":2,\"radreply\":3}', '2026-08-08 00:29:25'),
(237, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"plan_id\\\":3}\"', '2026-08-08 00:29:42'),
(238, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (58:AE:F1:D1:76:D3) to radcheck/radreply.', NULL, '{\"username\":\"58:AE:F1:D1:76:D3\",\"auth_type\":\"ipoe\",\"radcheck\":3,\"radreply\":3}', '2026-08-08 00:29:42'),
(239, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"plan_id\\\":3}\"', '2026-08-08 00:32:43'),
(240, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (58:AE:F1:D1:76:D3) to radcheck/radreply.', NULL, '{\"username\":\"58:AE:F1:D1:76:D3\",\"auth_type\":\"ipoe\",\"radcheck\":3,\"radreply\":3}', '2026-08-08 00:32:43'),
(241, 1, 'admin', 'internet_plans', 'update', 'Updated internet plan Fiber 100', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 00:40:04'),
(242, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"plan_id\\\":3}\"', '2026-08-08 00:40:27'),
(243, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (58:AE:F1:D1:76:D3) to radcheck/radreply.', NULL, '{\"username\":\"58:AE:F1:D1:76:D3\",\"auth_type\":\"ipoe\",\"radcheck\":3,\"radreply\":3}', '2026-08-08 00:40:27'),
(244, 1, 'admin', 'internet_plans', 'update', 'Updated internet plan Fiber 100', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 00:42:09'),
(245, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"plan_id\\\":3}\"', '2026-08-08 00:42:29'),
(246, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (58:AE:F1:D1:76:D3) to radcheck/radreply.', NULL, '{\"username\":\"58:AE:F1:D1:76:D3\",\"auth_type\":\"ipoe\",\"radcheck\":3,\"radreply\":4}', '2026-08-08 00:42:29'),
(247, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"plan_id\\\":3}\"', '2026-08-08 00:45:10'),
(248, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (58:AE:F1:D1:76:D3) to radcheck/radreply.', NULL, '{\"username\":\"58:AE:F1:D1:76:D3\",\"auth_type\":\"ipoe\",\"radcheck\":2,\"radreply\":4}', '2026-08-08 00:45:10'),
(249, 1, 'admin', 'internet_plans', 'update', 'Updated internet plan Fiber 100', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 00:49:40'),
(250, 1, 'admin', 'internet_plans', 'update', 'Updated internet plan Fiber 100', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 00:49:51'),
(251, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"plan_id\\\":3}\"', '2026-08-08 00:50:06'),
(252, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (58:AE:F1:D1:76:D3) to radcheck/radreply.', NULL, '{\"username\":\"58:AE:F1:D1:76:D3\",\"auth_type\":\"ipoe\",\"radcheck\":2,\"radreply\":4}', '2026-08-08 00:50:06'),
(253, 1, 'admin', 'internet_plans', 'update', 'Updated internet plan Fiber 100', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 00:50:12'),
(254, 1, 'admin', 'internet_plans', 'update', 'Updated internet plan Fiber 100', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 00:50:23'),
(255, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"plan_id\\\":3}\"', '2026-08-08 00:51:56'),
(256, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (58:AE:F1:D1:76:D3) to radcheck/radreply.', NULL, '{\"username\":\"58:AE:F1:D1:76:D3\",\"auth_type\":\"ipoe\",\"radcheck\":3,\"radreply\":3}', '2026-08-08 00:51:56'),
(257, 1, 'admin', 'subscribers', 'update', 'Updated network details for MA JEAN PAREDES.', '\"{\\\"node_id\\\":30,\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"58:AE:F1:D1:76:D3\\\",\\\"pppoe_username\\\":\\\"majeanparedes\\\",\\\"radius_password\\\":\\\"7835730660\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"plan_id\\\":3}\"', '2026-08-08 00:52:49'),
(258, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for MA JEAN PAREDES (58:AE:F1:D1:76:D3) to radcheck/radreply.', NULL, '{\"username\":\"58:AE:F1:D1:76:D3\",\"auth_type\":\"ipoe\",\"radcheck\":3,\"radreply\":4}', '2026-08-08 00:52:49'),
(259, 1, 'admin', 'internet_plans', 'update', 'Updated internet plan Fiber 100', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"name\\\":\\\"Fiber 100\\\",\\\"speed\\\":\\\"100 Mbps\\\",\\\"monthly_fee\\\":\\\"2299.00\\\",\\\"description\\\":\\\"100 Mbps fiber broadband\\\",\\\"is_active\\\":1,\\\"created_by\\\":null,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-03 22:51:53\\\",\\\"updated_at\\\":\\\"2026-08-07 23:42:47\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 00:52:57'),
(260, 1, 'admin', 'subscribers', 'update', 'Updated location for MA JEAN PAREDES.', '\"{\\\"latitude\\\":null,\\\"longitude\\\":null}\"', '\"{\\\"latitude\\\":\\\"9.618559\\\",\\\"longitude\\\":\\\"123.864603\\\"}\"', '2026-08-08 00:54:19'),
(274, 1, 'admin', 'internal', 'add', 'Added IP configuration \"100.64.0.0/10\"', NULL, '\"{\\\"cidr\\\":\\\"100.64.0.0\\\\\\/10\\\",\\\"ip_range_from\\\":\\\"100.64.0.0.\\\",\\\"ip_range_to\\\":\\\"100.127.255.255\\\",\\\"notes\\\":\\\"Used for CGNAT\\\"}\"', '2026-08-08 10:32:29'),
(275, 1, 'admin', 'ping_monitor', 'add', 'Added ping target \"RESIDENTIAL\"', NULL, '\"{\\\"name\\\":\\\"RESIDENTIAL\\\",\\\"target\\\":\\\"100.64.0.1\\\",\\\"packet_count\\\":10,\\\"interval_seconds\\\":20,\\\"timeout_action\\\":null,\\\"success_action\\\":null,\\\"is_active\\\":1}\"', '2026-08-08 10:35:27'),
(276, 1, 'admin', 'ping_monitor', 'delete', 'Deleted ping target \"RESIDENTIAL\"', '\"{\\\"id\\\":9,\\\"name\\\":\\\"RESIDENTIAL\\\",\\\"target\\\":\\\"100.64.0.1\\\",\\\"packet_count\\\":10,\\\"interval_seconds\\\":20,\\\"timeout_action\\\":null,\\\"success_action\\\":null,\\\"is_active\\\":1,\\\"last_status\\\":\\\"online\\\",\\\"last_checked_at\\\":\\\"2026-08-08 02:35:38\\\",\\\"last_change_at\\\":\\\"2026-08-08 02:35:38\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-08 10:35:27\\\",\\\"updated_at\\\":\\\"2026-08-08 10:35:38\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', NULL, '2026-08-08 10:36:04'),
(277, 1, 'admin', 'internal', 'add', 'Added IP configuration note \"100.64.0.0/16\"', NULL, '\"{\\\"ip_configuration_id\\\":6,\\\"cidr\\\":\\\"100.64.0.0\\\\\\/16\\\",\\\"ip_range_from\\\":\\\"100.64.0.0\\\",\\\"ip_range_to\\\":\\\"100.64.255.255\\\",\\\"notes\\\":\\\"VLAN 10 - RESIDENTIALS\\\"}\"', '2026-08-08 11:03:59'),
(278, 1, 'admin', 'internal', 'add', 'Added IP configuration note \"100.75.0.0/16\"', NULL, '\"{\\\"ip_configuration_id\\\":6,\\\"cidr\\\":\\\"100.75.0.0\\\\\\/16\\\",\\\"ip_range_from\\\":\\\"100.75.0.0\\\",\\\"ip_range_to\\\":\\\"100.75.255.255\\\",\\\"notes\\\":\\\"VLAN20 - BUSINESS\\\"}\"', '2026-08-08 11:07:29'),
(284, 1, 'admin', 'subscribers', 'update', 'Updated location for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"latitude\\\":\\\"14.5688000\\\",\\\"longitude\\\":\\\"121.0827000\\\"}\"', '\"{\\\"latitude\\\":\\\"9.613116\\\",\\\"longitude\\\":\\\"123.8674\\\"}\"', '2026-08-08 11:51:18'),
(285, 1, 'admin', 'zones', 'add', 'Added zone Dauis-Mayacabac-P1', NULL, '\"{\\\"id\\\":17,\\\"zone_code\\\":\\\"Dauis-Mayacabac-P1\\\",\\\"zone_description\\\":\\\"\\\",\\\"created_at\\\":null,\\\"updated_at\\\":null,\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 11:51:47'),
(286, 1, 'admin', 'zones', 'update', 'Updated zone DM-P1', '\"{\\\"id\\\":17,\\\"zone_code\\\":\\\"Dauis-Mayacabac-P1\\\",\\\"zone_description\\\":\\\"\\\",\\\"created_at\\\":null,\\\"updated_at\\\":null,\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":17,\\\"zone_code\\\":\\\"DM-P1\\\",\\\"zone_description\\\":\\\"\\\",\\\"created_at\\\":null,\\\"updated_at\\\":null,\\\"created_by\\\":1,\\\"updated_by\\\":1,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 11:52:03'),
(287, 1, 'admin', 'subscribers', 'update', 'Updated zone for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"zone_id\\\":null}\"', '\"{\\\"zone_id\\\":17}\"', '2026-08-08 11:52:14'),
(288, 1, 'admin', 'subscribers', 'update', 'Updated network details for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"node_id\\\":null,\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":null,\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":null,\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":31,\\\"plan_id\\\":3}\"', '2026-08-08 11:52:59'),
(289, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for PAUL JAMES MICULOB CARTAJENA JR (pauljamesmcartajena) to radcheck/radreply.', NULL, '{\"username\":\"pauljamesmcartajena\",\"auth_type\":\"pppoe\",\"radcheck\":3,\"radreply\":4}', '2026-08-08 11:52:59'),
(290, 1, 'admin', 'subscribers', 'update', 'Updated expiration date for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"expiration_date\\\":null,\\\"status\\\":\\\"pending\\\"}\"', '\"{\\\"expiration_date\\\":\\\"2026-09-01\\\",\\\"status\\\":\\\"active\\\"}\"', '2026-08-08 11:53:12'),
(291, 1, 'admin', 'sms_gateway', 'add', 'Added SMS template Fiber Issue', NULL, '\"{\\\"id\\\":3,\\\"template_name\\\":\\\"Fiber Issue\\\",\\\"body\\\":\\\"Good Day. Automated message from DALink. A Fiber cable issue is detected in your area. On-going troubleshooting and repair is on-going. Thank you.\\\",\\\"is_active\\\":1,\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-08 12:00:54\\\",\\\"updated_at\\\":\\\"2026-08-08 12:00:54\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 12:00:54'),
(292, 1, 'admin', 'sms_gateway', 'add', 'Added SMS template Repair Ticket', NULL, '\"{\\\"id\\\":4,\\\"template_name\\\":\\\"Repair Ticket\\\",\\\"body\\\":\\\"A repair ticket is issued in your name. Thank you\\\",\\\"is_active\\\":1,\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-08 12:01:44\\\",\\\"updated_at\\\":\\\"2026-08-08 12:01:44\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 12:01:44'),
(293, 1, 'admin', 'sms_gateway', 'update', 'Updated SMS gateway configuration (Traccar SMS Gateway)', NULL, '\"{\\\"id\\\":4,\\\"gateway_name\\\":\\\"Traccar SMS Gateway\\\",\\\"gateway_url\\\":\\\"http:\\\\\\/\\\\\\/192.168.1.100:8082\\\\\\/\\\",\\\"auth_token\\\":\\\"\\\",\\\"username\\\":\\\"admin\\\",\\\"password\\\":\\\"admin123\\\",\\\"sms_template\\\":\\\"\\\",\\\"is_active\\\":1,\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-08 12:02:36\\\",\\\"updated_at\\\":\\\"2026-08-08 12:02:36\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 12:02:36'),
(294, 1, 'admin', 'sms_gateway', 'add', 'Sent SMS to 2 recipient(s) via bulk send: 0 sent, 2 failed', NULL, '\"{\\\"recipients\\\":[\\\"+639099575101\\\",\\\"+639926330882\\\"],\\\"sent\\\":0,\\\"failed\\\":2}\"', '2026-08-08 12:03:20'),
(295, 1, 'admin', 'zones', 'update', 'Updated zone DM-P1', '\"{\\\"id\\\":17,\\\"zone_code\\\":\\\"DM-P1\\\",\\\"zone_description\\\":\\\"\\\",\\\"created_at\\\":null,\\\"updated_at\\\":null,\\\"created_by\\\":1,\\\"updated_by\\\":1,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":17,\\\"zone_code\\\":\\\"DM-P1\\\",\\\"zone_description\\\":\\\"DAUIS-MAYACABAC PUROK 1\\\",\\\"created_at\\\":null,\\\"updated_at\\\":null,\\\"created_by\\\":1,\\\"updated_by\\\":1,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-08 12:05:17'),
(301, 1, 'admin', 'database_backups', 'add', 'Created database backup noxradius_20260808_050111_mysql.sql (46 tables, 153.6 KB)', NULL, '{\"file_name\":\"noxradius_20260808_050111_mysql.sql\",\"size\":157281,\"tables\":46}', '2026-08-08 13:01:11'),
(304, 1, 'admin', 'sms_gateway', 'add', 'Sent SMS to 2 recipient(s) via bulk send: 0 sent, 2 failed', NULL, '\"{\\\"recipients\\\":[\\\"+639099575101\\\",\\\"+639926330882\\\"],\\\"sent\\\":0,\\\"failed\\\":2}\"', '2026-08-08 13:08:26'),
(329, 1, 'admin', 'subscribers', 'update', 'Updated network details for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"node_id\\\":31,\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":null,\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":31,\\\"plan_id\\\":3}\"', '2026-08-08 14:13:14'),
(330, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for PAUL JAMES MICULOB CARTAJENA JR (98:A9:42:B2:D2:40) to radcheck/radreply.', NULL, '{\"username\":\"98:A9:42:B2:D2:40\",\"auth_type\":\"ipoe\",\"radcheck\":2,\"radreply\":4}', '2026-08-08 14:13:14'),
(369, 1, 'admin', 'subscribers', 'update', 'Updated zone for MA JEAN PAREDES.', '\"{\\\"zone_id\\\":null}\"', '\"{\\\"zone_id\\\":17}\"', '2026-08-08 15:46:16'),
(370, 1, 'admin', 'subscribers', 'update', 'Updated network details for KHRISTIAN CAMARILLO.', '\"{\\\"node_id\\\":null,\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":null,\\\"pppoe_username\\\":\\\"khristiancamarillo\\\",\\\"radius_password\\\":\\\"5440146447\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":null}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":null,\\\"pppoe_username\\\":\\\"khristiancamarillo\\\",\\\"radius_password\\\":\\\"5440146447\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":30,\\\"plan_id\\\":null}\"', '2026-08-08 16:17:58'),
(371, 1, 'admin', 'subscribers', 'update', 'Updated expiration date for KHRISTIAN CAMARILLO.', '\"{\\\"expiration_date\\\":null,\\\"status\\\":\\\"pending\\\"}\"', '\"{\\\"expiration_date\\\":\\\"2026-09-01\\\",\\\"status\\\":\\\"active\\\"}\"', '2026-08-08 16:18:06'),
(377, 1, 'admin', 'nodes', 'update', 'Updated node NAP', '\"{\\\"id\\\":30,\\\"parent_id\\\":null,\\\"name\\\":\\\"NAP\\\",\\\"type\\\":\\\"Access Point\\\",\\\"ports\\\":null,\\\"in_reading\\\":null,\\\"out_reading\\\":null,\\\"port_reading\\\":null,\\\"latitude\\\":\\\"14.5682090\\\",\\\"longitude\\\":\\\"121.0828430\\\",\\\"coverage_m\\\":\\\"300.00\\\",\\\"line_color\\\":\\\"#2563eb\\\",\\\"is_active\\\":1,\\\"is_approved\\\":1,\\\"note\\\":\\\"San Miguel\\\\r\\\\nPasig, Metro Manila\\\\r\\\\n14.568209, 121.082843\\\",\\\"created_at\\\":\\\"2026-08-01 11:26:26\\\",\\\"updated_at\\\":\\\"2026-08-04 19:51:24\\\",\\\"created_by\\\":1,\\\"updated_by\\\":1,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":30,\\\"parent_id\\\":null,\\\"name\\\":\\\"NAP\\\",\\\"type\\\":\\\"Access Point\\\",\\\"ports\\\":null,\\\"in_reading\\\":\\\"13.00\\\",\\\"out_reading\\\":\\\"15.00\\\",\\\"port_reading\\\":14,\\\"latitude\\\":\\\"14.5682090\\\",\\\"longitude\\\":\\\"121.0828430\\\",\\\"coverage_m\\\":\\\"300.00\\\",\\\"line_color\\\":\\\"#2563eb\\\",\\\"is_active\\\":1,\\\"is_approved\\\":1,\\\"note\\\":\\\"San Miguel\\\\r\\\\nPasig, Metro Manila\\\\r\\\\n14.568209, 121.082843\\\",\\\"created_at\\\":\\\"2026-08-01 11:26:26\\\",\\\"updated_at\\\":\\\"2026-08-09 00:24:27\\\",\\\"created_by\\\":1,\\\"updated_by\\\":1,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-09 00:24:27'),
(399, 1, 'admin', 'database_backups', 'add', 'Created database backup noxradius_20260808_162936_mysql.sql (47 tables, 176.1 KB)', NULL, '{\"file_name\":\"noxradius_20260808_162936_mysql.sql\",\"size\":180288,\"tables\":47}', '2026-08-09 00:29:36'),
(466, 1, 'admin', 'employees', 'add', 'Added employee GIANNY ARANA', NULL, '\"{\\\"id\\\":8,\\\"branch_id\\\":21,\\\"user_id\\\":32,\\\"first_name\\\":\\\"GIANNY\\\",\\\"last_name\\\":\\\"ARANA\\\",\\\"email\\\":\\\"giannyarana982@gmail.com\\\",\\\"phone\\\":\\\"09636458988\\\",\\\"position\\\":\\\"Technician\\\",\\\"status\\\":\\\"active\\\",\\\"created_at\\\":\\\"2026-08-10 18:57:53\\\",\\\"updated_at\\\":\\\"2026-08-10 18:57:54\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-10 18:57:54'),
(467, 1, 'admin', 'tickets', 'add', 'Created ticket #90: Repair - KHRISTIAN CAMARILLO', NULL, '\"{\\\"id\\\":90,\\\"subscriber_id\\\":10,\\\"subject\\\":\\\"Repair - KHRISTIAN CAMARILLO\\\",\\\"description\\\":\\\"dasdas\\\",\\\"status\\\":\\\"open\\\",\\\"priority\\\":\\\"medium\\\",\\\"category\\\":\\\"technical\\\",\\\"type\\\":\\\"repair\\\",\\\"scheduled_at\\\":\\\"2026-08-10 18:58:00\\\",\\\"contact_person\\\":null,\\\"contact_number\\\":null,\\\"address\\\":null,\\\"branch_id\\\":21,\\\"plan_id\\\":null,\\\"remarks\\\":null,\\\"agent_name\\\":null,\\\"assigned_to\\\":8,\\\"resolved_at\\\":null,\\\"created_at\\\":\\\"2026-08-10 18:58:34\\\",\\\"updated_at\\\":\\\"2026-08-10 18:58:34\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-10 18:58:34'),
(480, 32, 'technician', 'tickets', 'update', 'Health check on ticket #90: 0 online, 0 offline, 1 no data', NULL, '{\"ticket_id\":90,\"online\":0,\"offline\":0,\"no_data\":1,\"checked_at\":\"2026-08-10 11:22:14\"}', '2026-08-10 19:22:14'),
(506, 1, 'admin', 'tickets', 'add', 'Created ticket #165: Repair - PAUL JAMES CARTAJENA', NULL, '\"{\\\"id\\\":165,\\\"subscriber_id\\\":1,\\\"subject\\\":\\\"Repair - PAUL JAMES CARTAJENA\\\",\\\"description\\\":\\\"Repair - LOS in Zone DM-P1 (2 subscribers)\\\",\\\"status\\\":\\\"open\\\",\\\"priority\\\":\\\"medium\\\",\\\"category\\\":\\\"\\\",\\\"type\\\":\\\"repair\\\",\\\"scheduled_at\\\":null,\\\"contact_person\\\":null,\\\"contact_number\\\":null,\\\"address\\\":null,\\\"branch_id\\\":21,\\\"plan_id\\\":null,\\\"remarks\\\":null,\\\"agent_name\\\":null,\\\"assigned_to\\\":8,\\\"resolved_at\\\":null,\\\"created_at\\\":\\\"2026-08-10 21:10:47\\\",\\\"updated_at\\\":\\\"2026-08-10 21:10:47\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_by\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-10 21:10:47'),
(539, 1, 'admin', 'nas_profile', 'add', 'Added PPP profile res-profle on NAS 10.100.0.252', NULL, '\"{\\\"id\\\":3,\\\"nas_id\\\":1,\\\"name\\\":\\\"res-profle\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-11 22:05:19\\\",\\\"updated_at\\\":\\\"2026-08-11 22:05:19\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-11 22:05:19'),
(540, 1, 'admin', 'nas_profile', 'add', 'Added PPP profile biz-profile on NAS 10.100.0.252', NULL, '\"{\\\"id\\\":4,\\\"nas_id\\\":1,\\\"name\\\":\\\"biz-profile\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-11 22:05:26\\\",\\\"updated_at\\\":\\\"2026-08-11 22:05:26\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-11 22:05:26'),
(541, 1, 'admin', 'nas_profile', 'add', 'Added PPP profile biz-profile on NAS 10.100.0.252', NULL, '\"{\\\"id\\\":5,\\\"nas_id\\\":1,\\\"name\\\":\\\"biz-profile\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-11 22:05:27\\\",\\\"updated_at\\\":\\\"2026-08-11 22:05:27\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-11 22:05:27'),
(542, 1, 'admin', 'nas_profile', 'delete', 'Deleted PPP profile biz-profile on NAS #1', '\"{\\\"id\\\":5,\\\"nas_id\\\":1,\\\"name\\\":\\\"biz-profile\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-11 22:05:27\\\",\\\"updated_at\\\":\\\"2026-08-11 22:05:27\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', NULL, '2026-08-11 22:05:36'),
(543, 1, 'admin', 'nas_profile', 'update', 'Updated PPP profile res-profile on NAS 10.100.0.252', '\"{\\\"id\\\":3,\\\"nas_id\\\":1,\\\"name\\\":\\\"res-profle\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-11 22:05:19\\\",\\\"updated_at\\\":\\\"2026-08-11 22:05:19\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '\"{\\\"id\\\":3,\\\"nas_id\\\":1,\\\"name\\\":\\\"res-profile\\\",\\\"created_by\\\":1,\\\"updated_by\\\":1,\\\"created_at\\\":\\\"2026-08-11 22:05:19\\\",\\\"updated_at\\\":\\\"2026-08-11 22:05:41\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-11 22:05:41'),
(544, 1, 'admin', 'nas', 'add', 'Added NAS 10.70.10.91', NULL, '\"{\\\"id\\\":3,\\\"nasname\\\":\\\"10.70.10.91\\\",\\\"shortname\\\":\\\"GEORGE_TAN_LIM_TSE\\\",\\\"type\\\":\\\"mikrotik\\\",\\\"ports\\\":1812,\\\"secret\\\":\\\"secret\\\",\\\"server\\\":\\\"\\\",\\\"community\\\":\\\"\\\",\\\"login_protocol\\\":\\\"telnet\\\",\\\"login_username\\\":\\\"paul\\\",\\\"login_password\\\":\\\"..\\\",\\\"description\\\":\\\"HexS\\\",\\\"created_at\\\":\\\"2026-08-11 22:55:08\\\",\\\"updated_at\\\":\\\"2026-08-11 22:55:08\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-11 22:55:08'),
(545, 1, 'admin', 'subscribers', 'update', 'Updated network details for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"node_id\\\":31,\\\"auth_type\\\":\\\"ipoe\\\",\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"auth_field\\\":\\\"radius\\\",\\\"device_nas_id\\\":null,\\\"ppp_profile_id\\\":null,\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":31,\\\"plan_id\\\":3}\"', '2026-08-11 23:05:03'),
(546, 1, 'admin', 'subscribers', 'update', 'Updated network details for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"node_id\\\":31,\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":31,\\\"plan_id\\\":3}\"', '2026-08-11 23:05:11'),
(547, 1, 'admin', 'subscribers', 'update', 'Pushed RADIUS configuration for PAUL JAMES MICULOB CARTAJENA JR (pauljamesmcartajena) to radcheck/radreply.', NULL, '{\"username\":\"pauljamesmcartajena\",\"auth_type\":\"pppoe\",\"radcheck\":3,\"radreply\":4}', '2026-08-11 23:05:11'),
(548, 1, 'admin', 'subscribers', 'update', 'Updated network details for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"node_id\\\":31,\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":31,\\\"plan_id\\\":3}\"', '2026-08-11 23:13:05'),
(549, 1, 'admin', 'subscribers', 'update', 'Failed to push PPP secret to NAS 10.70.10.91 for PAUL JAMES MICULOB CARTAJENA JR: Telnet login to 10.70.10.91 was not accepted (bad username or password).', NULL, '{\"command\":\"\\/ppp\\/secret\\/add name=pauljamesmcartajena password=9365494845 profile=default\"}', '2026-08-11 23:13:35'),
(550, 1, 'admin', 'subscribers', 'update', 'Updated network details for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"node_id\\\":31,\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":31,\\\"plan_id\\\":3}\"', '2026-08-11 23:14:35'),
(551, 1, 'admin', 'subscribers', 'update', 'Failed to push PPP secret to NAS 10.70.10.91 for PAUL JAMES MICULOB CARTAJENA JR: Telnet login to 10.70.10.91 was not accepted (bad username or password).', NULL, '{\"command\":\"\\/ppp\\/secret\\/add name=pauljamesmcartajena password=9365494845 profile=default\"}', '2026-08-11 23:15:05'),
(552, 1, 'admin', 'subscribers', 'update', 'Updated network details for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"node_id\\\":31,\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":31,\\\"plan_id\\\":3}\"', '2026-08-11 23:15:10'),
(553, 1, 'admin', 'subscribers', 'update', 'Failed to push PPP secret to NAS 10.70.10.91 for PAUL JAMES MICULOB CARTAJENA JR: Telnet login to 10.70.10.91 was not accepted (bad username or password).', NULL, '{\"command\":\"\\/ppp\\/secret\\/add name=pauljamesmcartajena password=9365494845 profile=default\"}', '2026-08-11 23:15:40'),
(554, 1, 'admin', 'subscribers', 'update', 'Updated network details for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"node_id\\\":31,\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":31,\\\"plan_id\\\":3}\"', '2026-08-11 23:16:00'),
(555, 1, 'admin', 'subscribers', 'update', 'Failed to push PPP secret to NAS 10.70.10.91 for PAUL JAMES MICULOB CARTAJENA JR: Telnet login to 10.70.10.91 was not accepted (bad username or password).', NULL, '{\"command\":\"\\/ppp\\/secret\\/add name=pauljamesmcartajena password=9365494845 profile=default\"}', '2026-08-11 23:16:30'),
(556, 1, 'admin', 'subscribers', 'update', 'Updated network details for PAUL JAMES MICULOB CARTAJENA JR.', '\"{\\\"node_id\\\":31,\\\"auth_type\\\":\\\"pppoe\\\",\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"plan_id\\\":3}\"', '\"{\\\"auth_type\\\":\\\"pppoe\\\",\\\"auth_field\\\":\\\"device\\\",\\\"device_nas_id\\\":3,\\\"ppp_profile_id\\\":null,\\\"mac_address\\\":\\\"98:A9:42:B2:D2:40\\\",\\\"pppoe_username\\\":\\\"pauljamesmcartajena\\\",\\\"radius_password\\\":\\\"9365494845\\\",\\\"simultaneous_use\\\":1,\\\"node_id\\\":31,\\\"plan_id\\\":3}\"', '2026-08-11 23:19:30'),
(557, 1, 'admin', 'subscribers', 'update', 'Failed to push PPP secret to NAS 10.70.10.91 for PAUL JAMES MICULOB CARTAJENA JR: Telnet login to 10.70.10.91 was not accepted (bad username or password).', NULL, '{\"command\":\"\\/ppp\\/secret\\/add name=pauljamesmcartajena password=9365494845 profile=default\"}', '2026-08-11 23:20:00');

--
-- Table: branches
--
DROP TABLE IF EXISTS `branches`;
CREATE TABLE `branches` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `city` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_branches_code` (`code`),
  KEY `idx_branches_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `branches` (`id`, `name`, `code`, `address`, `city`, `status`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(21, 'Main Office', 'MAIN', '123 National Highway', 'Cagayan de Oro City', 'active', '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL, NULL, NULL),
(22, 'North Branch', 'NORTH', '456 Mabini St.', 'Malaybalay City', 'active', '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL, NULL, NULL),
(23, 'South Branch', 'SOUTH', '789 Rizal Ave.', 'Davao City', 'active', '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL, NULL, NULL);

--
-- Table: cron_job_runs
--
DROP TABLE IF EXISTS `cron_job_runs`;
CREATE TABLE `cron_job_runs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `script_key` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `script_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('success','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'success',
  `output` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `error_message` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration_ms` int unsigned DEFAULT NULL,
  `ran_by` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cron_job_runs_script` (`script_key`),
  KEY `idx_cron_job_runs_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cron_job_runs` (`id`, `script_key`, `script_name`, `status`, `output`, `error_message`, `duration_ms`, `ran_by`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(5, 'ping:9', 'RESIDENTIAL', 'success', '10 packets sent, 10 received (0% loss) — online', NULL, 9187, 1, 1, NULL, '2026-08-08 10:35:38', '2026-08-08 10:35:38', NULL, NULL, NULL),
(8, 'olt_onu_status', 'OLT ONU Status Poller', 'failed', '[Sat Aug 08 13:44:39.015395 2026] [mpm_winnt:crit] [pid 16372:tid 436] AH02965: Child: Unable to retrieve my generation from the parent', 'Script exited with code 3: [Sat Aug 08 13:44:39.015395 2026] [mpm_winnt:crit] [pid 16372:tid 436] AH02965: Child: Unable to retrieve my generation from the parent', 399, 1, 1, NULL, '2026-08-08 13:44:39', '2026-08-08 13:44:39', NULL, NULL, NULL),
(9, 'olt_onu_status', 'OLT ONU Status Poller', 'failed', '[Sat Aug 08 13:44:42.355721 2026] [mpm_winnt:crit] [pid 312:tid 428] AH02965: Child: Unable to retrieve my generation from the parent', 'Script exited with code 3: [Sat Aug 08 13:44:42.355721 2026] [mpm_winnt:crit] [pid 312:tid 428] AH02965: Child: Unable to retrieve my generation from the parent', 459, 1, 1, NULL, '2026-08-08 13:44:42', '2026-08-08 13:44:42', NULL, NULL, NULL),
(10, 'olt_onu_status', 'OLT ONU Status Poller', 'failed', '[Sat Aug 08 13:44:48.486714 2026] [mpm_winnt:crit] [pid 12864:tid 428] AH02965: Child: Unable to retrieve my generation from the parent', 'Script exited with code 3: [Sat Aug 08 13:44:48.486714 2026] [mpm_winnt:crit] [pid 12864:tid 428] AH02965: Child: Unable to retrieve my generation from the parent', 457, 1, 1, NULL, '2026-08-08 13:44:48', '2026-08-08 13:44:48', NULL, NULL, NULL),
(11, 'olt_onu_status', 'OLT ONU Status Poller', 'failed', '[Sat Aug 08 13:45:09.278731 2026] [mpm_winnt:crit] [pid 15236:tid 428] AH02965: Child: Unable to retrieve my generation from the parent', 'Script exited with code 3: [Sat Aug 08 13:45:09.278731 2026] [mpm_winnt:crit] [pid 15236:tid 428] AH02965: Child: Unable to retrieve my generation from the parent', 357, 1, 1, NULL, '2026-08-08 13:45:09', '2026-08-08 13:45:09', NULL, NULL, NULL),
(12, 'gps_sync', 'GPS Sync', 'success', NULL, NULL, 79, NULL, NULL, NULL, '2026-08-08 13:49:20', '2026-08-08 13:49:20', NULL, NULL, NULL),
(13, 'reminders', 'Reminders', 'success', NULL, NULL, 57, NULL, NULL, NULL, '2026-08-08 13:49:20', '2026-08-08 13:49:20', NULL, NULL, NULL),
(14, 'olt_onu_status', 'OLT ONU Status Poller', 'success', '[2026-08-08 05:51:59] OLT ONU status poller single pass started.\n[2026-08-08 05:52:06] Polled 1 OLT(s), 2 ONU row(s) updated, 1 alert(s) created, 0 alert(s) resolved.', NULL, 6952, NULL, NULL, NULL, '2026-08-08 13:52:06', '2026-08-08 13:52:06', NULL, NULL, NULL),
(20, 'gps_sync', 'GPS Sync', 'success', NULL, NULL, 90, NULL, NULL, NULL, '2026-08-08 13:54:24', '2026-08-08 13:54:24', NULL, NULL, NULL),
(21, 'olt_onu_status', 'OLT ONU Status Poller', 'success', '[2026-08-08 05:57:24] OLT ONU status poller single pass started.\n[2026-08-08 05:57:31] Polled 1 OLT(s), 2 ONU row(s) updated, 0 alert(s) created, 0 alert(s) resolved.', NULL, 7216, NULL, NULL, NULL, '2026-08-08 13:57:31', '2026-08-08 13:57:31', NULL, NULL, NULL),
(22, 'gps_sync', 'GPS Sync', 'success', NULL, NULL, 97, NULL, NULL, NULL, '2026-08-08 13:59:24', '2026-08-08 13:59:24', NULL, NULL, NULL),
(23, 'olt_onu_status', 'OLT ONU Status Poller', 'success', '[2026-08-08 06:03:24] OLT ONU status poller single pass started.\n[2026-08-08 06:03:30] Polled 1 OLT(s), 2 ONU row(s) updated, 0 alert(s) created, 0 alert(s) resolved.', NULL, 6728, NULL, NULL, NULL, '2026-08-08 14:03:30', '2026-08-08 14:03:30', NULL, NULL, NULL),
(24, 'gps_sync', 'GPS Sync', 'success', NULL, NULL, 70, NULL, NULL, NULL, '2026-08-08 14:04:24', '2026-08-08 14:04:24', NULL, NULL, NULL),
(25, 'gps_sync', 'GPS Sync', 'success', NULL, NULL, 92, NULL, NULL, NULL, '2026-08-08 14:09:24', '2026-08-08 14:09:24', NULL, NULL, NULL),
(26, 'olt_onu_status', 'OLT ONU Status Poller', 'success', '[2026-08-08 06:09:24] OLT ONU status poller single pass started.\n[2026-08-08 06:09:31] Polled 1 OLT(s), 2 ONU row(s) updated, 0 alert(s) created, 0 alert(s) resolved.', NULL, 6815, NULL, NULL, NULL, '2026-08-08 14:09:31', '2026-08-08 14:09:31', NULL, NULL, NULL),
(30, 'gps_sync', 'GPS Sync', 'success', NULL, NULL, 81, NULL, NULL, NULL, '2026-08-08 14:14:24', '2026-08-08 14:14:24', NULL, NULL, NULL),
(31, 'olt_onu_status', 'OLT ONU Status Poller', 'success', '[2026-08-08 06:15:24] OLT ONU status poller single pass started.\n[2026-08-08 06:15:31] Polled 1 OLT(s), 2 ONU row(s) updated, 0 alert(s) created, 0 alert(s) resolved.', NULL, 6871, NULL, NULL, NULL, '2026-08-08 14:15:31', '2026-08-08 14:15:31', NULL, NULL, NULL),
(32, 'gps_sync', 'GPS Sync', 'success', NULL, NULL, 80, NULL, NULL, NULL, '2026-08-08 14:19:24', '2026-08-08 14:19:24', NULL, NULL, NULL),
(33, 'olt_onu_status', 'OLT ONU Status Poller', 'success', '[2026-08-08 06:21:24] OLT ONU status poller single pass started.\n[2026-08-08 06:21:31] Polled 1 OLT(s), 2 ONU row(s) updated, 1 alert(s) created, 0 alert(s) resolved.', NULL, 6859, NULL, NULL, NULL, '2026-08-08 14:21:31', '2026-08-08 14:21:31', NULL, NULL, NULL),
(34, 'gps_sync', 'GPS Sync', 'success', NULL, NULL, 103, NULL, NULL, NULL, '2026-08-08 14:24:24', '2026-08-08 14:24:24', NULL, NULL, NULL),
(38, 'olt_onu_status', 'OLT ONU Status Poller', 'success', '[2026-08-08 06:27:24] OLT ONU status poller single pass started.\n[2026-08-08 06:27:31] Polled 1 OLT(s), 2 ONU row(s) updated, 0 alert(s) created, 0 alert(s) resolved.', NULL, 6903, NULL, NULL, NULL, '2026-08-08 14:27:31', '2026-08-08 14:27:31', NULL, NULL, NULL),
(42, 'gps_sync', 'GPS Sync', 'success', NULL, NULL, 86, NULL, NULL, NULL, '2026-08-08 14:29:24', '2026-08-08 14:29:24', NULL, NULL, NULL);

--
-- Table: cron_jobs
--
DROP TABLE IF EXISTS `cron_jobs`;
CREATE TABLE `cron_jobs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `job_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `command` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `schedule` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cron_jobs_deleted` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: db_backups
--
DROP TABLE IF EXISTS `db_backups`;
CREATE TABLE `db_backups` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `file_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` int unsigned NOT NULL DEFAULT '0',
  `table_count` int unsigned NOT NULL DEFAULT '0',
  `format` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'mysql',
  `status` enum('success','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'success',
  `notes` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_db_backups_created` (`created_at`),
  KEY `idx_db_backups_status` (`status`),
  KEY `idx_db_backups_deleted` (`deleted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `db_backups` (`id`, `file_name`, `file_path`, `file_size`, `table_count`, `format`, `status`, `notes`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(5, 'noxradius_20260808_050111_mysql.sql', 'C:\\laragon\\www\\NoxRadius\\resources\\uploads\\backups\\noxradius_20260808_050111_mysql.sql', 157281, 46, 'mysql', 'success', NULL, 1, NULL, '2026-08-08 13:01:11', '2026-08-08 13:01:11', NULL, NULL, NULL),
(13, 'noxradius_20260808_162936_mysql.sql', 'C:\\laragon\\www\\NoxRadius\\resources\\uploads\\backups\\noxradius_20260808_162936_mysql.sql', 180288, 47, 'mysql', 'success', NULL, 1, NULL, '2026-08-09 00:29:36', '2026-08-09 00:29:36', NULL, NULL, NULL);

--
-- Table: employees
--
DROP TABLE IF EXISTS `employees`;
CREATE TABLE `employees` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int unsigned DEFAULT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `first_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `position` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_employees_branch` (`branch_id`),
  KEY `fk_employees_user` (`user_id`),
  CONSTRAINT `fk_employees_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_employees_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `employees` (`id`, `branch_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `position`, `status`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, NULL, NULL, 'BOHOL', 'TABILARAN', '', '', '', 'active', '2026-08-01 09:57:52', '2026-08-01 09:57:52', NULL, NULL, NULL, NULL, NULL),
(8, 21, 32, 'GIANNY', 'ARANA', 'giannyarana982@gmail.com', '09636458988', 'Technician', 'active', '2026-08-10 18:57:53', '2026-08-10 18:57:54', 1, NULL, NULL, NULL, NULL),
(10, 21, NULL, 'Ramon', 'Bautista', 'ramon.bautista@noxradius.test', '09171234501', 'Technician Team Leader', 'active', '2026-08-11 20:46:02', '2026-08-11 20:46:02', NULL, NULL, NULL, NULL, NULL),
(11, 21, NULL, 'Carlo', 'Reyes', 'carlo.reyes@noxradius.test', '09171234502', 'Technician', 'active', '2026-08-11 20:46:02', '2026-08-11 20:46:02', NULL, NULL, NULL, NULL, NULL);

--
-- Table: internet_plan_check
--
DROP TABLE IF EXISTS `internet_plan_check`;
CREATE TABLE `internet_plan_check` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `internet_plan_id` int unsigned NOT NULL,
  `attribute_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `op` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ':=',
  `value` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_internet_plan_check_plan` (`internet_plan_id`),
  CONSTRAINT `fk_internet_plan_check_plan` FOREIGN KEY (`internet_plan_id`) REFERENCES `internet_plans` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `internet_plan_check` (`id`, `internet_plan_id`, `attribute_name`, `op`, `value`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(5, 71, 'Simultaneous-Use', ':=', '1', NULL, NULL, '2026-08-08 00:42:44', '2026-08-08 00:42:44', NULL, NULL, NULL),
(6, 72, 'Simultaneous-Use', ':=', '1', NULL, NULL, '2026-08-08 00:42:54', '2026-08-08 00:42:54', NULL, NULL, NULL),
(17, 3, 'Called-Station-Id', '==', 'res-dhcp-vlan10', 1, NULL, '2026-08-08 00:52:57', '2026-08-08 00:52:57', NULL, NULL, NULL);

--
-- Table: internet_plan_reply
--
DROP TABLE IF EXISTS `internet_plan_reply`;
CREATE TABLE `internet_plan_reply` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `internet_plan_id` int unsigned NOT NULL,
  `attribute_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `op` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '=',
  `value` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_internet_plan_reply_plan` (`internet_plan_id`),
  CONSTRAINT `fk_internet_plan_reply_plan` FOREIGN KEY (`internet_plan_id`) REFERENCES `internet_plans` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=82 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `internet_plan_reply` (`id`, `internet_plan_id`, `attribute_name`, `op`, `value`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(54, 3, 'Mikrotik-Rate-Limit', ':=', '100M/10M', 1, NULL, '2026-08-08 00:52:57', '2026-08-08 00:52:57', NULL, NULL, NULL),
(55, 3, 'Service-Type', ':=', 'Framed-User', 1, NULL, '2026-08-08 00:52:57', '2026-08-08 00:52:57', NULL, NULL, NULL),
(56, 3, 'Framed-Pool', ':=', 'dhcp_pool4', 1, NULL, '2026-08-08 00:52:57', '2026-08-08 00:52:57', NULL, NULL, NULL),
(57, 3, 'Mikrotik-Address-List', ':=', 'residential_list', 1, NULL, '2026-08-08 00:52:57', '2026-08-08 00:52:57', NULL, NULL, NULL);

--
-- Table: internet_plans
--
DROP TABLE IF EXISTS `internet_plans`;
CREATE TABLE `internet_plans` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `speed` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `monthly_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_internet_plans_name` (`name`),
  KEY `idx_internet_plans_active` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=143 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `internet_plans` (`id`, `name`, `speed`, `monthly_fee`, `description`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 'Fiber 25', '25 Mbps', '1299.00', '25 Mbps fiber broadband', 1, NULL, NULL, '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL),
(2, 'Fiber 50', '50 Mbps', '1699.00', '50 Mbps fiber broadband', 1, NULL, NULL, '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL),
(3, 'Fiber 100', '100 Mbps', '2299.00', '100 Mbps fiber broadband', 1, NULL, 1, '2026-08-03 22:51:53', '2026-08-07 23:42:47', NULL, NULL, NULL),
(4, 'Fiber 200', '200 Mbps', '3299.00', '200 Mbps fiber broadband', 1, NULL, NULL, '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL),
(71, 'AutoFill Check Test Plan 1786120964', '', '1500.00', 'Test Plan for Check Attributes Autofill', 1, NULL, NULL, '2026-08-08 00:42:44', '2026-08-08 00:42:44', NULL, NULL, NULL),
(72, 'AutoFill Check Test Plan 1786120974', '', '1500.00', 'Test Plan for Check Attributes Autofill', 1, NULL, NULL, '2026-08-08 00:42:54', '2026-08-08 00:42:54', NULL, NULL, NULL);

--
-- Table: ip_configuration_notes
--
DROP TABLE IF EXISTS `ip_configuration_notes`;
CREATE TABLE `ip_configuration_notes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ip_configuration_id` int unsigned NOT NULL,
  `cidr` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_range_from` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_range_to` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ipcfg_note_parent` (`ip_configuration_id`,`sort_order`),
  KEY `idx_ipcfg_note_deleted` (`deleted_at`),
  CONSTRAINT `fk_ipcfg_note_parent` FOREIGN KEY (`ip_configuration_id`) REFERENCES `ip_configurations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ip_configuration_notes` (`id`, `ip_configuration_id`, `cidr`, `ip_range_from`, `ip_range_to`, `notes`, `sort_order`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(4, 6, '100.64.0.0/16', '100.64.0.0', '100.64.255.255', 'VLAN 10 - RESIDENTIALS', 1, 1, NULL, '2026-08-08 11:03:59', '2026-08-08 11:03:59', NULL, NULL, NULL),
(5, 6, '100.75.0.0/16', '100.75.0.0', '100.75.255.255', 'VLAN20 - BUSINESS', 2, 1, NULL, '2026-08-08 11:07:29', '2026-08-08 11:07:29', NULL, NULL, NULL);

--
-- Table: ip_configurations
--
DROP TABLE IF EXISTS `ip_configurations`;
CREATE TABLE `ip_configurations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `cidr` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_range_from` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_range_to` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ip_config_deleted` (`deleted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ip_configurations` (`id`, `cidr`, `ip_range_from`, `ip_range_to`, `notes`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(6, '100.64.0.0/10', '100.64.0.0.', '100.127.255.255', 'Used for CGNAT', 1, NULL, '2026-08-08 10:32:29', '2026-08-08 10:32:29', NULL, NULL, NULL);

--
-- Table: migrations
--
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_migrations_filename` (`filename`)
) ENGINE=InnoDB AUTO_INCREMENT=83 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`, `filename`, `applied_at`) VALUES
(1, '20260801091651_create_users_table.sql', '2026-08-01 09:17:57'),
(2, '20260801093147_create_branches_table.sql', '2026-08-01 09:32:34'),
(3, '20260801093148_create_employees_table.sql', '2026-08-01 09:32:34'),
(4, '20260801093149_create_audit_logs_table.sql', '2026-08-01 09:32:34'),
(5, '20260801102131_create_nodes_table.sql', '2026-08-01 10:22:26'),
(6, '20260801104711_rename_nodes_to_naps.sql', '2026-08-01 10:48:35'),
(7, '20260801105200_rename_naps_to_nodes.sql', '2026-08-01 10:52:09'),
(8, '20260801110557_create_freeradius_schema.sql', '2026-08-01 11:06:16'),
(9, '20260801111752_add_record_audit_columns.sql', '2026-08-01 11:18:59'),
(10, '20260802071610_create_sms_gateway_tables.sql', '2026-08-03 22:51:53'),
(11, '20260802075000_create_sms_templates_table.sql', '2026-08-03 22:51:53'),
(12, '20260803122703_create_internet_plans_and_subscribers.sql', '2026-08-03 22:51:53'),
(13, '20260803130556_seed_branches.sql', '2026-08-03 22:51:53'),
(14, '20260803134321_add_general_address_to_subscribers.sql', '2026-08-03 22:51:53'),
(15, '20260803135816_add_mobile_numbers_to_subscribers.sql', '2026-08-03 22:51:53'),
(16, '20260803140915_add_expiration_date_to_subscribers.sql', '2026-08-03 22:51:53'),
(17, '20260803141407_add_additional_notes_to_subscribers.sql', '2026-08-03 22:51:53'),
(18, '20260803141858_add_node_and_port_to_subscribers.sql', '2026-08-03 22:51:53'),
(19, '20260803155452_create_olt_devices.sql', '2026-08-03 22:51:53'),
(20, '20260803155453_create_subscriber_onu.sql', '2026-08-03 22:51:53'),
(21, '20260803155454_create_onu_link_status.sql', '2026-08-03 22:51:53'),
(22, '20260804110000_create_tickets.sql', '2026-08-03 22:51:53'),
(23, '20260804120000_create_zones.sql', '2026-08-03 22:51:53'),
(24, '20260804123000_add_audit_columns_to_zones.sql', '2026-08-03 22:51:53'),
(25, '20260804140000_add_zone_id_to_subscribers.sql', '2026-08-03 22:51:53'),
(26, '20260804140100_seed_demo_radacct_logouts.sql', '2026-08-03 22:51:53'),
(27, '20260804123000_make_subscribers_plan_id_nullable.sql', '2026-08-04 20:53:08'),
(28, '20260805100000_add_vlan_and_authorization_to_subscriber_onu.sql', '2026-08-06 21:47:12'),
(29, '20260805110000_add_vlan_id_to_olt_devices.sql', '2026-08-06 21:47:12'),
(30, '20260805120000_drop_vlan_id_from_olt_devices.sql', '2026-08-06 21:47:12'),
(31, '20260805130000_create_vlans_table.sql', '2026-08-06 21:47:12'),
(32, '20260805150000_create_onu_config_tables.sql', '2026-08-06 21:47:12'),
(33, '20260805160000_add_wan_setup_to_onu_config.sql', '2026-08-06 21:47:12'),
(34, '20260806120000_add_audit_columns_to_users.sql', '2026-08-06 21:47:12'),
(35, '20260806130000_create_roles_and_permissions.sql', '2026-08-06 21:47:12'),
(36, '20260806150000_technician_ticket_permissions.sql', '2026-08-06 21:47:12'),
(37, '20260806160000_employee_user_account.sql', '2026-08-06 21:47:12'),
(38, '20260806170000_ticket_service_tabs.sql', '2026-08-06 21:47:12'),
(39, '20260807004509_seed_vsol_olt.sql', '2026-08-07 00:45:20'),
(40, '20260807151214_add_olt_device_fields.sql', '2026-08-07 15:14:14'),
(41, '20260807153104_add_firmware_version_to_olt_devices.sql', '2026-08-07 15:31:19'),
(42, '20260807202523_add_onu_link_status_time_fields.sql', '2026-08-07 12:27:48'),
(43, '20260807203347_add_onu_link_status_rx_power.sql', '2026-08-07 12:33:55'),
(44, '20260807210000_add_unique_serial_to_subscriber_onu.sql', '2026-08-07 20:44:41'),
(45, '20260807223000_add_board_index_to_olt_devices.sql', '2026-08-07 21:50:23'),
(46, '20260807234500_add_number_of_boards_to_olt_devices.sql', '2026-08-07 22:09:27'),
(47, '20260807235500_add_auth_type_and_mac_to_subscribers.sql', '2026-08-07 22:37:13'),
(48, '20260808000000_add_radius_username_to_subscribers.sql', '2026-08-07 23:01:00'),
(49, '20260807170000_add_items_permissions.sql', '2026-08-07 23:18:27'),
(50, '20260807180000_add_radreply_attributes_to_internet_plans.sql', '2026-08-07 23:28:10'),
(51, '20260808100000_create_internet_plan_reply.sql', '2026-08-07 23:39:27'),
(52, '20260808110000_migrate_internet_plan_reply_data.sql', '2026-08-07 23:39:42'),
(53, '20260808120000_create_subscriber_reply.sql', '2026-08-07 23:53:08'),
(54, '20260808130000_add_is_removed_to_subscriber_reply.sql', '2026-08-08 00:00:31'),
(55, '20260808140000_create_subscriber_check.sql', '2026-08-08 00:06:16'),
(56, '20260808150000_align_freeradius_schema.sql', '2026-08-08 00:21:48'),
(57, '20260808160000_create_internet_plan_check.sql', '2026-08-08 00:39:23'),
(58, '20260808160000_add_cron_jobs_module.sql', '2026-08-08 09:52:38'),
(59, '20260808170000_add_cron_jobs_table.sql', '2026-08-08 10:00:21'),
(60, '20260808180000_create_ping_targets.sql', '2026-08-08 10:00:21'),
(61, '20260808190000_create_ip_configurations.sql', '2026-08-08 10:23:45'),
(62, '20260808200000_add_ip_range_to_ip_configurations.sql', '2026-08-08 10:29:03'),
(63, '20260808210000_create_ip_configuration_notes.sql', '2026-08-08 10:47:35'),
(64, '20260808220000_seed_demo_radpostauth.sql', '2026-08-08 11:18:12'),
(65, '20260808230000_create_onu_alerts_and_config.sql', '2026-08-08 11:32:54'),
(66, '20260808234000_create_db_backups.sql', '2026-08-08 12:49:12'),
(67, '20260808235000_add_backups_permissions.sql', '2026-08-08 12:49:12'),
(68, '20260808235900_create_sms_blasts_table.sql', '2026-08-08 13:25:56'),
(69, '20260809010000_add_onu_link_status_serial_index.sql', '2026-08-08 14:08:23'),
(70, '20260809050000_ticket_install_fields.sql', '2026-08-09 00:07:45'),
(71, '20260809060000_create_field_leader_role.sql', '2026-08-09 00:17:58'),
(72, '20260809070000_add_reading_fields_to_nodes.sql', '2026-08-09 00:21:51'),
(73, '20260809080000_add_node_approval.sql', '2026-08-09 00:24:12'),
(74, '20260809100000_reading_fields_allow_negative.sql', '2026-08-09 00:25:59'),
(75, '20260810120000_create_ticket_subscribers.sql', '2026-08-10 16:46:01'),
(76, '20260811090000_create_teams_technician_role.sql', '2026-08-11 20:46:02'),
(77, '20260811120000_create_teams_permissions.sql', '2026-08-11 20:46:02'),
(78, '20260811130000_add_login_credentials_to_nas.sql', '2026-08-11 20:46:02'),
(79, '20260811140000_add_auth_field_and_device_nas_to_subscribers.sql', '2026-08-11 21:22:09'),
(80, '20260811150000_create_nas_ppp_profiles.sql', '2026-08-11 21:51:41'),
(81, '20260811160000_drop_nas_ppp_profile_extra_fields.sql', '2026-08-11 22:04:14'),
(82, '20260811170000_add_ppp_profile_id_to_subscribers.sql', '2026-08-11 22:26:54');

--
-- Table: nas
--
DROP TABLE IF EXISTS `nas`;
CREATE TABLE `nas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nasname` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `shortname` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'other',
  `ports` int DEFAULT NULL,
  `secret` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'secret',
  `server` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `community` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `login_protocol` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `login_username` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `login_password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'RADIUS Client',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nasname` (`nasname`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `nas` (`id`, `nasname`, `shortname`, `type`, `ports`, `secret`, `server`, `community`, `login_protocol`, `login_username`, `login_password`, `description`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, '10.100.0.252', 'TAGB-BRAS-01', 'mikrotik', 1812, 'testing123', '', '', NULL, NULL, NULL, 'TAGBILARAN-BRAS-VRRF', '2026-08-01 11:18:58', '2026-08-05 20:14:36', NULL, 1, NULL, NULL, NULL),
(2, '192.168.8.55', 'TAGB-BRAS-01', 'mikrotik', 1812, 'testing123', '', '', NULL, NULL, NULL, 'TAGBILARAN-BRAS-VRRF', '2026-08-01 11:18:58', '2026-08-04 20:13:05', NULL, 1, NULL, NULL, NULL),
(3, '10.70.10.91', 'GEORGE_TAN_LIM_TSE', 'mikrotik', 1812, 'secret', '', '', 'telnet', 'paul', '..', 'HexS', '2026-08-11 22:55:08', '2026-08-11 22:55:08', 1, NULL, NULL, NULL, NULL);

--
-- Table: nas_ppp_profiles
--
DROP TABLE IF EXISTS `nas_ppp_profiles`;
CREATE TABLE `nas_ppp_profiles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nas_id` int unsigned NOT NULL,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_nas_ppp_profiles_nas` (`nas_id`),
  KEY `idx_nas_ppp_profiles_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `nas_ppp_profiles` (`id`, `nas_id`, `name`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(3, 1, 'res-profile', 1, 1, '2026-08-11 22:05:19', '2026-08-11 22:05:41', NULL, NULL, NULL),
(4, 1, 'biz-profile', 1, NULL, '2026-08-11 22:05:26', '2026-08-11 22:05:26', NULL, NULL, NULL),
(5, 1, 'biz-profile', 1, NULL, '2026-08-11 22:05:27', '2026-08-11 22:05:36', 1, '2026-08-11 14:05:36', 'duplicate');

--
-- Table: nasreload
--
DROP TABLE IF EXISTS `nasreload`;
CREATE TABLE `nasreload` (
  `nasipaddress` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reloadtime` datetime NOT NULL,
  PRIMARY KEY (`nasipaddress`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: nodes
--
DROP TABLE IF EXISTS `nodes`;
CREATE TABLE `nodes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int unsigned DEFAULT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `ports` int unsigned DEFAULT NULL,
  `in_reading` decimal(12,2) DEFAULT NULL,
  `out_reading` decimal(12,2) DEFAULT NULL,
  `port_reading` int DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `coverage_m` decimal(10,2) DEFAULT NULL,
  `line_color` varchar(9) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#2563eb',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_approved` tinyint(1) NOT NULL DEFAULT '1',
  `note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_nodes_parent` (`parent_id`),
  CONSTRAINT `fk_nodes_parent` FOREIGN KEY (`parent_id`) REFERENCES `nodes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `nodes` (`id`, `parent_id`, `name`, `type`, `ports`, `in_reading`, `out_reading`, `port_reading`, `latitude`, `longitude`, `coverage_m`, `line_color`, `is_active`, `is_approved`, `note`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(30, NULL, 'NAP', 'Access Point', NULL, '13.00', '15.00', 14, '14.5682090', '121.0828430', '300.00', '#2563eb', 1, 1, 'San Miguel\r\nPasig, Metro Manila\r\n14.568209, 121.082843', '2026-08-01 11:26:26', '2026-08-09 00:24:27', 1, 1, NULL, NULL, NULL),
(31, 30, 'NAP1', 'Access Point', NULL, NULL, NULL, NULL, '14.5488000', '121.0837000', '300.00', '#eb244b', 1, 1, '', '2026-08-01 11:26:50', '2026-08-01 11:27:01', 1, 1, NULL, NULL, NULL),
(32, 30, 'NAP2', 'Access Point', NULL, NULL, NULL, NULL, '14.5488000', '121.0807000', '300.00', '#2563eb', 1, 1, '', '2026-08-01 11:27:29', '2026-08-01 11:27:37', 1, 1, NULL, NULL, NULL),
(83, NULL, '__probe_negative_758203', 'ONU', NULL, '-27.50', '-21.00', -15, NULL, NULL, NULL, '#2563eb', 1, 1, 'probe', '2026-08-09 00:26:34', '2026-08-09 00:26:34', NULL, NULL, NULL, NULL, NULL);

--
-- Table: olt_devices
--
DROP TABLE IF EXISTS `olt_devices`;
CREATE TABLE `olt_devices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `node_id` int unsigned DEFAULT NULL,
  `model` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `firmware_version` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `device_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'VSOL',
  `device_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `management_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `management_port` int unsigned DEFAULT NULL,
  `management_protocol` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'telnet',
  `snmp_version` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '2c',
  `snmp_community` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ssh_username` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ssh_password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pon_port_count` int unsigned NOT NULL DEFAULT '1',
  `board_index` int unsigned NOT NULL DEFAULT '0',
  `number_of_boards` int unsigned NOT NULL DEFAULT '1',
  `onu_max` int unsigned NOT NULL DEFAULT '64',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `poller_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `last_polled_at` datetime DEFAULT NULL,
  `last_poll_error` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_olt_node` (`node_id`),
  KEY `idx_olt_deleted` (`deleted_at`),
  CONSTRAINT `fk_olt_node` FOREIGN KEY (`node_id`) REFERENCES `nodes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=206 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `olt_devices` (`id`, `node_id`, `model`, `firmware_version`, `device_type`, `device_code`, `management_ip`, `management_port`, `management_protocol`, `snmp_version`, `snmp_community`, `ssh_username`, `ssh_password`, `pon_port_count`, `board_index`, `number_of_boards`, `onu_max`, `is_active`, `poller_enabled`, `last_polled_at`, `last_poll_error`, `note`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_at`, `deleted_by`) VALUES
(4, NULL, 'VSOL V1600GS-F', '1.2.1', 'VSOL', 'VSOL-OLT1', '10.99.0.254', 23, 'telnet', '2c', NULL, 'paul', 'Cartajena12!', 1, 0, 1, 128, 1, 1, '2026-08-08 06:27:31', 'Telnet connection to 10.99.0.254:23 failed: A connection attempt failed because the connected party did not properly respond after a period of time, or established connection failed because connected host has failed to respond (10060).', 'VSOL GPON OLT (V1.2.1). Telnet-only access: SSH and SNMP are disabled on the device. username/password = telnet login.', '2026-08-07 00:45:20', '2026-08-08 16:09:43', NULL, 1, NULL, NULL);

--
-- Table: onu_alert_config
--
DROP TABLE IF EXISTS `onu_alert_config`;
CREATE TABLE `onu_alert_config` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `webhook_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `webhook_secret` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `webhook_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `sms_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `alert_recipients` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `trigger_states` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'offline_los',
  `poll_interval_minutes` int unsigned NOT NULL DEFAULT '5',
  `message_prefix` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `onu_alert_config` (`id`, `webhook_url`, `webhook_secret`, `webhook_enabled`, `sms_enabled`, `alert_recipients`, `trigger_states`, `poll_interval_minutes`, `message_prefix`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, '', '', 0, 0, NULL, 'offline_los', 5, '', NULL, NULL, '2026-08-08 11:32:54', '2026-08-08 11:32:54', NULL, NULL, NULL);

--
-- Table: onu_alerts
--
DROP TABLE IF EXISTS `onu_alerts`;
CREATE TABLE `onu_alerts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `olt_id` int unsigned NOT NULL,
  `pon_port` int unsigned NOT NULL DEFAULT '1',
  `onu_index` int unsigned NOT NULL,
  `ont_serial` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subscriber_id` int unsigned DEFAULT NULL,
  `state` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'offline_los',
  `raw_state` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deregist_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `status` enum('open','resolved') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `sent_at` datetime DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `resolved_by` int unsigned DEFAULT NULL,
  `resolve_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_onu_alerts_status` (`status`),
  KEY `idx_onu_alerts_onu` (`olt_id`,`pon_port`,`onu_index`),
  KEY `idx_onu_alerts_created` (`created_at`),
  KEY `fk_alert_subscriber` (`subscriber_id`),
  CONSTRAINT `fk_alert_olt` FOREIGN KEY (`olt_id`) REFERENCES `olt_devices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_alert_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `onu_alerts` (`id`, `olt_id`, `pon_port`, `onu_index`, `ont_serial`, `subscriber_id`, `state`, `raw_state`, `deregist_reason`, `message`, `status`, `sent_at`, `resolved_at`, `resolved_by`, `resolve_reason`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(31, 4, 1, 3, 'FHTT99d176d0', 43, 'offline_unknown', 'offline', 'Onu Los', 'OLT Alert — ONU offline (Offline). OLT VSOL-OLT1 (10.99.0.254) · PON 1/3 · SN FHTT99d176d0 (offline) · Subscriber: MA JEAN PAREDES · Reason: Onu Los · Detected 2026-08-08 05:52:06', 'open', '2026-08-08 05:52:06', NULL, NULL, NULL, NULL, NULL, '2026-08-08 13:52:06', '2026-08-08 13:52:06', NULL, NULL, NULL),
(50, 4, 1, 1, 'GZTZ42B2D240', 1, 'offline_unknown', 'offline', 'Onu Los', 'OLT Alert — ONU offline (Offline). OLT VSOL-OLT1 (10.99.0.254) · PON 1/1 · SN GZTZ42B2D240 (offline) · Subscriber: PAUL JAMES CARTAJENA JR · Reason: Onu Los · Detected 2026-08-08 06:21:31', 'open', '2026-08-08 06:21:31', NULL, NULL, NULL, NULL, NULL, '2026-08-08 14:21:31', '2026-08-08 14:21:31', NULL, NULL, NULL);

--
-- Table: onu_config
--
DROP TABLE IF EXISTS `onu_config`;
CREATE TABLE `onu_config` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `olt_id` int unsigned NOT NULL,
  `pon_port` int unsigned NOT NULL,
  `onu_index` int unsigned NOT NULL,
  `onu_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `config_preset` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rx_signal` decimal(6,2) DEFAULT NULL,
  `olt_rx_signal` decimal(6,2) DEFAULT NULL,
  `distance` int unsigned DEFAULT NULL,
  `attached_vlan` int unsigned DEFAULT NULL,
  `onu_mode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wan_mode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wan_vlan` int unsigned DEFAULT NULL,
  `wan_username` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wan_password` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tr069_profile` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mgmt_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `last_pushed_at` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_onu_cfg_key` (`olt_id`,`pon_port`,`onu_index`),
  CONSTRAINT `fk_onu_cfg_olt` FOREIGN KEY (`olt_id`) REFERENCES `olt_devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: onu_ethernet_ports
--
DROP TABLE IF EXISTS `onu_ethernet_ports`;
CREATE TABLE `onu_ethernet_ports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `olt_id` int unsigned NOT NULL,
  `pon_port` int unsigned NOT NULL,
  `onu_index` int unsigned NOT NULL,
  `port_name` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admin_state` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Enabled',
  `port_mode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dhcp` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_eth_key` (`olt_id`,`pon_port`,`onu_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: onu_link_status
--
DROP TABLE IF EXISTS `onu_link_status`;
CREATE TABLE `onu_link_status` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `olt_id` int unsigned NOT NULL,
  `pon_port` int unsigned NOT NULL DEFAULT '1',
  `onu_index` int unsigned NOT NULL,
  `ont_serial` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'offline_unknown',
  `raw_state` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_regist_at` datetime DEFAULT NULL,
  `last_deregist_at` datetime DEFAULT NULL,
  `last_deregist_reason` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alive_time` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `onu_rx` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `olt_rx` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_seen` datetime DEFAULT NULL,
  `last_change` datetime DEFAULT NULL,
  `source` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'poller',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_link` (`olt_id`,`pon_port`,`onu_index`),
  KEY `idx_link_state` (`state`),
  KEY `idx_link_serial` (`olt_id`,`ont_serial`),
  CONSTRAINT `fk_link_olt` FOREIGN KEY (`olt_id`) REFERENCES `olt_devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=364 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `onu_link_status` (`id`, `olt_id`, `pon_port`, `onu_index`, `ont_serial`, `state`, `raw_state`, `last_regist_at`, `last_deregist_at`, `last_deregist_reason`, `alive_time`, `onu_rx`, `olt_rx`, `last_seen`, `last_change`, `source`, `created_at`, `updated_at`) VALUES
(6, 4, 1, 1, 'GZTZ42B2D240', 'offline_unknown', 'offline', '2026-08-08 14:11:02', '2026-08-08 14:16:00', 'Onu Los', '00:04:58', NULL, NULL, '2026-08-08 06:27:31', '2026-08-08 06:21:31', 'poller', '2026-08-07 00:47:38', '2026-08-08 14:27:31'),
(7, 4, 1, 2, 'FHTT99D176D0', 'offline_po', 'dyinggasp', '2026-08-08 14:02:02', '2026-08-08 14:09:43', 'Power Off', '00:07:41', NULL, NULL, '2026-08-08 06:27:31', '2026-08-08 06:12:10', 'poller', '2026-08-07 00:47:38', '2026-08-08 14:27:31'),
(8, 4, 1, 3, 'FHTT99d176d0', 'offline_unknown', 'offline', '2026-08-08 13:47:00', '2026-08-08 13:48:05', 'Onu Los', '00:01:05', NULL, NULL, '2026-08-08 05:48:22', '2026-08-08 05:48:22', 'poller', '2026-08-07 00:47:38', '2026-08-08 13:48:22');

--
-- Table: onu_service_ports
--
DROP TABLE IF EXISTS `onu_service_ports`;
CREATE TABLE `onu_service_ports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `olt_id` int unsigned NOT NULL,
  `pon_port` int unsigned NOT NULL,
  `onu_index` int unsigned NOT NULL,
  `service_port_id` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cvlan` int unsigned DEFAULT NULL,
  `user_vlan` int unsigned DEFAULT NULL,
  `download` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `upload` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_svc_key` (`olt_id`,`pon_port`,`onu_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: onu_wifi_ssids
--
DROP TABLE IF EXISTS `onu_wifi_ssids`;
CREATE TABLE `onu_wifi_ssids` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `olt_id` int unsigned NOT NULL,
  `pon_port` int unsigned NOT NULL,
  `onu_index` int unsigned NOT NULL,
  `band` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `port_name` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admin_state` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Enabled',
  `port_mode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ssid` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dhcp` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_wifi_key` (`olt_id`,`pon_port`,`onu_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: ping_targets
--
DROP TABLE IF EXISTS `ping_targets`;
CREATE TABLE `ping_targets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `target` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `packet_count` int unsigned NOT NULL DEFAULT '4',
  `interval_seconds` int unsigned NOT NULL DEFAULT '30',
  `timeout_action` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `success_action` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_status` enum('unknown','online','offline') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unknown',
  `last_checked_at` datetime DEFAULT NULL,
  `last_change_at` datetime DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ping_targets_deleted` (`deleted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ping_targets` (`id`, `name`, `target`, `packet_count`, `interval_seconds`, `timeout_action`, `success_action`, `is_active`, `last_status`, `last_checked_at`, `last_change_at`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(9, 'RESIDENTIAL', '100.64.0.1', 10, 20, NULL, NULL, 1, 'online', '2026-08-08 02:35:38', '2026-08-08 02:35:38', 1, NULL, '2026-08-08 10:35:27', '2026-08-08 10:36:04', 1, '2026-08-08 02:36:04', 'TESTING');

--
-- Table: radacct
--
DROP TABLE IF EXISTS `radacct`;
CREATE TABLE `radacct` (
  `radacctid` bigint NOT NULL AUTO_INCREMENT,
  `acctsessionid` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `acctuniqueid` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `username` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `realm` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '',
  `nasipaddress` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `nasportid` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nasporttype` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acctstarttime` datetime DEFAULT NULL,
  `acctupdatetime` datetime DEFAULT NULL,
  `acctstoptime` datetime DEFAULT NULL,
  `acctinterval` int DEFAULT NULL,
  `acctsessiontime` int unsigned DEFAULT NULL,
  `acctauthentic` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `connectinfo_start` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `connectinfo_stop` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acctinputoctets` bigint DEFAULT NULL,
  `acctoutputoctets` bigint DEFAULT NULL,
  `calledstationid` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `callingstationid` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `acctterminatecause` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `servicetype` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `framedprotocol` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `framedipaddress` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `framedipv6address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `framedipv6prefix` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `framedinterfaceid` varchar(44) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `delegatedipv6prefix` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `class` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`radacctid`),
  UNIQUE KEY `acctuniqueid` (`acctuniqueid`),
  KEY `acctsessionid` (`acctsessionid`),
  KEY `acctsessiontime` (`acctsessiontime`),
  KEY `acctstarttime` (`acctstarttime`),
  KEY `acctinterval` (`acctinterval`),
  KEY `acctstoptime` (`acctstoptime`),
  KEY `nasipaddress` (`nasipaddress`),
  KEY `framedipaddress` (`framedipaddress`),
  KEY `username` (`username`),
  KEY `framedipv6address` (`framedipv6address`),
  KEY `framedipv6prefix` (`framedipv6prefix`),
  KEY `framedinterfaceid` (`framedinterfaceid`),
  KEY `delegatedipv6prefix` (`delegatedipv6prefix`),
  KEY `class` (`class`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `radacct` (`radacctid`, `acctsessionid`, `acctuniqueid`, `username`, `realm`, `nasipaddress`, `nasportid`, `nasporttype`, `acctstarttime`, `acctupdatetime`, `acctstoptime`, `acctinterval`, `acctsessiontime`, `acctauthentic`, `connectinfo_start`, `connectinfo_stop`, `acctinputoctets`, `acctoutputoctets`, `calledstationid`, `callingstationid`, `acctterminatecause`, `servicetype`, `framedprotocol`, `framedipaddress`, `framedipv6address`, `framedipv6prefix`, `framedinterfaceid`, `delegatedipv6prefix`, `class`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 'demo0001', 'demo0000000000000000000000000001', 'pauljamesmcartajena', '', '192.168.1.1', '0', NULL, '2026-08-01 08:12:00', NULL, '2026-08-01 20:45:00', NULL, 45180, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-01', 'User-Request', NULL, NULL, '10.0.1.18', '', '', '', '', NULL, '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL, NULL, NULL),
(2, 'demo0002', 'demo0000000000000000000000000002', 'pauljamesmcartajena', '', '192.168.1.1', '0', NULL, '2026-08-02 07:50:00', NULL, '2026-08-02 22:03:00', NULL, 51180, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-01', 'User-Request', NULL, NULL, '10.0.1.18', '', '', '', '', NULL, '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL, NULL, NULL),
(3, 'demo0003', 'demo0000000000000000000000000003', 'pauljamesmcartajena', '', '192.168.1.1', '0', NULL, '2026-08-03 08:05:00', NULL, '2026-08-03 23:30:00', NULL, 55500, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-01', 'Lost-Carrier', NULL, NULL, '10.0.1.18', '', '', '', '', NULL, '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL, NULL, NULL),
(4, 'demo0004', 'demo0000000000000000000000000004', 'pauljamesmcartajena', '', '192.168.1.1', '0', NULL, '2026-08-04 07:30:00', NULL, '2026-08-04 18:22:00', NULL, 39120, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-01', 'User-Request', NULL, NULL, '10.0.1.18', '', '', '', '', NULL, '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL, NULL, NULL),
(5, 'demo0005', 'demo0000000000000000000000000005', 'khristiancamarillo', '', '192.168.1.1', '0', NULL, '2026-08-02 09:00:00', NULL, '2026-08-02 19:00:00', NULL, 36000, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-02', 'User-Request', NULL, NULL, '10.0.1.65', '', '', '', '', NULL, '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL, NULL, NULL),
(6, 'demo0006', 'demo0000000000000000000000000006', 'khristiancamarillo', '', '192.168.1.1', '0', NULL, '2026-08-03 08:30:00', NULL, '2026-08-03 21:15:00', NULL, 45900, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-02', 'User-Request', NULL, NULL, '10.0.1.65', '', '', '', '', NULL, '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL, NULL, NULL),
(7, 'demo0007', 'demo0000000000000000000000000007', 'mariajeanparedes', '', '192.168.1.1', '0', NULL, '2026-08-03 10:00:00', NULL, '2026-08-03 18:40:00', NULL, 31200, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-03', 'Lost-Carrier', NULL, NULL, '10.0.1.70', '', '', '', '', NULL, '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL, NULL, NULL),
(8, 'demo0008', 'demo0000000000000000000000000008', 'mariajeanparedes', '', '192.168.1.1', '0', NULL, '2026-08-04 09:10:00', NULL, '2026-08-04 17:55:00', NULL, 31500, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-03', 'User-Request', NULL, NULL, '10.0.1.70', '', '', '', '', NULL, '2026-08-03 22:51:53', '2026-08-03 22:51:53', NULL, NULL, NULL, NULL, NULL),
(9, 'e4009083', '6138ef0ca236cfe096bb186ade286bba', '58:AE:F1:D1:76:D3', '', '10.100.0.1', '2207252708', 'Ethernet', '2026-08-08 13:49:57', '2026-08-08 13:49:57', '2026-08-08 13:53:47', NULL, 230, 'RADIUS', '', '', 0, 0, 'res-dhcp-vlan10', '1:58:ae:f1:d1:76:d3', '', 'Framed-User', '', '100.64.15.251', '', '', '', '', NULL, '2026-08-08 00:32:39', '2026-08-08 13:53:48', NULL, NULL, NULL, NULL, NULL),
(14, '7b00a083', 'a16a304996f4a9a5addff56dd3ddf6ec', '58:AE:F1:D1:76:D3', '', '10.100.0.1', '2208301179', 'Ethernet', '2026-08-08 14:02:06', '2026-08-08 14:02:06', '2026-08-08 14:02:06', NULL, 0, 'RADIUS', '', '', 0, 0, 'res-dhcp-vlan10', '1:58:ae:f1:d1:76:d3', '', 'Framed-User', '', '100.64.15.251', '', '', '', '', NULL, '2026-08-08 14:01:58', '2026-08-08 14:02:07', NULL, NULL, NULL, NULL, NULL),
(16, '7e00a083', '316b4f18b38d6e8529829e6f53c404e2', '98:A9:42:B2:D2:40', '', '10.100.0.1', '2208301182', 'Ethernet', '2026-08-08 14:13:46', '2026-08-08 14:13:46', NULL, NULL, 0, 'RADIUS', '', '', 0, 0, 'res-dhcp-vlan10', '1:98:a9:42:b2:d2:40', '', 'Framed-User', '', '100.64.15.250', '', '', '', '', NULL, '2026-08-08 14:13:46', '2026-08-08 14:13:46', NULL, NULL, NULL, NULL, NULL);

--
-- Table: radcheck
--
DROP TABLE IF EXISTS `radcheck`;
CREATE TABLE `radcheck` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `attribute` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `op` char(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '==',
  `value` varchar(253) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=443 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `radcheck` (`id`, `username`, `attribute`, `op`, `value`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(213, '58:AE:F1:D1:76:D3', 'Auth-Type', ':=', 'Accept', '2026-08-08 00:52:57', '2026-08-08 00:52:57', 1, NULL, NULL, NULL, NULL),
(214, '58:AE:F1:D1:76:D3', 'Called-Station-Id', '==', 'res-dhcp-vlan10', '2026-08-08 00:52:57', '2026-08-08 00:52:57', 1, NULL, NULL, NULL, NULL),
(440, 'pauljamesmcartajena', 'Cleartext-Password', ':=', '9365494845', '2026-08-11 23:19:30', '2026-08-11 23:19:30', 1, NULL, NULL, NULL, NULL),
(441, 'pauljamesmcartajena', 'Simultaneous-Use', ':=', '1', '2026-08-11 23:19:30', '2026-08-11 23:19:30', 1, NULL, NULL, NULL, NULL),
(442, 'pauljamesmcartajena', 'Called-Station-Id', '==', 'res-dhcp-vlan10', '2026-08-11 23:19:30', '2026-08-11 23:19:30', 1, NULL, NULL, NULL, NULL);

--
-- Table: radgroupcheck
--
DROP TABLE IF EXISTS `radgroupcheck`;
CREATE TABLE `radgroupcheck` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `groupname` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `attribute` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `op` char(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '==',
  `value` varchar(253) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `groupname` (`groupname`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: radgroupmember
--
DROP TABLE IF EXISTS `radgroupmember`;
CREATE TABLE `radgroupmember` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `groupname` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `username` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `priority` int NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `groupname` (`groupname`),
  KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: radgroupreply
--
DROP TABLE IF EXISTS `radgroupreply`;
CREATE TABLE `radgroupreply` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `groupname` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `attribute` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `op` char(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '=',
  `value` varchar(253) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `groupname` (`groupname`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: radippool
--
DROP TABLE IF EXISTS `radippool`;
CREATE TABLE `radippool` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pool_name` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `framedipaddress` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `nasipaddress` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `calledstationid` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `callingstationid` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `expiry_time` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `radippool_poolname_expire` (`pool_name`,`expiry_time`),
  KEY `framedipaddress` (`framedipaddress`),
  KEY `radippool_naspip` (`nasipaddress`,`pool_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: radpostauth
--
DROP TABLE IF EXISTS `radpostauth`;
CREATE TABLE `radpostauth` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `pass` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `reply` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `authdate` timestamp(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `class` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `username` (`username`),
  KEY `class` (`class`)
) ENGINE=InnoDB AUTO_INCREMENT=97 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `radpostauth` (`id`, `username`, `pass`, `reply`, `authdate`, `class`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 'pauljames', '0x23918e8c6fb4235ba499d025fe7184bc85', 'Access-Reject', '2026-08-05 18:56:13.000000', NULL, '2026-08-05 18:56:12', '2026-08-05 18:56:12', NULL, NULL, NULL, NULL, NULL),
(2, 'pauljames', '0x3f54b327461ed434899cb635f9edbd6cde', 'Access-Reject', '2026-08-05 20:12:27.000000', NULL, '2026-08-05 20:12:26', '2026-08-05 20:12:26', NULL, NULL, NULL, NULL, NULL),
(3, 'pauljames', '', 'Access-Reject', '2026-08-05 20:15:03.000000', NULL, '2026-08-05 20:15:02', '2026-08-05 20:15:02', NULL, NULL, NULL, NULL, NULL),
(4, 'pauljames', '', 'Access-Reject', '2026-08-05 20:15:14.000000', NULL, '2026-08-05 20:15:13', '2026-08-05 20:15:13', NULL, NULL, NULL, NULL, NULL),
(5, 'pauljames', '', 'Access-Reject', '2026-08-05 20:15:25.000000', NULL, '2026-08-05 20:15:25', '2026-08-05 20:15:25', NULL, NULL, NULL, NULL, NULL),
(6, 'pauljames', '', 'Access-Reject', '2026-08-05 20:15:37.000000', NULL, '2026-08-05 20:15:36', '2026-08-05 20:15:36', NULL, NULL, NULL, NULL, NULL),
(7, 'pauljames', '', 'Access-Reject', '2026-08-05 20:15:48.000000', NULL, '2026-08-05 20:15:47', '2026-08-05 20:15:47', NULL, NULL, NULL, NULL, NULL),
(8, 'pauljames', '', 'Access-Reject', '2026-08-05 20:16:02.000000', NULL, '2026-08-05 20:16:01', '2026-08-05 20:16:01', NULL, NULL, NULL, NULL, NULL),
(9, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:25:12.500128', NULL, '2026-08-08 00:25:12', '2026-08-08 00:25:12', NULL, NULL, NULL, NULL, NULL),
(10, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:25:14.511093', NULL, '2026-08-08 00:25:14', '2026-08-08 00:25:14', NULL, NULL, NULL, NULL, NULL),
(11, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:25:16.523336', NULL, '2026-08-08 00:25:16', '2026-08-08 00:25:16', NULL, NULL, NULL, NULL, NULL),
(12, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:26:20.501843', NULL, '2026-08-08 00:26:20', '2026-08-08 00:26:20', NULL, NULL, NULL, NULL, NULL),
(13, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:26:22.514918', NULL, '2026-08-08 00:26:22', '2026-08-08 00:26:22', NULL, NULL, NULL, NULL, NULL),
(14, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:26:24.526293', NULL, '2026-08-08 00:26:24', '2026-08-08 00:26:24', NULL, NULL, NULL, NULL, NULL),
(15, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:27:28.504364', NULL, '2026-08-08 00:27:28', '2026-08-08 00:27:28', NULL, NULL, NULL, NULL, NULL),
(16, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:27:30.503549', NULL, '2026-08-08 00:27:30', '2026-08-08 00:27:30', NULL, NULL, NULL, NULL, NULL),
(17, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:27:32.514271', NULL, '2026-08-08 00:27:32', '2026-08-08 00:27:32', NULL, NULL, NULL, NULL, NULL),
(18, '58:AE:F1:D1:76:D3', '', 'Access-Accept', '2026-08-08 00:28:36.500385', NULL, '2026-08-08 00:28:36', '2026-08-08 00:28:36', NULL, NULL, NULL, NULL, NULL),
(19, '58:AE:F1:D1:76:D3', '', 'Access-Accept', '2026-08-08 00:28:38.513361', NULL, '2026-08-08 00:28:38', '2026-08-08 00:28:38', NULL, NULL, NULL, NULL, NULL),
(20, '58:AE:F1:D1:76:D3', '', 'Access-Accept', '2026-08-08 00:28:40.526784', NULL, '2026-08-08 00:28:40', '2026-08-08 00:28:40', NULL, NULL, NULL, NULL, NULL),
(21, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:29:44.503843', NULL, '2026-08-08 00:29:44', '2026-08-08 00:29:44', NULL, NULL, NULL, NULL, NULL),
(22, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:29:46.517930', NULL, '2026-08-08 00:29:46', '2026-08-08 00:29:46', NULL, NULL, NULL, NULL, NULL),
(23, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:29:48.529026', NULL, '2026-08-08 00:29:48', '2026-08-08 00:29:48', NULL, NULL, NULL, NULL, NULL),
(24, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:31:20.251069', NULL, '2026-08-08 00:31:20', '2026-08-08 00:31:20', NULL, NULL, NULL, NULL, NULL),
(25, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:31:22.261950', NULL, '2026-08-08 00:31:22', '2026-08-08 00:31:22', NULL, NULL, NULL, NULL, NULL),
(26, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:31:24.275816', NULL, '2026-08-08 00:31:24', '2026-08-08 00:31:24', NULL, NULL, NULL, NULL, NULL),
(27, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:31:30.726608', NULL, '2026-08-08 00:31:30', '2026-08-08 00:31:30', NULL, NULL, NULL, NULL, NULL),
(28, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:31:32.740115', NULL, '2026-08-08 00:31:32', '2026-08-08 00:31:32', NULL, NULL, NULL, NULL, NULL),
(29, '58:AE:F1:D1:76:D3', '', 'Access-Reject', '2026-08-08 00:31:34.752124', NULL, '2026-08-08 00:31:34', '2026-08-08 00:31:34', NULL, NULL, NULL, NULL, NULL),
(30, '58:AE:F1:D1:76:D3', '', 'Access-Accept', '2026-08-08 00:32:38.502553', NULL, '2026-08-08 00:32:38', '2026-08-08 00:32:38', NULL, NULL, NULL, NULL, NULL),
(31, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-07-29 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(32, 'khristiancamarillo', '********', 'Access-Accept', '2026-07-29 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(33, 'mariajeanparedes', '********', 'Access-Accept', '2026-07-29 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(34, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-07-30 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(35, 'khristiancamarillo', '********', 'Access-Accept', '2026-07-30 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(36, 'mariajeanparedes', '********', 'Access-Accept', '2026-07-30 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(37, 'josefpadilla', '********', 'Access-Accept', '2026-07-30 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(38, 'demo-wrongpass', '********', 'Access-Reject', '2026-07-30 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(39, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-07-31 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(40, 'khristiancamarillo', '********', 'Access-Accept', '2026-07-31 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(41, 'mariajeanparedes', '********', 'Access-Accept', '2026-07-31 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(42, 'josefpadilla', '********', 'Access-Accept', '2026-07-31 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(43, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-01 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(44, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-01 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(45, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-01 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(46, 'josefpadilla', '********', 'Access-Accept', '2026-08-01 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(47, 'lydiamaligaya', '********', 'Access-Accept', '2026-08-01 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(48, 'demo-expired', '********', 'Access-Reject', '2026-08-01 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(49, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-02 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(50, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-02 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(51, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-02 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(52, 'josefpadilla', '********', 'Access-Accept', '2026-08-02 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(53, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-03 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(54, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-03 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(55, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-03 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(56, 'josefpadilla', '********', 'Access-Accept', '2026-08-03 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(57, 'lydiamaligaya', '********', 'Access-Accept', '2026-08-03 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(58, 'renatomorales', '********', 'Access-Accept', '2026-08-03 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(59, 'demo-wrongpass', '********', 'Access-Reject', '2026-08-03 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(60, 'demo-locked', '********', 'Access-Reject', '2026-08-03 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(61, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-04 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(62, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-04 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(63, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-04 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(64, 'josefpadilla', '********', 'Access-Accept', '2026-08-04 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(65, 'renatomorales', '********', 'Access-Accept', '2026-08-04 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(66, 'demo-expired', '********', 'Access-Reject', '2026-08-04 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(67, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-05 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(68, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-05 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(69, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-05 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(70, 'josefpadilla', '********', 'Access-Accept', '2026-08-05 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(71, 'lydiamaligaya', '********', 'Access-Accept', '2026-08-05 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(72, 'renatomorales', '********', 'Access-Accept', '2026-08-05 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(73, 'carlosrondero', '********', 'Access-Accept', '2026-08-05 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(74, 'annasoriano', '********', 'Access-Accept', '2026-08-05 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(75, 'brianosorio', '********', 'Access-Accept', '2026-08-05 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(76, 'demo-wrongpass', '********', 'Access-Reject', '2026-08-05 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(77, 'demo-locked', '********', 'Access-Reject', '2026-08-05 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(78, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-06 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(79, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-06 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(80, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-06 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(81, 'josefpadilla', '********', 'Access-Accept', '2026-08-06 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(82, 'lydiamaligaya', '********', 'Access-Accept', '2026-08-06 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(83, 'annasoriano', '********', 'Access-Accept', '2026-08-06 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(84, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-07 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(85, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-07 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(86, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-07 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(87, 'josefpadilla', '********', 'Access-Accept', '2026-08-07 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(88, 'renatomorales', '********', 'Access-Accept', '2026-08-07 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(89, 'demo-locked', '********', 'Access-Reject', '2026-08-07 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(90, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-08 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(91, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-08 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(92, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-08 11:18:12.000000', 'pppoe', '2026-08-08 11:18:12', '2026-08-08 11:18:12', NULL, NULL, NULL, NULL, NULL),
(93, '58:AE:F1:D1:76:D3', '', 'Access-Accept', '2026-08-08 14:01:57.599084', NULL, '2026-08-08 14:01:57', '2026-08-08 14:01:57', NULL, NULL, NULL, NULL, NULL),
(94, '98:A9:42:B2:D2:40', '', 'Access-Reject', '2026-08-08 14:11:46.096856', NULL, '2026-08-08 14:11:46', '2026-08-08 14:11:46', NULL, NULL, NULL, NULL, NULL),
(95, '98:A9:42:B2:D2:40', '', 'Access-Reject', '2026-08-08 14:12:46.106629', NULL, '2026-08-08 14:12:46', '2026-08-08 14:12:46', NULL, NULL, NULL, NULL, NULL),
(96, '98:A9:42:B2:D2:40', '', 'Access-Accept', '2026-08-08 14:13:46.106606', NULL, '2026-08-08 14:13:46', '2026-08-08 14:13:46', NULL, NULL, NULL, NULL, NULL);

--
-- Table: radreply
--
DROP TABLE IF EXISTS `radreply`;
CREATE TABLE `radreply` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `attribute` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `op` char(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '=',
  `value` varchar(253) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=347 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `radreply` (`id`, `username`, `attribute`, `op`, `value`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(192, '58:AE:F1:D1:76:D3', 'Mikrotik-Rate-Limit', ':=', '100M/10M', '2026-08-08 00:52:57', '2026-08-08 00:52:57', 1, NULL, NULL, NULL, NULL),
(193, '58:AE:F1:D1:76:D3', 'Service-Type', ':=', 'Framed-User', '2026-08-08 00:52:57', '2026-08-08 00:52:57', 1, NULL, NULL, NULL, NULL),
(194, '58:AE:F1:D1:76:D3', 'Framed-Pool', ':=', 'dhcp_pool4', '2026-08-08 00:52:57', '2026-08-08 00:52:57', 1, NULL, NULL, NULL, NULL),
(195, '58:AE:F1:D1:76:D3', 'Mikrotik-Address-List', ':=', 'residential_list', '2026-08-08 00:52:57', '2026-08-08 00:52:57', 1, NULL, NULL, NULL, NULL),
(343, 'pauljamesmcartajena', 'Mikrotik-Rate-Limit', ':=', '100M/10M', '2026-08-11 23:19:30', '2026-08-11 23:19:30', 1, NULL, NULL, NULL, NULL),
(344, 'pauljamesmcartajena', 'Service-Type', ':=', 'Framed-User', '2026-08-11 23:19:30', '2026-08-11 23:19:30', 1, NULL, NULL, NULL, NULL),
(345, 'pauljamesmcartajena', 'Framed-Pool', ':=', 'dhcp_pool4', '2026-08-11 23:19:30', '2026-08-11 23:19:30', 1, NULL, NULL, NULL, NULL),
(346, 'pauljamesmcartajena', 'Mikrotik-Address-List', ':=', 'residential_list', '2026-08-11 23:19:30', '2026-08-11 23:19:30', 1, NULL, NULL, NULL, NULL);

--
-- Table: radusergroup
--
DROP TABLE IF EXISTS `radusergroup`;
CREATE TABLE `radusergroup` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `groupname` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `priority` int NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: role_permissions
--
DROP TABLE IF EXISTS `role_permissions`;
CREATE TABLE `role_permissions` (
  `role_id` int unsigned NOT NULL,
  `permission` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`,`permission`),
  CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `role_permissions` (`role_id`, `permission`, `created_at`) VALUES
(1, '*', '2026-08-06 21:47:16'),
(2, 'audit.view', '2026-08-06 21:47:16'),
(2, 'backups.manage', '2026-08-08 12:49:12'),
(2, 'backups.view', '2026-08-08 12:49:12'),
(2, 'branches.manage', '2026-08-06 21:47:16'),
(2, 'branches.view', '2026-08-06 21:47:16'),
(2, 'cron_jobs.manage', '2026-08-08 09:52:38'),
(2, 'cron_jobs.view', '2026-08-08 09:52:38'),
(2, 'employees.manage', '2026-08-06 21:47:16'),
(2, 'employees.view', '2026-08-06 21:47:16'),
(2, 'internal.manage', '2026-08-08 10:23:45'),
(2, 'internal.view', '2026-08-08 10:23:45'),
(2, 'items.manage', '2026-08-07 23:18:27'),
(2, 'items.view', '2026-08-07 23:18:27'),
(2, 'networks.manage', '2026-08-06 21:47:16'),
(2, 'networks.view', '2026-08-06 21:47:16'),
(2, 'roles.view', '2026-08-06 21:47:16'),
(2, 'sms_gateway.manage', '2026-08-06 21:47:16'),
(2, 'sms_gateway.view', '2026-08-06 21:47:16'),
(2, 'subscribers.manage', '2026-08-06 21:47:16'),
(2, 'subscribers.view', '2026-08-06 21:47:16'),
(2, 'teams.manage', '2026-08-11 20:46:02'),
(2, 'teams.view', '2026-08-11 20:46:02'),
(2, 'tickets.process', '2026-08-06 21:47:16'),
(2, 'tickets.view', '2026-08-06 21:47:16'),
(2, 'users.view', '2026-08-06 21:47:16'),
(3, 'backups.view', '2026-08-08 12:49:12'),
(3, 'branches.view', '2026-08-06 21:47:16'),
(3, 'cron_jobs.view', '2026-08-08 09:52:38'),
(3, 'employees.view', '2026-08-06 21:47:16'),
(3, 'internal.view', '2026-08-08 10:23:45'),
(3, 'items.view', '2026-08-07 23:18:27'),
(3, 'networks.view', '2026-08-06 21:47:16'),
(3, 'roles.view', '2026-08-06 21:47:16'),
(3, 'sms_gateway.view', '2026-08-06 21:47:16'),
(3, 'subscribers.view', '2026-08-06 21:47:16'),
(3, 'tickets.view', '2026-08-06 21:47:16'),
(3, 'users.view', '2026-08-06 21:47:16'),
(9, 'audit.view', '2026-08-09 00:17:58'),
(9, 'backups.manage', '2026-08-09 00:17:58'),
(9, 'backups.view', '2026-08-09 00:17:58'),
(9, 'branches.manage', '2026-08-09 00:17:58'),
(9, 'branches.view', '2026-08-09 00:17:58'),
(9, 'cron_jobs.manage', '2026-08-09 00:17:58'),
(9, 'cron_jobs.view', '2026-08-09 00:17:58'),
(9, 'employees.manage', '2026-08-09 00:17:58'),
(9, 'employees.view', '2026-08-09 00:17:58'),
(9, 'internal.manage', '2026-08-09 00:17:58'),
(9, 'internal.view', '2026-08-09 00:17:58'),
(9, 'items.manage', '2026-08-09 00:17:58'),
(9, 'items.view', '2026-08-09 00:17:58'),
(9, 'networks.manage', '2026-08-09 00:17:58'),
(9, 'networks.view', '2026-08-09 00:17:58'),
(9, 'roles.view', '2026-08-09 00:17:58'),
(9, 'sms_gateway.manage', '2026-08-09 00:17:58'),
(9, 'sms_gateway.view', '2026-08-09 00:17:58'),
(9, 'subscribers.manage', '2026-08-09 00:17:58'),
(9, 'subscribers.view', '2026-08-09 00:17:58'),
(9, 'teams.view', '2026-08-11 20:46:02'),
(9, 'tickets.process', '2026-08-09 00:17:58'),
(9, 'tickets.view', '2026-08-09 00:17:58'),
(9, 'users.view', '2026-08-09 00:17:58'),
(13, 'audit.view', '2026-08-11 20:46:02'),
(13, 'backups.manage', '2026-08-11 20:46:02'),
(13, 'backups.view', '2026-08-11 20:46:02'),
(13, 'branches.manage', '2026-08-11 20:46:02'),
(13, 'branches.view', '2026-08-11 20:46:02'),
(13, 'cron_jobs.manage', '2026-08-11 20:46:02'),
(13, 'cron_jobs.view', '2026-08-11 20:46:02'),
(13, 'employees.manage', '2026-08-11 20:46:02'),
(13, 'employees.view', '2026-08-11 20:46:02'),
(13, 'internal.manage', '2026-08-11 20:46:02'),
(13, 'internal.view', '2026-08-11 20:46:02'),
(13, 'items.manage', '2026-08-11 20:46:02'),
(13, 'items.view', '2026-08-11 20:46:02'),
(13, 'networks.manage', '2026-08-11 20:46:02'),
(13, 'networks.view', '2026-08-11 20:46:02'),
(13, 'roles.view', '2026-08-11 20:46:02'),
(13, 'sms_gateway.manage', '2026-08-11 20:46:02'),
(13, 'sms_gateway.view', '2026-08-11 20:46:02'),
(13, 'subscribers.manage', '2026-08-11 20:46:02'),
(13, 'subscribers.view', '2026-08-11 20:46:02'),
(13, 'teams.view', '2026-08-11 20:46:02'),
(13, 'tickets.process', '2026-08-11 20:46:02'),
(13, 'tickets.view', '2026-08-11 20:46:02'),
(13, 'users.view', '2026-08-11 20:46:02');

--
-- Table: roles
--
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`name`),
  KEY `idx_roles_deleted` (`deleted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`, `name`, `description`, `is_system`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 'admin', 'Full system access', 1, 1, NULL, NULL, '2026-08-06 21:47:16', '2026-08-06 21:47:16', NULL, NULL, NULL),
(2, 'staff', 'Operational staff', 1, 1, NULL, NULL, '2026-08-06 21:47:16', '2026-08-06 21:47:16', NULL, NULL, NULL),
(3, 'viewer', 'Read-only access', 1, 1, NULL, NULL, '2026-08-06 21:47:16', '2026-08-06 21:47:16', NULL, NULL, NULL),
(9, 'field_leader', 'Field leader (technician) — executes assigned tickets', 1, 1, NULL, NULL, '2026-08-09 00:17:58', '2026-08-09 00:17:58', NULL, NULL, NULL),
(13, 'technician', 'Technician — executes assigned tickets', 1, 1, NULL, NULL, '2026-08-11 20:46:02', '2026-08-11 20:46:02', NULL, NULL, NULL);

--
-- Table: sms_blasts
--
DROP TABLE IF EXISTS `sms_blasts`;
CREATE TABLE `sms_blasts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `zone_id` int unsigned DEFAULT NULL,
  `zone_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient_count` int unsigned NOT NULL DEFAULT '0',
  `sent_count` int unsigned NOT NULL DEFAULT '0',
  `failed_count` int unsigned NOT NULL DEFAULT '0',
  `status` enum('sent','partial','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sent',
  `sent_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sent_by` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sms_blasts_zone` (`zone_code`),
  KEY `idx_sms_blasts_sent_at` (`sent_at`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: sms_gateway_config
--
DROP TABLE IF EXISTS `sms_gateway_config`;
CREATE TABLE `sms_gateway_config` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gateway_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Traccar SMS Gateway',
  `gateway_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `auth_token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `username` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sms_template` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sms_gateway_config` (`id`, `gateway_name`, `gateway_url`, `auth_token`, `username`, `password`, `sms_template`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(4, 'Traccar SMS Gateway', 'http://192.168.1.100:8082/', '', 'admin', 'admin123', '', 1, 1, NULL, '2026-08-08 12:02:36', '2026-08-08 12:02:36', NULL, NULL, NULL);

--
-- Table: sms_logs
--
DROP TABLE IF EXISTS `sms_logs`;
CREATE TABLE `sms_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `recipient` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('sent','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sent',
  `response` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `sent_by` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sms_logs_recipient` (`recipient`),
  KEY `idx_sms_logs_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sms_logs` (`id`, `recipient`, `message`, `status`, `response`, `error_message`, `sent_by`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, '+639099575101', 'Good Day. Automated message from DALink. A Fiber cable issue is detected in your area. On-going troubleshooting and repair is on-going. Thank you.', 'failed', NULL, 'file_get_contents(http://192.168.1.100:8082/): Failed to open stream: A connection attempt failed because the connected party did not properly respond after a period of time, or established connection failed because connected host has failed to respond', 1, 1, NULL, '2026-08-08 12:03:05', '2026-08-08 12:03:05', NULL, NULL, NULL),
(2, '+639926330882', 'Good Day. Automated message from DALink. A Fiber cable issue is detected in your area. On-going troubleshooting and repair is on-going. Thank you.', 'failed', NULL, 'file_get_contents(http://192.168.1.100:8082/): Failed to open stream: A connection attempt failed because the connected party did not properly respond after a period of time, or established connection failed because connected host has failed to respond', 1, 1, NULL, '2026-08-08 12:03:20', '2026-08-08 12:03:20', NULL, NULL, NULL),
(3, '+639099575101', 'Good Day. Automated message from DALink. A Fiber cable issue is detected in your area. On-going troubleshooting and repair is on-going. Thank you.', 'failed', NULL, 'file_get_contents(http://192.168.1.100:8082/): Failed to open stream: A connection attempt failed because the connected party did not properly respond after a period of time, or established connection failed because connected host has failed to respond', 1, 1, NULL, '2026-08-08 13:08:11', '2026-08-08 13:08:11', NULL, NULL, NULL),
(4, '+639926330882', 'Good Day. Automated message from DALink. A Fiber cable issue is detected in your area. On-going troubleshooting and repair is on-going. Thank you.', 'failed', NULL, 'file_get_contents(http://192.168.1.100:8082/): Failed to open stream: A connection attempt failed because the connected party did not properly respond after a period of time, or established connection failed because connected host has failed to respond', 1, 1, NULL, '2026-08-08 13:08:26', '2026-08-08 13:08:26', NULL, NULL, NULL);

--
-- Table: sms_templates
--
DROP TABLE IF EXISTS `sms_templates`;
CREATE TABLE `sms_templates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `template_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sms_templates_active` (`is_active`),
  KEY `idx_sms_templates_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sms_templates` (`id`, `template_name`, `body`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(3, 'Fiber Issue', 'Good Day. Automated message from DALink. A Fiber cable issue is detected in your area. On-going troubleshooting and repair is on-going. Thank you.', 1, 1, NULL, '2026-08-08 12:00:54', '2026-08-08 12:00:54', NULL, NULL, NULL),
(4, 'Repair Ticket', 'A repair ticket is issued in your name. Thank you', 1, 1, NULL, '2026-08-08 12:01:44', '2026-08-08 12:01:44', NULL, NULL, NULL);

--
-- Table: subscriber_check
--
DROP TABLE IF EXISTS `subscriber_check`;
CREATE TABLE `subscriber_check` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned NOT NULL,
  `attribute_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `op` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '=',
  `value` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_subscriber_check_subscriber` (`subscriber_id`),
  CONSTRAINT `fk_subscriber_check_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: subscriber_onu
--
DROP TABLE IF EXISTS `subscriber_onu`;
CREATE TABLE `subscriber_onu` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned NOT NULL,
  `olt_id` int unsigned DEFAULT NULL,
  `pon_port` int unsigned DEFAULT NULL,
  `onu_index` int unsigned DEFAULT NULL,
  `ont_serial` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vlan` int unsigned DEFAULT NULL,
  `authorized_at` datetime DEFAULT NULL,
  `authorized_by` int DEFAULT NULL,
  `note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sub_onu_subscriber` (`subscriber_id`),
  UNIQUE KEY `uq_sub_onu_serial` (`ont_serial`),
  KEY `idx_sub_onu_olt` (`olt_id`,`pon_port`,`onu_index`),
  KEY `idx_sub_onu_authorized` (`authorized_at`),
  CONSTRAINT `fk_sub_onu_olt` FOREIGN KEY (`olt_id`) REFERENCES `olt_devices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sub_onu_sub` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=308 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `subscriber_onu` (`id`, `subscriber_id`, `olt_id`, `pon_port`, `onu_index`, `ont_serial`, `vlan`, `authorized_at`, `authorized_by`, `note`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(13, 1, 4, 1, 1, 'GZTZ42b2d240', NULL, NULL, NULL, NULL, '2026-08-07 20:51:52', '2026-08-08 00:29:25', 1, 1),
(25, 10, 4, 1, 2, 'HWTC8d135ea8', NULL, NULL, NULL, NULL, '2026-08-07 21:31:12', '2026-08-08 16:17:58', 1, 1),
(29, 43, 4, 1, 3, 'FHTT99d176d0', NULL, NULL, NULL, NULL, '2026-08-07 22:15:13', '2026-08-07 22:17:09', 1, 1);

--
-- Table: subscriber_reply
--
DROP TABLE IF EXISTS `subscriber_reply`;
CREATE TABLE `subscriber_reply` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned NOT NULL,
  `attribute_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `op` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '=',
  `value` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_removed` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_subscriber_reply_subscriber` (`subscriber_id`),
  CONSTRAINT `fk_subscriber_reply_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: subscribers
--
DROP TABLE IF EXISTS `subscribers`;
CREATE TABLE `subscribers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `middle_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `last_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `suffix` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `gender` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Philippines',
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mobile_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `secondary_mobile_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `house_no` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `street` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `subdivision` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `barangay` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `city` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `province` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `place_of_birth` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `general_address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `client_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Residential',
  `branch_id` int unsigned DEFAULT NULL,
  `plan_id` int unsigned DEFAULT NULL,
  `zone_id` int unsigned DEFAULT NULL,
  `node_id` int unsigned DEFAULT NULL,
  `port_number` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expiration_date` date DEFAULT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `additional_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `pppoe_username` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `radius_password` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `simultaneous_use` int NOT NULL DEFAULT '1',
  `auth_type` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pppoe',
  `auth_field` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'radius',
  `device_nas_id` int unsigned DEFAULT NULL,
  `ppp_profile_id` int unsigned DEFAULT NULL,
  `mac_address` varchar(17) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `radius_username` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subscribers_pppoe_username` (`pppoe_username`),
  KEY `idx_subscribers_name` (`last_name`,`first_name`),
  KEY `idx_subscribers_status` (`status`),
  KEY `idx_subscribers_branch` (`branch_id`),
  KEY `idx_subscribers_plan` (`plan_id`),
  KEY `idx_subscribers_node` (`node_id`),
  KEY `idx_subscribers_zone` (`zone_id`),
  CONSTRAINT `fk_subscribers_zone` FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=721 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `subscribers` (`id`, `first_name`, `middle_name`, `last_name`, `suffix`, `gender`, `country`, `email`, `phone`, `mobile_number`, `secondary_mobile_number`, `house_no`, `street`, `subdivision`, `barangay`, `city`, `province`, `date_of_birth`, `place_of_birth`, `latitude`, `longitude`, `general_address`, `client_type`, `branch_id`, `plan_id`, `zone_id`, `node_id`, `port_number`, `expiration_date`, `status`, `notes`, `additional_notes`, `pppoe_username`, `radius_password`, `simultaneous_use`, `auth_type`, `auth_field`, `device_nas_id`, `ppp_profile_id`, `mac_address`, `radius_username`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 'PAUL JAMES', 'MICULOB', 'CARTAJENA', 'JR', 'Male', 'Philippines', 'cardasda@gmail.com', '', '09099575101', '09926330882', '', 'PUROK 2', '', 'MAYACABAC', 'DAUIS', 'BOHOL', '2026-08-04', 'TAGOLOAN MISAMIS ORIENTAL', '9.6131160', '123.8674000', 'PUROK 2 BAGONG SILANG MAYACABAC, DAUIS, BOHOL', 'Residential', 21, 3, 17, 31, NULL, '2026-09-01', 'active', '', '', 'pauljamesmcartajena', '9365494845', 1, 'pppoe', 'device', 3, NULL, '98:A9:42:B2:D2:40', 'pauljamesmcartajena', 1, 1, '2026-08-04 19:43:36', '2026-08-11 23:05:11', NULL, NULL, NULL),
(10, 'KHRISTIAN', '', 'CAMARILLO', '', 'Female', 'Philippines', '', '', '', '', '', '', '', 'MAYACABAC', 'TAGBILARAN CITY', 'BOHOL', NULL, '', NULL, NULL, 'TAMBLOT COGON, TAGBILARAN CITY, BOHOL', 'Residential', 21, NULL, NULL, 30, NULL, '2026-09-01', 'active', '', '', 'khristiancamarillo', '5440146447', 1, 'pppoe', 'radius', NULL, NULL, NULL, NULL, 1, 1, '2026-08-04 20:56:06', '2026-08-08 16:18:06', NULL, NULL, NULL),
(43, 'MA JEAN', '', 'PAREDES', '', 'Female', 'Philippines', 'majeanparedes@gmail.com', '', '0909950000', '', '', '', '', 'MAYACABAC', 'TAGBILARAN CITY', 'BOHOL', NULL, '', '9.6185590', '123.8646030', 'TAMBLOT COGON, TAGBILARAN CITY, BOHOL', 'Residential', 21, 3, 17, 30, '1', '2026-08-31', 'active', '', '', 'majeanparedes', '7835730660', 1, 'ipoe', 'radius', NULL, NULL, '58:AE:F1:D1:76:D3', '58:AE:F1:D1:76:D3', 1, 1, '2026-08-07 22:14:56', '2026-08-08 15:46:16', NULL, NULL, NULL),
(92, 'TestPlanCheck', '', 'Subscriber', '', NULL, 'Philippines', '', '', '', '', '', '', '', 'Center', 'Metro', 'Central', NULL, '', NULL, NULL, '', 'Residential', 1, 71, NULL, NULL, NULL, NULL, 'active', NULL, NULL, 'testplancheck1786120964', '1234567890', 1, 'pppoe', 'radius', NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-08 00:42:44', '2026-08-08 00:42:44', NULL, NULL, NULL),
(93, 'TestPlanCheck', '', 'Subscriber', '', NULL, 'Philippines', '', '', '', '', '', '', '', 'Center', 'Metro', 'Central', NULL, '', NULL, NULL, '', 'Residential', 1, 72, NULL, NULL, NULL, NULL, 'active', NULL, NULL, 'testplancheck1786120974', '1234567890', 1, 'pppoe', 'radius', NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-08 00:42:54', '2026-08-08 00:42:54', NULL, NULL, NULL);

--
-- Table: team_members
--
DROP TABLE IF EXISTS `team_members`;
CREATE TABLE `team_members` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `team_id` int unsigned NOT NULL,
  `employee_id` int unsigned NOT NULL,
  `team_role` enum('team_leader','team_member') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'team_member',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_team_members_team_employee` (`team_id`,`employee_id`),
  KEY `idx_team_members_employee` (`employee_id`),
  CONSTRAINT `fk_team_members_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_team_members_team` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `team_members` (`id`, `team_id`, `employee_id`, `team_role`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 1, 10, 'team_leader', NULL, NULL, '2026-08-11 20:46:02', '2026-08-11 20:46:02', NULL, NULL, NULL),
(2, 1, 11, 'team_member', NULL, NULL, '2026-08-11 20:46:02', '2026-08-11 20:46:02', NULL, NULL, NULL);

--
-- Table: teams
--
DROP TABLE IF EXISTS `teams`;
CREATE TABLE `teams` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_teams_branch` (`branch_id`),
  CONSTRAINT `fk_teams_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `teams` (`id`, `branch_id`, `name`, `description`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 21, 'Main Office Team', 'Field technicians assigned to the Main Office', 1, NULL, NULL, '2026-08-11 20:46:02', '2026-08-11 20:46:02', NULL, NULL, NULL);

--
-- Table: ticket_subscribers
--
DROP TABLE IF EXISTS `ticket_subscribers`;
CREATE TABLE `ticket_subscribers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` int unsigned NOT NULL,
  `subscriber_id` int unsigned NOT NULL,
  `link_state` varchar(24) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `link_last_seen` datetime DEFAULT NULL,
  `link_checked_at` datetime DEFAULT NULL,
  `checked_by` int unsigned DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int DEFAULT NULL,
  `deleted_remarks` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ticket_sub_subscriber` (`ticket_id`,`subscriber_id`),
  KEY `idx_ticket_sub_ticket` (`ticket_id`),
  KEY `idx_ticket_sub_subscriber` (`subscriber_id`),
  CONSTRAINT `fk_ticket_sub_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ticket_sub_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=373 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ticket_subscribers` (`id`, `ticket_id`, `subscriber_id`, `link_state`, `link_last_seen`, `link_checked_at`, `checked_by`, `notes`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_at`, `deleted_by`, `deleted_remarks`) VALUES
(145, 90, 10, NULL, NULL, '2026-08-10 11:22:14', 32, NULL, '2026-08-10 18:58:34', '2026-08-10 19:22:14', 1, 32, NULL, NULL, NULL),
(267, 165, 1, NULL, NULL, NULL, NULL, NULL, '2026-08-10 21:10:47', '2026-08-10 21:10:47', 1, NULL, NULL, NULL, NULL),
(268, 165, 43, NULL, NULL, NULL, NULL, NULL, '2026-08-10 21:10:47', '2026-08-10 21:10:47', 1, NULL, NULL, NULL, NULL);

--
-- Table: tickets
--
DROP TABLE IF EXISTS `tickets`;
CREATE TABLE `tickets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned DEFAULT NULL,
  `subject` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `priority` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `category` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'repair',
  `scheduled_at` datetime DEFAULT NULL,
  `contact_person` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `branch_id` int unsigned DEFAULT NULL,
  `plan_id` int unsigned DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `agent_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assigned_to` int unsigned DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int DEFAULT NULL,
  `deleted_remarks` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tickets_subscriber` (`subscriber_id`),
  KEY `idx_tickets_status` (`status`),
  KEY `idx_tickets_priority` (`priority`),
  KEY `idx_tickets_deleted` (`deleted_at`),
  CONSTRAINT `fk_tickets_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=232 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tickets` (`id`, `subscriber_id`, `subject`, `description`, `status`, `priority`, `category`, `type`, `scheduled_at`, `contact_person`, `contact_number`, `address`, `branch_id`, `plan_id`, `remarks`, `agent_name`, `assigned_to`, `resolved_at`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_at`, `deleted_by`, `deleted_remarks`) VALUES
(90, 10, 'Repair - KHRISTIAN CAMARILLO', 'dasdas', 'open', 'medium', 'technical', 'repair', '2026-08-10 18:58:00', NULL, NULL, NULL, 21, NULL, NULL, NULL, 8, NULL, '2026-08-10 18:58:34', '2026-08-10 18:58:34', 1, NULL, NULL, NULL, NULL),
(165, 1, 'Repair - PAUL JAMES CARTAJENA', 'Repair - LOS in Zone DM-P1 (2 subscribers)', 'open', 'medium', '', 'repair', NULL, NULL, NULL, NULL, 21, NULL, NULL, NULL, 8, NULL, '2026-08-10 21:10:47', '2026-08-10 21:10:47', 1, NULL, NULL, NULL, NULL);

--
-- Table: users
--
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `role` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'viewer',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `email`, `role`, `is_active`, `last_login_at`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 'admin', '$2y$10$yNa.dqEuqHBtPThhZKZbw.0zJ8ZqDP1XzHxbXjM0ob7C5EKJhgoyS', 'Administrator', 'admin@noxradius.local', 'admin', 1, '2026-08-11 07:48:02', '2026-08-01 09:17:57', '2026-08-11 15:48:02', NULL, NULL, NULL, NULL, NULL),
(2, 'staff', '$2y$10$vhGR17jFmAXneC8SX8r2UOGyq09.JHbOP6D/cp1eU4cxL5Aj8hZgO', 'Staff Member', 'staff@noxradius.local', 'staff', 1, NULL, '2026-08-01 09:36:19', '2026-08-01 09:36:19', NULL, NULL, NULL, NULL, NULL),
(3, 'viewer', '$2y$10$nsEo3UAj0kiLrALyAa324eabCrix2U48EuxKp6fKuH2RNUfBCzImS', 'View Only User', 'viewer@noxradius.local', 'viewer', 1, NULL, '2026-08-01 09:36:19', '2026-08-01 09:36:19', NULL, NULL, NULL, NULL, NULL),
(32, 'technician', '$2y$10$4.tzRxxxkaYUYe5EJFfnreq9TtgEmkANESL9Qnzf5rQ4r4AXoIfGy', 'GIANNY ARANA', 'giannyarana982@gmail.com', 'field_leader', 1, '2026-08-10 10:58:10', '2026-08-10 18:57:54', '2026-08-10 18:58:10', 1, NULL, NULL, NULL, NULL);

--
-- Table: vlans
--
DROP TABLE IF EXISTS `vlans`;
CREATE TABLE `vlans` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `vlan_id` int unsigned NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vlans_id` (`vlan_id`),
  KEY `idx_vlans_deleted` (`deleted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: zones
--
DROP TABLE IF EXISTS `zones`;
CREATE TABLE `zones` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `zone_code` varchar(50) NOT NULL,
  `zone_description` text,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int DEFAULT NULL,
  `deleted_remarks` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_zones_code` (`zone_code`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `zones` (`id`, `zone_code`, `zone_description`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_at`, `deleted_by`, `deleted_remarks`) VALUES
(17, 'DM-P1', 'DAUIS-MAYACABAC PUROK 1', NULL, NULL, 1, 1, NULL, NULL, NULL);

SET FOREIGN_KEY_CHECKS = 1;
