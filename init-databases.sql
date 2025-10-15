-- API Gateway veritabanı
CREATE DATABASE IF NOT EXISTS api_gateway_db;

-- Order Service veritabanı
CREATE DATABASE IF NOT EXISTS order_service_db;

-- Inventory Service veritabanı
CREATE DATABASE IF NOT EXISTS inventory_service_db;

-- Notification Service veritabanı
CREATE DATABASE IF NOT EXISTS notification_service_db;

-- Kullanıcı yetkileri
GRANT ALL PRIVILEGES ON api_gateway_db.* TO 'root'@'%';
GRANT ALL PRIVILEGES ON order_service_db.* TO 'root'@'%';
GRANT ALL PRIVILEGES ON inventory_service_db.* TO 'root'@'%';
GRANT ALL PRIVILEGES ON notification_service_db.* TO 'root'@'%';

FLUSH PRIVILEGES;