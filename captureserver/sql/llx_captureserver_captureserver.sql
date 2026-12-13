-- Copyright (C) ---Put here your own copyright and developer email---
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program.  If not, see http://www.gnu.org/licenses/.


CREATE TABLE llx_captureserver_captureserver(
	-- BEGIN MODULEBUILDER FIELDS
	rowid INTEGER AUTO_INCREMENT PRIMARY KEY,
	entity INTEGER DEFAULT 1 NOT NULL,
	ref VARCHAR(255),
	label VARCHAR(255),
	type VARCHAR(32),
	content text NULL,
	qty INTEGER,
	ip varchar(255),
	status INTEGER,
	date_creation DATETIME NOT NULL,
	tms TIMESTAMP,
	comment varchar(1024) NULL,
	import_key VARCHAR(14),
	datesys VARCHAR(32),

	versiondolibarr VARCHAR(128),
	versionblockedlog VARCHAR(128),
	versionblockedlogcert VARCHAR(128),
	country_code VARCHAR(8),
	company_state VARCHAR(128),
	registerid VARCHAR(128),
	registeremail VARCHAR(128),
	previousrowid INTEGER,
	previoussignature VARCHAR(128),
	previousdatecreation VARCHAR(32),
	lastrowid INTEGER,
	lastsignature VARCHAR(128),
	lastdatecreation VARCHAR(32),
	registername VARCHAR(128),
	registerprofid VARCHAR(128)
	-- END MODULEBUILDER FIELDS
) ENGINE=innodb;
