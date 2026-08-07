-- Migration: 20260808150000_align_freeradius_schema
-- Purpose: Align the FreeRADIUS tables with database/schema.sql (official FreeRADIUS MySQL schema):
--          radacct column lengths + indexes, radpostauth fractional-precision timestamp + class
--          index, and the missing nasreload table.
-- Safe: NO
-- Destructive: YES - drops radacct.groupname (unused, 0 non-empty rows; user-approved) and
--               changes radacct.acctuniqueid from a plain key to a UNIQUE key.

-- radacct: widen columns to official lengths
ALTER TABLE radacct
    MODIFY COLUMN connectinfo_start varchar(128) DEFAULT NULL,
    MODIFY COLUMN connectinfo_stop varchar(128) DEFAULT NULL,
    MODIFY COLUMN framedipv6address varchar(45) NOT NULL DEFAULT '',
    MODIFY COLUMN framedipv6prefix varchar(45) NOT NULL DEFAULT '',
    MODIFY COLUMN delegatedipv6prefix varchar(45) NOT NULL DEFAULT '';

-- radacct: drop groupname (not present in official schema; user-approved)
ALTER TABLE radacct DROP COLUMN groupname;

-- radacct: official indexes (acctuniqueid unique, plus username/ipv6/interface/class keys)
ALTER TABLE radacct
    DROP INDEX acctuniqueid,
    ADD UNIQUE KEY acctuniqueid (acctuniqueid),
    ADD KEY username (username),
    ADD KEY framedipv6address (framedipv6address),
    ADD KEY framedipv6prefix (framedipv6prefix),
    ADD KEY framedinterfaceid (framedinterfaceid),
    ADD KEY delegatedipv6prefix (delegatedipv6prefix),
    ADD KEY class (class);

-- radpostauth: fractional-precision timestamp + class index (per official schema)
ALTER TABLE radpostauth
    MODIFY COLUMN authdate timestamp(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    DROP INDEX authdate,
    ADD KEY class (class);

-- nasreload: missing from the current schema
CREATE TABLE IF NOT EXISTS nasreload (
    nasipaddress varchar(15) NOT NULL,
    reloadtime datetime NOT NULL,
    PRIMARY KEY (nasipaddress)
) ENGINE=InnoDB;
