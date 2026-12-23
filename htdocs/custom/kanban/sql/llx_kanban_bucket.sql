CREATE TABLE llx_kanban_bucket (
  rowid integer AUTO_INCREMENT PRIMARY KEY,
  entity integer NOT NULL DEFAULT 1,
  element_type varchar(32) NOT NULL,
  code varchar(64) NOT NULL,
  label varchar(128) NOT NULL,
  sort_order integer NOT NULL DEFAULT 0,
  color varchar(7) NOT NULL DEFAULT '#5B6B7A',
  active smallint NOT NULL DEFAULT 1,
  wip_limit integer NOT NULL DEFAULT 0,
  final_days integer NOT NULL DEFAULT 0,
  datec datetime NOT NULL,
  tms timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=innodb;
