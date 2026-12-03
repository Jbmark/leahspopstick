
<?php

require_once __DIR__.'/../../config/database.php';

class ExpenseModel{

    private $pdo;

    public function __construct(){
        global $pdo;
        $this->pdo=$pdo;
    }

   
public function getAllExpenses($filters = [])
{
    $sql = "
        SELECT e.expense_id, e.expense_name, e.category, e.amount,
               e.description, e.expense_date, u.full_name
        FROM expenses e
        LEFT JOIN users u ON e.recorded_by = u.user_id
        WHERE 1 = 1
    ";

    $params = [];

    // Search expense name or description.
    if (!empty($filters['search'])) {
        $sql .= "
            AND (
                e.expense_name LIKE ?
                OR e.description LIKE ?
            )
        ";

        $search = '%' . $filters['search'] . '%';
        $params[] = $search;
        $params[] = $search;
    }

    // Filter by category.
    if (!empty($filters['category'])) {
        $sql .= " AND e.category = ?";
        $params[] = $filters['category'];
    }

    // Filter by starting date.
    if (!empty($filters['date_from'])) {
        $sql .= " AND e.expense_date >= ?";
        $params[] = $filters['date_from'];
    }

    // Filter by ending date.
    if (!empty($filters['date_to'])) {
        $sql .= " AND e.expense_date <= ?";
        $params[] = $filters['date_to'];
    }

    $sql .= " ORDER BY e.expense_date DESC";

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


    public function createExpense($name, $category, $description, $amount, $date, $user_id){
        $stmt = $this->pdo->prepare("
            INSERT INTO expenses
            (expense_name, category, description, amount, expense_date, recorded_by)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        return $stmt->execute([
            $name,
            $category,
            $description,
            $amount,
            $date,
            $user_id
        ]);
    }
}
