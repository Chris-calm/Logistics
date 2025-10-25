-- Create trip_automation_rules table
CREATE TABLE IF NOT EXISTS `trip_automation_rules` (
  `rule_id` int(11) NOT NULL AUTO_INCREMENT,
  `rule_name` varchar(255) NOT NULL,
  `route` varchar(255) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `frequency` enum('daily','weekly','monthly') NOT NULL DEFAULT 'daily',
  `start_time` time NOT NULL,
  `days_of_week` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`rule_id`),
  KEY `driver_id` (`driver_id`),
  KEY `vehicle_id` (`vehicle_id`),
  CONSTRAINT `trip_automation_rules_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`) ON DELETE SET NULL,
  CONSTRAINT `trip_automation_rules_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert sample data (optional)
INSERT INTO `trip_automation_rules` (`rule_name`, `route`, `driver_id`, `vehicle_id`, `frequency`, `start_time`, `days_of_week`, `status`) VALUES
('Daily Manila-Batangas Route', 'Manila to Batangas', 1, 1, 'daily', '08:00:00', NULL, 'active'),
('Weekly Cebu Delivery', 'Manila to Cebu', 1, 2, 'weekly', '06:00:00', 'Monday,Wednesday,Friday', 'active');
