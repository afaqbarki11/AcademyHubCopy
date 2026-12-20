ALTER TABLE `announcements`
  ADD COLUMN `teacher_deleted_at` timestamp NULL DEFAULT NULL AFTER `target_role`;
