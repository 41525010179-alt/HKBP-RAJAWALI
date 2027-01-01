CREATE DATABASE IF NOT EXISTS hkbp_rajawali CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hkbp_rajawali;
CREATE TABLE IF NOT EXISTS admins (
 id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(80) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS services (
 id INT AUTO_INCREMENT PRIMARY KEY, service_date DATE NOT NULL, service_time ENUM('Pagi','Siang','Sore') NOT NULL,
 start_time TIME NULL, title VARCHAR(180) NOT NULL DEFAULT 'Tata Ibadah Minggu', theme VARCHAR(255) NULL,
 bible_reading VARCHAR(255) NULL, preacher VARCHAR(180) NULL, published TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(service_date, published)
);
CREATE TABLE IF NOT EXISTS liturgy_items (
 id INT AUTO_INCREMENT PRIMARY KEY, service_id INT NOT NULL, sort_order INT NOT NULL DEFAULT 1,
 section_title VARCHAR(180) NOT NULL, content TEXT NULL, song_title VARCHAR(180) NULL, song_number VARCHAR(40) NULL,
 response_text TEXT NULL, bible_reference VARCHAR(180) NULL,
 CONSTRAINT fk_liturgy_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS articles (
 id INT AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(255) NOT NULL,
 category VARCHAR(100) NOT NULL DEFAULT 'Renungan',
 author VARCHAR(150) NOT NULL DEFAULT 'HKBP Rajawali',
 summary TEXT NULL,
 content MEDIUMTEXT NOT NULL,
 image VARCHAR(255) NULL,
 published_at DATE NOT NULL,
 is_published TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_articles_pub (published_at, is_published)
);
-- Akun admin dibuat melalui admin/create_admin.php lalu file itu segera dihapus.
INSERT INTO services (service_date, service_time, start_time, title, theme, bible_reading, preacher, published)
SELECT '2026-10-11','Pagi','07:00:00','Tata Ibadah Minggu Pagi','Contoh tema ibadah','Mazmur 23','Pendeta / Pengkhotbah',1
WHERE NOT EXISTS (SELECT 1 FROM services WHERE service_date='2026-10-11' AND service_time='Pagi');
INSERT INTO liturgy_items (service_id, sort_order, section_title, content, song_title, song_number, response_text, bible_reference)
SELECT s.id, 1, 'Saat Teduh', 'Jemaat mengambil waktu untuk berdoa dalam hati dan mempersiapkan diri beribadah.', NULL, NULL, NULL, NULL FROM services s WHERE s.service_date='2026-10-11' AND s.service_time='Pagi' AND NOT EXISTS (SELECT 1 FROM liturgy_items li WHERE li.service_id=s.id);
INSERT INTO liturgy_items (service_id, sort_order, section_title, content, song_title, song_number, response_text, bible_reference)
SELECT s.id, 2, 'Nyanyian Pembukaan', 'Nyanyikan lagu pembukaan sesuai ketetapan gereja.', 'Isi judul lagu resmi', 'Isi nomor', NULL, NULL FROM services s WHERE s.service_date='2026-10-11' AND s.service_time='Pagi' AND NOT EXISTS (SELECT 1 FROM liturgy_items li WHERE li.service_id=s.id AND li.sort_order=2);
INSERT INTO liturgy_items (service_id, sort_order, section_title, content, song_title, song_number, response_text, bible_reference)
SELECT s.id, 3, 'Votum dan Salam', 'Pelayan menyampaikan votum dan salam sesuai tata ibadah HKBP yang berlaku.', NULL, NULL, 'Jemaat menjawab sesuai liturgi resmi.', NULL FROM services s WHERE s.service_date='2026-10-11' AND s.service_time='Pagi' AND NOT EXISTS (SELECT 1 FROM liturgy_items li WHERE li.service_id=s.id AND li.sort_order=3);
