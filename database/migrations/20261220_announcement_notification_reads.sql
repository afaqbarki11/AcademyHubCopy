ALTER TABLE `announcement_reads`
  ADD COLUMN `notification_read_at` timestamp NULL DEFAULT NULL AFTER `read_at`;
