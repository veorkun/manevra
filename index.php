<?php
// Veritabanı dosyası
$db_file = 'crm.db';

// Veritabanı bağlantısını oluştur
try {
    $pdo = new PDO('sqlite:' . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Veritabanı bağlantısı kurulamadı: " . $e->getMessage());
}

// Tabloları oluştur
$pdo->exec("CREATE TABLE IF NOT EXISTS customers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    phone TEXT,
    email TEXT
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS properties (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    address TEXT NOT NULL,
    price REAL,
    description TEXT
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER,
    property_id INTEGER,
    appointment_date TEXT NOT NULL,
    notes TEXT,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (property_id) REFERENCES properties(id)
)");

// API Mantığı
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? '';

    if ($action === 'add_customer') {
        $stmt = $pdo->prepare("INSERT INTO customers (name, phone, email) VALUES (?, ?, ?)");
        $stmt->execute([$data['name'], $data['phone'], $data['email']]);
        echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId()]);
    } elseif ($action === 'add_property') {
        $stmt = $pdo->prepare("INSERT INTO properties (address, price, description) VALUES (?, ?, ?)");
        $stmt->execute([$data['address'], $data['price'], $data['description']]);
        echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId()]);
    } elseif ($action === 'add_appointment') {
        $stmt = $pdo->prepare("INSERT INTO appointments (customer_id, property_id, appointment_date, notes) VALUES (?, ?, ?, ?)");
        $stmt->execute([$data['customer_id'], $data['property_id'], $data['appointment_date'], $data['notes']]);
        echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId()]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Geçersiz eylem']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['fetch'])) {
    header('Content-Type: application/json');
    $fetch = $_GET['fetch'];

    if ($fetch === 'customers') {
        $stmt = $pdo->query("SELECT * FROM customers");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } elseif ($fetch === 'properties') {
        $stmt = $pdo->query("SELECT * FROM properties");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } elseif ($fetch === 'appointments') {
        $stmt = $pdo->query("SELECT a.*, c.name as customer_name, p.address as property_address FROM appointments a JOIN customers c ON a.customer_id = c.id JOIN properties p ON a.property_id = p.id");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } else {
        echo json_encode([]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emlak CRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h1 class="mt-5">Emlak CRM</h1>

        <!-- Müşteriler Bölümü -->
        <div class="mt-5">
            <h2>Müşteriler</h2>
            <form id="add-customer-form" class="mb-3">
                <div class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="name" placeholder="Adı Soyadı" required>
                    </div>
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="phone" placeholder="Telefon">
                    </div>
                    <div class="col-md-4">
                        <input type="email" class="form-control" name="email" placeholder="E-posta">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-2">Müşteri Ekle</button>
            </form>
            <ul id="customer-list" class="list-group"></ul>
        </div>

        <!-- Emlak Bölümü -->
        <div class="mt-5">
            <h2>Emlak Portföyü</h2>
            <form id="add-property-form" class="mb-3">
                <div class="row g-3">
                    <div class="col-md-6">
                        <input type="text" class="form-control" name="address" placeholder="Adres" required>
                    </div>
                    <div class="col-md-3">
                        <input type="number" class="form-control" name="price" placeholder="Fiyat">
                    </div>
                    <div class="col-md-3">
                        <input type="text" class="form-control" name="description" placeholder="Açıklama">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-2">Emlak Ekle</button>
            </form>
            <ul id="property-list" class="list-group"></ul>
        </div>

        <!-- Randevular Bölümü -->
        <div class="mt-5">
            <h2>Randevular</h2>
            <form id="add-appointment-form" class="mb-3">
                <div class="row g-3">
                    <div class="col-md-3">
                        <select name="customer_id" class="form-select" required></select>
                    </div>
                    <div class="col-md-3">
                        <select name="property_id" class="form-select" required></select>
                    </div>
                    <div class="col-md-3">
                        <input type="datetime-local" class="form-control" name="appointment_date" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" class="form-control" name="notes" placeholder="Notlar">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-2">Randevu Ekle</button>
            </form>
            <ul id="appointment-list" class="list-group"></ul>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const customerForm = document.getElementById('add-customer-form');
            const propertyForm = document.getElementById('add-property-form');
            const appointmentForm = document.getElementById('add-appointment-form');

            const customerList = document.getElementById('customer-list');
            const propertyList = document.getElementById('property-list');
            const appointmentList = document.getElementById('appointment-list');

            const customerSelect = appointmentForm.querySelector('select[name="customer_id"]');
            const propertySelect = appointmentForm.querySelector('select[name="property_id"]');

            // Veri Çekme Fonksiyonları
            async function fetchData(type) {
                const response = await fetch(`?fetch=${type}`);
                return await response.json();
            }

            // Listeleri Doldurma Fonksiyonları
            function populateCustomers(customers) {
                customerList.innerHTML = '';
                customerSelect.innerHTML = '<option value="">Müşteri Seçin</option>';
                customers.forEach(c => {
                    const li = document.createElement('li');
                    li.className = 'list-group-item';
                    li.textContent = `${c.name} - ${c.phone} - ${c.email}`;
                    customerList.appendChild(li);

                    const option = document.createElement('option');
                    option.value = c.id;
                    option.textContent = c.name;
                    customerSelect.appendChild(option);
                });
            }

            function populateProperties(properties) {
                propertyList.innerHTML = '';
                propertySelect.innerHTML = '<option value="">Emlak Seçin</option>';
                properties.forEach(p => {
                    const li = document.createElement('li');
                    li.className = 'list-group-item';
                    li.textContent = `${p.address} - ${p.price} TL - ${p.description}`;
                    propertyList.appendChild(li);

                    const option = document.createElement('option');
                    option.value = p.id;
                    option.textContent = p.address;
                    propertySelect.appendChild(option);
                });
            }

            function populateAppointments(appointments) {
                appointmentList.innerHTML = '';
                appointments.forEach(a => {
                    const li = document.createElement('li');
                    li.className = 'list-group-item';
                    li.textContent = `Müşteri: ${a.customer_name}, Emlak: ${a.property_address}, Tarih: ${a.appointment_date}, Notlar: ${a.notes}`;
                    appointmentList.appendChild(li);
                });
            }

            // Başlangıç Verilerini Yükle
            async function loadInitialData() {
                const [customers, properties, appointments] = await Promise.all([
                    fetchData('customers'),
                    fetchData('properties'),
                    fetchData('appointments')
                ]);
                populateCustomers(customers);
                populateProperties(properties);
                populateAppointments(appointments);
            }

            // Form Gönderme İşlemleri
            async function handleFormSubmit(url, body) {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body)
                });
                return await response.json();
            }

            customerForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(customerForm);
                const data = {
                    action: 'add_customer',
                    name: formData.get('name'),
                    phone: formData.get('phone'),
                    email: formData.get('email')
                };
                const result = await handleFormSubmit('', data);
                if (result.status === 'success') {
                    customerForm.reset();
                    loadInitialData();
                }
            });

            propertyForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(propertyForm);
                const data = {
                    action: 'add_property',
                    address: formData.get('address'),
                    price: formData.get('price'),
                    description: formData.get('description')
                };
                const result = await handleFormSubmit('', data);
                if (result.status === 'success') {
                    propertyForm.reset();
                    loadInitialData();
                }
            });

            appointmentForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(appointmentForm);
                const data = {
                    action: 'add_appointment',
                    customer_id: formData.get('customer_id'),
                    property_id: formData.get('property_id'),
                    appointment_date: formData.get('appointment_date'),
                    notes: formData.get('notes')
                };
                const result = await handleFormSubmit('', data);
                if (result.status === 'success') {
                    appointmentForm.reset();
                    loadInitialData();
                }
            });

            loadInitialData();
        });
    </script>
</body>
</html>
