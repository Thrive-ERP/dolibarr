ALTER TABLE llx_kanban_rule
  ADD KEY idx_kanban_rule_entity_bucket_priority (entity, fk_bucket, priority);
