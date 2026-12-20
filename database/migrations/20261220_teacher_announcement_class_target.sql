ALTER TABLE `announcements`
  ADD COLUMN `target_class_id` int(11) DEFAULT NULL AFTER `target_role`,
  ADD KEY `target_class_id` (`target_class_id`);
