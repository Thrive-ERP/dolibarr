ALTER TABLE llx_kanban_bucket
  ADD UNIQUE KEY uk_kanban_bucket_entity_type_code (entity, element_type, code),
  ADD KEY idx_kanban_bucket_entity_type_active (entity, element_type, active);
