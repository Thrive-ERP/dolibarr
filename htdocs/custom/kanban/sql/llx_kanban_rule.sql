CREATE TABLE llx_kanban_rule (
  rowid integer AUTO_INCREMENT PRIMARY KEY,
  entity integer NOT NULL DEFAULT 1,
  fk_bucket integer NOT NULL,
  priority integer NOT NULL DEFAULT 0,
  field_name varchar(32) NOT NULL,
  rule_operator varchar(8) NOT NULL DEFAULT '=',
  rule_value varchar(128) NOT NULL,
  active smallint NOT NULL DEFAULT 1,
  datec datetime NOT NULL,
  tms timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=innodb;
