<?php

require_once __DIR__.'/../models/ExpenseModel.php';

class ExpenseController{

    private $expenseModel;

    public function __construct(){
        $this->expenseModel = new ExpenseModel();
    }

    private function guard(){
        $role = $_SESSION['user']['role_name'] ?? '';
        if(!in_array($role, ['Owner', 'Bookkeeper'])){
            die("Access Denied.");
        }
    }

   
public function index(){
    $this->guard();

    $filters = [
        'search' => trim($_GET['search'] ?? ''),
        'category' => trim($_GET['category'] ?? ''),
        'date_from' => $_GET['date_from'] ?? '',
        'date_to' => $_GET['date_to'] ?? ''
    ];

    // Validate date format.
    foreach (['date_from', 'date_to'] as $dateField) {
        if (
            $filters[$dateField] !== '' &&
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters[$dateField])
        ) {
            $filters[$dateField] = '';
        }
    }

    // Prevent an invalid date range.
    if (
        $filters['date_from'] !== '' &&
        $filters['date_to'] !== '' &&
        $filters['date_from'] > $filters['date_to']
    ) {
        $filters['date_from'] = '';
        $filters['date_to'] = '';
    }

    $expenses = $this->expenseModel->getAllExpenses($filters);

    include 'app/views/expenses/index.php';
}


    public function create(){
        $this->guard();

        if($_SERVER['REQUEST_METHOD'] == "POST"){
            try {
                $this->expenseModel->createExpense(
                    $_POST['expense_name'],
                    $_POST['category'],
                    $_POST['description'],
                    $_POST['amount'],
                    $_POST['expense_date'],
                    $_SESSION['user']['user_id'] ?? 1
                );
                header("Location: expenses.php");
                exit;
            } catch (Exception $e) {
                $_SESSION['expense_error'] = $e->getMessage();
            }
        }

        include 'app/views/expenses/create.php';
    }
}
