CREATE TABLE IF NOT EXISTS `class_material_reads` (
  `user_id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`material_id`),
  KEY `material_id` (`material_id`),
  CONSTRAINT `class_material_reads_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_material_reads_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `class_materials` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
