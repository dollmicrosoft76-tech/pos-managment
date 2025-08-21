<?php
function formatPrice($amount) {
    return number_format($amount, 0, ',', ' ') . ' FCFA';
}

function formatDate($dateString) {
    $date = new DateTime($dateString);
    return $date->format('d/m/Y H:i');
}

function generateBarcode($code) {
    return "https://barcode.tec-it.com/barcode.ashx?data=$code&code=Code128&dpi=96";
}

function getCurrentUser() {
    return $_SESSION['user'] ?? null;
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function calculateMonthlyExpenses($conn) {
    $currentMonth = date('m');
    $currentYear = date('Y');

    $query = "SELECT SUM(amount) as total FROM expenses WHERE MONTH(expense_date) = :month AND YEAR(expense_date) = :year";
    $stmt = $conn->prepare($query);
    $stmt->execute([':month' => $currentMonth, ':year' => $currentYear]);

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'] ? (float)$result['total'] : 0;
}
?>