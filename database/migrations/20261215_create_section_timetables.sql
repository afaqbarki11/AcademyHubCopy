CREATE TABLE `section_timetables` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_id` int(11) NOT NULL,
  `day_of_week` tinyint(3) unsigned NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_section_timetables_section` (`section_id`),
  KEY `idx_section_timetables_slot` (`day_of_week`, `start_time`),
  CONSTRAINT `fk_section_timetables_section`
    FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_section_timetables_day`
    CHECK (`day_of_week` BETWEEN 1 AND 5),
  CONSTRAINT `chk_section_timetables_time`
    CHECK (`start_time` < `end_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
