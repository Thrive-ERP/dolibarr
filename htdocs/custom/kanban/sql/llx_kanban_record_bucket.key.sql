ALTER TABLE llx_kanban_record_bucket
  ADD UNIQUE KEY uk_kanban_record_bucket_entity_record (entity, element_type, fk_record),
  ADD KEY idx_kanban_record_bucket_entity_bucket (entity, fk_bucket),
  ADD KEY idx_kanban_record_bucket_fk_user (fk_user);
