CREATE TABLE llx_kanban_record_bucket (
  rowid integer AUTO_INCREMENT PRIMARY KEY,
  entity integer NOT NULL DEFAULT 1,
  element_type varchar(32) NOT NULL,
  fk_record integer NOT NULL,
  fk_bucket integer NOT NULL,
  source varchar(16) NOT NULL DEFAULT 'manual',
  fk_user integer NOT NULL,
  date_moved datetime NOT NULL
) ENGINE=innodb;
