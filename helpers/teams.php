<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (!function_exists('team_list_for_user')) {
    /**
     * Teams the given user's employee record is a member of.
     * Returns each team with the user's own team_role as `my_role`.
     */
    function team_list_for_user(int $userId): array
    {
        return db_fetch_all(
            'SELECT t.id, t.name, t.description, t.branch_id,
                    b.name AS branch_name,
                    tm.team_role AS my_role
             FROM team_members tm
             INNER JOIN teams t ON t.id = tm.team_id AND t.deleted_at IS NULL
             LEFT JOIN branches b ON b.id = t.branch_id AND b.deleted_at IS NULL
             WHERE tm.deleted_at IS NULL
               AND tm.employee_id IN (
                   SELECT id FROM employees WHERE user_id = :uid AND deleted_at IS NULL
               )
             ORDER BY t.name',
            ['uid' => $userId]
        );
    }
}

if (!function_exists('team_list_all_active')) {
    /**
     * All active teams. Used as an oversight fallback for users who can
     * teams.manage but are not themselves assigned to a team.
     */
    function team_list_all_active(): array
    {
        return db_fetch_all(
            'SELECT t.id, t.name, t.description, t.branch_id,
                    b.name AS branch_name,
                    "" AS my_role
             FROM teams t
             LEFT JOIN branches b ON b.id = t.branch_id AND b.deleted_at IS NULL
             WHERE t.deleted_at IS NULL
             ORDER BY t.name'
        );
    }
}

if (!function_exists('team_roster_for_date')) {
    /**
     * Daily team composition for a given date (YYYY-MM-DD). Returns rows with
     * the employee's name and position, leaders first. Empty when no roster
     * has been recorded for that date.
     */
    function team_roster_for_date(string $date): array
    {
        return db_fetch_all(
            'SELECT r.id, r.roster_date, r.team_id, r.team_role, r.employee_id,
                    CONCAT(e.first_name, " ", e.last_name) AS name,
                    e.position, e.status AS employee_status
             FROM team_rosters r
             INNER JOIN employees e ON e.id = r.employee_id AND e.deleted_at IS NULL
             WHERE r.roster_date = :date AND r.deleted_at IS NULL
             ORDER BY (r.team_role = "team_leader") DESC, e.first_name, e.last_name',
            ['date' => $date]
        );
    }
}

if (!function_exists('team_roster_employees')) {
    /**
     * Active employees available to be picked as team leader / member on the
     * technician dashboard. Includes their position and any team membership.
     */
    function team_roster_employees(): array
    {
        return db_fetch_all(
            'SELECT e.id, CONCAT(e.first_name, " ", e.last_name) AS name,
                    e.position, e.status
             FROM employees e
             WHERE e.deleted_at IS NULL AND e.status = "active"
             ORDER BY e.first_name, e.last_name'
        );
    }
}

if (!function_exists('team_composition')) {
    /**
     * The current persistent team composition (no date). Returns rows with the
     * employee's name and position, the field leader first where present.
     * Empty when no field leader or members are currently on duty.
     */
    function team_composition(): array
    {
        return db_fetch_all(
            'SELECT c.id, c.team_role, c.employee_id,
                    CONCAT(e.first_name, " ", e.last_name) AS name,
                    e.position, e.status AS employee_status
             FROM team_compositions c
             INNER JOIN employees e ON e.id = c.employee_id AND e.deleted_at IS NULL
             WHERE c.deleted_at IS NULL
             ORDER BY (c.team_role = "team_leader") DESC, e.first_name, e.last_name'
        );
    }
}

if (!function_exists('team_roster_by_role')) {
    /**
     * Active employees whose linked login account carries one of the given
     * roles. Field leaders are picked from role 'field_leader' and team
     * members from role 'technician', so the roster card can present two
     * separate candidate lists (leader column vs member column).
     */
    function team_roster_by_role(array $roles): array
    {
        $placeholders = [];
        $params = [];
        foreach ($roles as $i => $role) {
            $placeholders[] = ':r' . $i;
            $params['r' . $i] = $role;
        }
        if ($placeholders === []) {
            return [];
        }
        return db_fetch_all(
            'SELECT e.id, CONCAT(e.first_name, " ", e.last_name) AS name,
                    e.position, e.status, u.role
             FROM employees e
             INNER JOIN users u ON u.id = e.user_id AND u.deleted_at IS NULL AND u.is_active = 1
             WHERE e.deleted_at IS NULL AND e.status = "active"
               AND u.role IN (' . implode(', ', $placeholders) . ')
             ORDER BY e.first_name, e.last_name',
            $params
        );
    }
}

if (!function_exists('team_members_with_counts')) {
    /**
     * Team members (team_leader first) with today / overdue ticket counts.
     * today    = tickets created today.
     * overdue  = past scheduled_at, not yet resolved/closed.
     */
    function team_members_with_counts(int $teamId): array
    {
        $members = db_fetch_all(
            'SELECT tm.id, tm.team_role, e.id AS employee_id,
                    CONCAT(e.first_name, " ", e.last_name) AS name,
                    e.position, e.phone, e.email, e.status AS employee_status
             FROM team_members tm
             INNER JOIN employees e ON e.id = tm.employee_id AND e.deleted_at IS NULL
             WHERE tm.team_id = :tid AND tm.deleted_at IS NULL
             ORDER BY (tm.team_role = "team_leader") DESC, e.first_name, e.last_name',
            ['tid' => $teamId]
        );

        if ($members === []) {
            return [];
        }

        $employeeIds = array_map(fn($m) => (int) $m['employee_id'], $members);
        $placeholders = [];
        $params = [];
        foreach ($employeeIds as $i => $empId) {
            $placeholders[] = ':e' . $i;
            $params['e' . $i] = $empId;
        }

        $countRows = db_fetch_all(
            'SELECT t.assigned_to AS emp_id,
                    SUM(CASE WHEN DATE(t.created_at) = CURDATE() THEN 1 ELSE 0 END) AS today,
                    SUM(CASE WHEN t.scheduled_at IS NOT NULL AND t.scheduled_at < NOW()
                                  AND t.status NOT IN ("resolved", "closed") THEN 1 ELSE 0 END) AS overdue
             FROM tickets t
             WHERE t.deleted_at IS NULL AND t.assigned_to IN (' . implode(', ', $placeholders) . ')
             GROUP BY t.assigned_to',
            $params
        );

        $countMap = [];
        foreach ($countRows as $row) {
            $countMap[(int) $row['emp_id']] = [
                'today' => (int) $row['today'],
                'overdue' => (int) $row['overdue'],
            ];
        }

        foreach ($members as $i => $m) {
            $members[$i]['today'] = $countMap[(int) $m['employee_id']]['today'] ?? 0;
            $members[$i]['overdue'] = $countMap[(int) $m['employee_id']]['overdue'] ?? 0;
        }

        return $members;
    }
}

if (!function_exists('team_tickets_with_coords')) {
    /**
     * The team's workload for the map: tickets created today OR overdue,
     * assigned to a team member, with coordinates taken from the subscriber
     * and falling back to the subscriber's node.
     */
    function team_tickets_with_coords(int $teamId): array
    {
        $rows = db_fetch_all(
            'SELECT t.id, t.subject, t.status, t.priority, t.type, t.assigned_to,
                    t.created_at, t.scheduled_at,
                    CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
                    s.latitude AS sub_lat, s.longitude AS sub_lng,
                    n.latitude AS node_lat, n.longitude AS node_lng,
                    CONCAT(e.first_name, " ", e.last_name) AS assigned_name
             FROM tickets t
             LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
             LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
             LEFT JOIN employees e ON e.id = t.assigned_to AND e.deleted_at IS NULL
             WHERE t.deleted_at IS NULL
               AND t.assigned_to IN (
                   SELECT employee_id FROM team_members
                   WHERE team_id = :tid AND deleted_at IS NULL
               )
               AND (
                   DATE(t.created_at) = CURDATE()
                   OR (t.scheduled_at IS NOT NULL AND t.scheduled_at < NOW()
                       AND t.status NOT IN ("resolved", "closed"))
               )
             ORDER BY t.created_at DESC',
            ['tid' => $teamId]
        );

        $points = [];
        foreach ($rows as $t) {
            $point = _ticket_to_point($t);
            if ($point !== null) {
                $points[] = $point;
            }
        }

        return $points;
    }
}

if (!function_exists('technician_candidates')) {
    /**
     * Active employees that a field leader can assign as today's team leader or
     * team member (the "technicians table" picker source).
     */
    function technician_candidates(): array
    {
        return db_fetch_all(
            'SELECT e.id, CONCAT(e.first_name, " ", e.last_name) AS name,
                    e.position, e.status, e.branch_id, b.name AS branch_name
             FROM employees e
             LEFT JOIN branches b ON b.id = e.branch_id AND b.deleted_at IS NULL
             WHERE e.deleted_at IS NULL AND e.status = "active"
             ORDER BY e.first_name, e.last_name'
        );
    }
}

if (!function_exists('technicians_for_date')) {
    /**
     * Daily composition for a given field leader (by_user_id) and work date
     * (YYYY-MM-DD). Leaders first, then members. Returns rows with the
     * employee's name, role, and the initial GPS fix.
     */
    function technicians_for_date(int $userId, string $date): array
    {
        return db_fetch_all(
            'SELECT t.id, t.employee_id, t.gps_coordinate, t.team_role, t.work_date,
                    t.by_user_id,
                    CONCAT(e.first_name, " ", e.last_name) AS name,
                    e.position, e.status AS employee_status
             FROM technicians t
             INNER JOIN employees e ON e.id = t.employee_id AND e.deleted_at IS NULL
             WHERE t.by_user_id = :uid AND t.work_date = :date AND t.deleted_at IS NULL
             ORDER BY (t.team_role = "leader") DESC, e.first_name, e.last_name',
            ['uid' => $userId, 'date' => $date]
        );
    }
}

if (!function_exists('technician_today_for_user')) {
    /** Today's composition for the logged-in field leader. */
    function technician_today_for_user(int $userId): array
    {
        return technicians_for_date($userId, date('Y-m-d'));
    }
}

if (!function_exists('technician_latest_locations')) {
    /**
     * Most recent GPS broadcast per employee for a field leader's device.
     * Used to show where the team currently is.
     */
    function technician_latest_locations(int $userId): array
    {
        $rows = db_fetch_all(
            'SELECT l.employee_id, l.team_role, l.latitude, l.longitude, l.recorded_at,
                    CONCAT(e.first_name, " ", e.last_name) AS name
             FROM technician_locations l
             INNER JOIN employees e ON e.id = l.employee_id AND e.deleted_at IS NULL
             WHERE l.by_user_id = :uid
               AND l.id = (
                   SELECT MAX(l2.id) FROM technician_locations l2
                   WHERE l2.employee_id = l.employee_id AND l2.by_user_id = l.by_user_id
               )
             ORDER BY e.first_name, e.last_name',
            ['uid' => $userId]
        );
        foreach ($rows as $i => $r) {
            $rows[$i]['employee_id'] = (int) $r['employee_id'];
            $rows[$i]['latitude'] = (float) $r['latitude'];
            $rows[$i]['longitude'] = (float) $r['longitude'];
        }
        return $rows;
    }
}

if (!function_exists('teams_for_branch')) {
    /**
     * Active teams belonging to a branch, for the ticket assignment form.
     */
    function teams_for_branch(int $branchId): array
    {
        if ($branchId <= 0) {
            return [];
        }
        return db_fetch_all(
            'SELECT t.id, t.name
             FROM teams t
             WHERE t.deleted_at IS NULL AND t.is_active = 1 AND t.branch_id = :branch
             ORDER BY t.name',
            ['branch' => $branchId]
        );
    }
}

if (!function_exists('_ticket_to_point')) {
    /**
     * Builds a map point for a ticket row, using the subscriber's coordinates
     * and falling back to the subscriber's node. Returns null when neither
     * source has coordinates.
     */
    function _ticket_to_point(array $t): ?array
    {
        $lat = null;
        $lng = null;
        if (($t['sub_lat'] ?? '') !== '' && ($t['sub_lng'] ?? '') !== '') {
            $lat = (float) $t['sub_lat'];
            $lng = (float) $t['sub_lng'];
        } elseif (($t['node_lat'] ?? '') !== '' && ($t['node_lng'] ?? '') !== '') {
            $lat = (float) $t['node_lat'];
            $lng = (float) $t['node_lng'];
        }
        if ($lat === null || $lng === null) {
            return null;
        }
        return [
            'id' => (int) $t['id'],
            'subject' => (string) $t['subject'],
            'status' => (string) $t['status'],
            'priority' => (string) $t['priority'],
            'type' => (string) ($t['type'] ?? 'repair'),
            'assigned_to' => $t['assigned_to'] !== null ? (int) $t['assigned_to'] : null,
            'assigned_name' => $t['assigned_name'] !== null ? (string) $t['assigned_name'] : '',
            'subscriber_name' => (string) ($t['subscriber_name'] ?? ''),
            'created_at' => (string) $t['created_at'],
            'scheduled_at' => $t['scheduled_at'] !== null ? (string) $t['scheduled_at'] : null,
            'latitude' => $lat,
            'longitude' => $lng,
        ];
    }
}

if (!function_exists('technician_workload')) {
    /**
     * A technician's personal workload: stats (open / today / overdue),
     * their active assigned tickets, and map points (subscriber coordinates
     * falling back to the node).
     */
    function technician_workload(int $employeeId): array
    {
        $statsRow = db_fetch_one(
            'SELECT
                SUM(CASE WHEN t.status NOT IN ("resolved", "closed") THEN 1 ELSE 0 END) AS open_count,
                SUM(CASE WHEN DATE(t.created_at) = CURDATE() THEN 1 ELSE 0 END) AS today_count,
                SUM(CASE WHEN t.scheduled_at IS NOT NULL AND t.scheduled_at < NOW()
                              AND t.status NOT IN ("resolved", "closed") THEN 1 ELSE 0 END) AS overdue_count
             FROM tickets t
             WHERE t.deleted_at IS NULL AND t.assigned_to = :eid',
            ['eid' => $employeeId]
        );

        $rows = db_fetch_all(
            'SELECT t.id, t.subject, t.status, t.priority, t.type,
                    t.scheduled_at, t.created_at, t.assigned_to,
                    CONCAT(e.first_name, " ", e.last_name) AS assigned_name,
                    CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
                    s.latitude AS sub_lat, s.longitude AS sub_lng,
                    n.latitude AS node_lat, n.longitude AS node_lng
             FROM tickets t
             LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
             LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
             LEFT JOIN employees e ON e.id = t.assigned_to AND e.deleted_at IS NULL
             WHERE t.deleted_at IS NULL
               AND t.assigned_to = :eid
               AND t.status NOT IN ("resolved", "closed")
             ORDER BY (t.scheduled_at IS NOT NULL AND t.scheduled_at < NOW()) DESC, t.created_at DESC',
            ['eid' => $employeeId]
        );

        $points = [];
        foreach ($rows as $t) {
            $point = _ticket_to_point($t);
            if ($point !== null) {
                $points[] = $point;
            }
        }

        return [
            'stats' => [
                'open' => (int) ($statsRow['open_count'] ?? 0),
                'today' => (int) ($statsRow['today_count'] ?? 0),
                'overdue' => (int) ($statsRow['overdue_count'] ?? 0),
            ],
            'tickets' => $rows,
            'points' => $points,
        ];
    }
}
