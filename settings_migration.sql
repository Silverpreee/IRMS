-- ============================================================
-- IRMS Estancia — Settings feature migration
-- Adds `list_options`, the table behind the new Settings page.
-- Run this against the existing irms_estancia database.
-- ============================================================

CREATE TABLE `list_options` (
  `id` int(11) NOT NULL,
  `category` varchar(50) NOT NULL,
  `value` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Seed data — one starter option per manageable list.
-- Add real driver names (and, if you use them later, vehicle types /
-- responders) from the Settings page in the app.
--
INSERT INTO `list_options` (`id`, `category`, `value`, `sort_order`) VALUES
(1, 'driver', 'N/A', 0);

ALTER TABLE `list_options`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_category_value` (`category`,`value`),
  ADD KEY `idx_category` (`category`);

ALTER TABLE `list_options`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
