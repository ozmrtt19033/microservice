
---

## ⚙️ Servis Detayları

### 🧩 **API Gateway**
- Tüm gelen isteklerin geçtiği ana giriş noktasıdır.
- Reverse proxy görevi görür ve uygun mikroservise yönlendirme yapar.
- Temel görevleri:
    - JWT kimlik doğrulama
    - Rate limiting
    - Servis keşfi (service discovery)
    - CORS ve güvenlik yönetimi

### 📦 **Order Service**
- Siparişlerin oluşturulması, takibi ve yönetiminden sorumludur.
- Sipariş oluştururken `inventory-service` ile iletişime geçip stok doğrulaması yapar.
- Başarılı siparişlerde `notification-service` üzerinden bildirim gönderir.

### 🏬 **Inventory Service**
- Ürün stoklarını yönetir.
- Sipariş geldiğinde stok miktarını kontrol eder, yeterli stok varsa rezervasyon yapar.
- Sipariş iptali durumunda stok geri eklenir.

### 🔔 **Notification Service**
- Kullanıcılara e-posta, SMS veya push bildirimleri gönderir.
- Örnek: “Siparişiniz başarıyla oluşturuldu.”
- Diğer servislerden gelen event’leri dinleyerek tetiklenir.

---

## 🧰 Kullanılan Teknolojiler

| Bileşen | Teknoloji |
|----------|------------|
| Backend | Node.js / Express |
| API Gateway | Express Gateway veya NGINX |
| Veritabanı | MongoDB / PostgreSQL (isteğe bağlı) |
| Mesajlaşma | RabbitMQ / Kafka |
| Authentication | JWT |
| Container | Docker & Docker Compose |
| Test | Jest / Mocha |
| Diğer | REST API, Environment Variables (.env) |

---

## 🚀 Kurulum

### 1️⃣ Gereksinimler
- [Node.js 18+](https://nodejs.org/)
- [Docker](https://www.docker.com/)
- [MongoDB](https://www.mongodb.com/) veya uygun veritabanı

### 2️⃣ Projeyi Klonla
```bash
git clone https://github.com/kullanici/ecommerce-microservices.git
cd ecommerce-microservices
