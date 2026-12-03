<?php

$success = $_SESSION['user_success'] ?? '';
$error = $_SESSION['user_error'] ?? '';

unset($_SESSION['user_success']);
unset($_SESSION['user_error']);

?>

<div class="page-header">
    <div>
        <h1>User Management</h1>
        <p>Manage system users and their assigned roles.</p>
    </div>

    <a href="users.php?action=create" class="btn btn-primary">
        Add User
    </a>
</div>


<?php if ($success): ?>

    <div class="alert alert-success">
        <?= htmlspecialchars($success) ?>
    </div>

<?php endif; ?>


<?php if ($error): ?>

    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>

<?php endif; ?>


<form method="GET" action="users.php" class="card" style="padding: 20px; margin-bottom: 20px;">

    <input type="hidden" name="action" value="index">

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px;">

        <div>
            <label for="search">Search User</label>
            <input
                type="text"
                id="search"
                name="search"
                placeholder="Enter name or username"
                value="<?= htmlspecialchars($filters['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                style="width: 100%; padding: 10px;"
            >
        </div>

        <div>
            <label for="role">Assigned Role</label>
            <select id="role" name="role" style="width: 100%; padding: 10px;">
                <option value="">All Roles</option>

                <?php foreach ($this->userModel->getRoles() as $role): ?>
                    <option value="<?= htmlspecialchars($role['role_name'], ENT_QUOTES, 'UTF-8'); ?>"
                        <?= ($filters['role'] ?? '') === $role['role_name'] ? 'selected' : ''; ?>>
                        <?= htmlspecialchars($role['role_name']); ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div>
            <label for="status">Account Status</label>
            <select id="status" name="status" style="width: 100%; padding: 10px;">
                <option value="">All Statuses</option>
                <option value="Active" <?= ($filters['status'] ?? '') === 'Active' ? 'selected' : ''; ?>>
                    Active
                </option>
                <option value="Inactive" <?= ($filters['status'] ?? '') === 'Inactive' ? 'selected' : ''; ?>>
                    Inactive
                </option>
            </select>
        </div>

    </div>

    <div style="display: flex; gap: 10px; margin-top: 15px;">
        <button type="submit" class="btn btn-primary">
            Apply Filters
        </button>

        <a href="users.php" class="btn btn-secondary">
            Reset
        </a>
    </div>

</form>



<div class="card">

    <div class="card-header">
        <h2>System Users</h2>
    </div>

    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($users)): ?>

                    <tr>
                        <td colspan="6" style="text-align: center;">
                            No users found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($users as $user): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($user['full_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($user['username']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($user['email'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($user['role_name']) ?>
                            </td>

                            <td>

                                <?php if ($user['status'] === 'Active'): ?>

                                    <span style="
                                        color: #2E7D32;
                                        background: #E8F5E9;
                                        padding: 4px 8px;
                                        border-radius: 4px;
                                        font-size: 12px;
                                        font-weight: 600;
                                    ">
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span style="
                                        color: #C62828;
                                        background: #FFEBEE;
                                        padding: 4px 8px;
                                        border-radius: 4px;
                                        font-size: 12px;
                                        font-weight: 600;
                                    ">
                                        Inactive
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <a
                                    href="users.php?action=edit&id=<?= $user['user_id'] ?>"
                                    class="btn btn-secondary"
                                >
                                    Edit
                                </a>

                                <?php
                                $currentUserId =
                                    $_SESSION['user']['user_id'] ?? 0;
                                ?>

                                <?php if ($user['user_id'] != $currentUserId): ?>

                                    <?php if ($user['status'] === 'Active'): ?>

                                        <a
                                            href="users.php?action=toggle_status&id=<?= $user['user_id'] ?>"
                                            class="btn btn-danger"
                                            onclick="return confirm('Deactivate this user?');"
                                        >
                                            Deactivate
                                        </a>

                                    <?php else: ?>

                                        <a
                                            href="users.php?action=toggle_status&id=<?= $user['user_id'] ?>"
                                            class="btn btn-success"
                                            onclick="return confirm('Activate this user?');"
                                        >
                                            Activate
                                        </a>

                                    <?php endif; ?>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>