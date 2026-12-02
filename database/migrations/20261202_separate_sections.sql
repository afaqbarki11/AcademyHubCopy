CREATE TABLE `sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `class_id` int(11) NOT NULL,
  `section_name` varchar(100) NOT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sections_class_name` (`class_id`, `section_name`),
  UNIQUE KEY `uq_sections_class_id_id` (`class_id`, `id`),
  KEY `fk_sections_teacher` (`teacher_id`),
  CONSTRAINT `fk_sections_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sections_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `sections` (`class_id`, `section_name`, `teacher_id`)
SELECT
  `id`,
  COALESCE(NULLIF(TRIM(`batch_name`), ''), 'Section 1'),
  `teacher_id`
FROM `classes`;

ALTER TABLE `classes`
  MODIFY `batch_name` varchar(100) NOT NULL DEFAULT '';

ALTER TABLE `enrollments`
  ADD COLUMN `section_id` int(11) DEFAULT NULL AFTER `class_id`;

UPDATE `enrollments` AS e
INNER JOIN `sections` AS s ON s.`class_id` = e.`class_id`
SET e.`section_id` = s.`id`;

ALTER TABLE `enrollments`
  MODIFY `section_id` int(11) NOT NULL,
  DROP FOREIGN KEY `enrollments_ibfk_2`,
  ADD KEY `fk_enrollments_class_section` (`class_id`, `section_id`),
  ADD CONSTRAINT `fk_enrollments_class_section`
    FOREIGN KEY (`class_id`, `section_id`) REFERENCES `sections` (`class_id`, `id`) ON DELETE CASCADE;
