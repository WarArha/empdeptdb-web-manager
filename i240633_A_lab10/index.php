<?php
/*
 * index.php
 * Main entry point for the Employee-Department Management System
 * Handles all CRUD operations and displays results
 */

require_once 'config.php';
require_once 'classes/database.php';
require_once 'classes/employee.php';
require_once 'classes/department.php';

// Initialize objects
$empObj  = new employee();
$deptObj = new department();
$db      = Database::getInstance();

// -------------------------------------------------------
// ACTION HANDLER — processes all POST/GET form submissions
// -------------------------------------------------------
$message = '';
$action  = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

// INSERT employee
if ($action === 'add_emp') {
    $data = [
        'empno'    => trim($_POST['empno']),
        'ename'    => trim($_POST['ename']),
        'job'      => trim($_POST['job']),
        'mgr'      => trim($_POST['mgr'])      ?: 'NULL',
        'hiredate' => trim($_POST['hiredate']) ?: 'NULL',
        'sal'      => trim($_POST['sal']),
        'comm'     => trim($_POST['comm'])     ?: 'NULL',
        'deptno'   => trim($_POST['deptno']),
    ];
    if ($empObj->add_emp($data)) {
        $message = ['type' => 'success', 'text' => 'Employee added successfully!'];
    } else {
        $message = ['type' => 'error', 'text' => 'Failed to add employee.'];
    }
}

// DELETE employee
if ($action === 'delete_emp') {
    $empno = intval($_POST['del_empno']);
    if ($empObj->delete($empno)) {
        $message = ['type' => 'success', 'text' => "Employee #$empno deleted successfully!"];
    } else {
        $message = ['type' => 'error', 'text' => 'Failed to delete employee.'];
    }
}

// UPDATE employee
if ($action === 'update_emp') {
    $empno = intval($_POST['upd_empno']);
    $data  = [
        'ename'  => "'" . trim($_POST['upd_ename'])  . "'",
        'job'    => "'" . trim($_POST['upd_job'])    . "'",
        'mgr'    => trim($_POST['upd_mgr'])   ? trim($_POST['upd_mgr'])   : 'NULL',
        'sal'    => trim($_POST['upd_sal']),
        'comm'   => trim($_POST['upd_comm'])  ? trim($_POST['upd_comm'])  : 'NULL',
        'deptno' => trim($_POST['upd_deptno']),
    ];
    if ($empObj->update($empno, $data)) {
        $message = ['type' => 'success', 'text' => "Employee #$empno updated successfully!"];
    } else {
        $message = ['type' => 'error', 'text' => 'Failed to update employee.'];
    }
}

// INSERT department
if ($action === 'add_dept') {
    $data = [
        'deptno' => trim($_POST['deptno']),
        'dname'  => trim($_POST['dname']),
        'loc'    => trim($_POST['loc']),
    ];
    if ($deptObj->add_dept($data)) {
        $message = ['type' => 'success', 'text' => 'Department added successfully!'];
    } else {
        $message = ['type' => 'error', 'text' => 'Failed to add department.'];
    }
}

// DELETE department
if ($action === 'delete_dept') {
    $deptno = intval($_POST['del_deptno']);
    if ($deptObj->delete($deptno)) {
        $message = ['type' => 'success', 'text' => "Department #$deptno deleted successfully!"];
    } else {
        $message = ['type' => 'error', 'text' => 'Failed to delete department.'];
    }
}

// UPDATE department
if ($action === 'update_dept') {
    $deptno = intval($_POST['upd_deptno']);
    $data  = [
        'dname'  => trim($_POST['upd_dname']), // No extra quotes, let the DB class handle it!
        'loc'    => trim($_POST['upd_loc'])
    ];
    if ($deptObj->update($deptno, $data)) {
        $message = ['type' => 'success', 'text' => "Department #$deptno updated successfully!"];
    } else {
        $message = ['type' => 'error', 'text' => 'Failed to update department.'];
    }
}

// -------------------------------------------------------
// DATA FETCH for display
// -------------------------------------------------------
// Search by department ID
$searchDeptResults = [];
$searchedDeptno = '';
if (isset($_GET['search_deptno']) && $_GET['search_deptno'] !== '') {
    $searchedDeptno = intval($_GET['search_deptno']);
    $searchDeptResults = $deptObj->get_dept($searchedDeptno);
}

// Fetch department to update (pre-fill form)
$updateDept = [];
if (isset($_GET['edit_deptno'])) {
    $updateDept = $deptObj->get_dept(intval($_GET['edit_deptno']));
    $updateDept = !empty($updateDept) ? $updateDept[0] : [];
}


// Search by employee ID
$searchResults = [];
$searchedEmpno = '';
if (isset($_GET['search_empno']) && $_GET['search_empno'] !== '') {
    $searchedEmpno = intval($_GET['search_empno']);
    $searchResults = $empObj->get_emp($searchedEmpno);
}

// Table viewer
$tableData   = [];
$tableNames  = $db->getTables();
$activeTable = isset($_GET['table']) ? $_GET['table'] : '';
if ($activeTable) {
    // Only allow valid table names to prevent SQL injection
    $validTables = array_column($tableNames, 'TABLE_NAME');
    if (in_array($activeTable, $validTables)) {
        $tableData = $db->fetchAll($db->executeQuery("SELECT * FROM $activeTable"));
    }
}

// Full joined view
$joinedData = [];
if (isset($_GET['show_join'])) {
    $joinedData = $empObj->get_all_with_dept();
}

// Fetch employee to update (pre-fill form)
$updateEmp = [];
if (isset($_GET['edit_empno'])) {
    $updateEmp = $empObj->get_emp(intval($_GET['edit_empno']));
    $updateEmp = !empty($updateEmp) ? $updateEmp[0] : [];
}

// All employees for main table display
$allEmployees = $empObj->get_all();

// All departments for dropdowns
$allDepts = $deptObj->get_all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EmpDeptDB Manager</title>
    <style>
        /* ===== RESET & BASE ===== */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #0f1117;
            color: #e0e0e0;
            min-height: 100vh;
        }

        /* ===== HEADER ===== */
        header {
            background: linear-gradient(135deg, #1a1d2e, #252840);
            border-bottom: 2px solid #4f6ef7;
            padding: 18px 40px;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        header h1 { font-size: 1.5rem; color: #fff; font-weight: 700; }
        header span { background: #4f6ef7; color: #fff; font-size: 0.7rem;
            padding: 3px 8px; border-radius: 12px; font-weight: 600; letter-spacing: 1px; }

        /* ===== LAYOUT ===== */
        .container { max-width: 1300px; margin: 0 auto; padding: 30px 20px; }

        /* ===== TABS ===== */
        .tabs { display: flex; gap: 4px; margin-bottom: 28px; flex-wrap: wrap; }
        .tab {
            padding: 10px 20px; border-radius: 8px 8px 0 0;
            background: #1e2130; color: #888; cursor: pointer;
            font-size: 0.875rem; font-weight: 600; border: none;
            text-decoration: none; transition: all 0.2s;
        }
        .tab:hover, .tab.active { background: #252840; color: #4f6ef7; border-bottom: 2px solid #4f6ef7; }

        /* ===== CARDS ===== */
        .card {
            background: #1a1d2e; border-radius: 12px;
            border: 1px solid #2a2d42; padding: 24px; margin-bottom: 24px;
        }
        .card h2 { font-size: 1rem; color: #8892d0; margin-bottom: 18px;
            text-transform: uppercase; letter-spacing: 1px; font-weight: 700; }

        /* ===== MESSAGE ===== */
        .msg {
            padding: 12px 18px; border-radius: 8px; margin-bottom: 20px;
            font-weight: 600; font-size: 0.9rem;
        }
        .msg.success { background: #0d2b1e; color: #4caf87; border: 1px solid #2d6b4f; }
        .msg.error   { background: #2b0d0d; color: #f07070; border: 1px solid #6b2d2d; }

        /* ===== FORMS ===== */
        .form-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 14px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group label { font-size: 0.78rem; color: #8892d0; font-weight: 600; letter-spacing: 0.5px; }
        .form-group input, .form-group select {
            background: #12141f; border: 1px solid #2a2d42; color: #e0e0e0;
            padding: 9px 12px; border-radius: 6px; font-size: 0.875rem;
            transition: border-color 0.2s;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none; border-color: #4f6ef7;
        }

        /* ===== BUTTONS ===== */
        .btn {
            padding: 9px 20px; border-radius: 6px; border: none;
            font-weight: 600; font-size: 0.875rem; cursor: pointer; transition: all 0.2s;
        }
        .btn-primary { background: #4f6ef7; color: #fff; }
        .btn-primary:hover { background: #3d5ce0; }
        .btn-danger  { background: #c0392b; color: #fff; }
        .btn-danger:hover { background: #a93226; }
        .btn-warning { background: #e67e22; color: #fff; }
        .btn-warning:hover { background: #ca6f1e; }
        .btn-success { background: #27ae60; color: #fff; }
        .btn-success:hover { background: #1e8449; }
        .btn-info    { background: #2980b9; color: #fff; }
        .btn-info:hover { background: #2471a3; }
        .btn-sm { padding: 5px 12px; font-size: 0.78rem; }

        /* ===== TABLE ===== */
        .table-wrap { overflow-x: auto; margin-top: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        thead tr { background: #252840; }
        thead th { padding: 10px 14px; text-align: left; color: #8892d0;
            font-weight: 700; font-size: 0.78rem; letter-spacing: 0.5px;
            text-transform: uppercase; white-space: nowrap; }
        tbody tr { border-bottom: 1px solid #1e2130; transition: background 0.15s; }
        tbody tr:hover { background: #1e2130; }
        tbody td { padding: 9px 14px; color: #c0c8e8; white-space: nowrap; }
        .badge-null { background: #2a2d42; color: #666; font-size: 0.72rem;
            padding: 2px 6px; border-radius: 4px; }

        /* ===== SEARCH BAR ===== */
        .search-row { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; }
        .search-row .form-group { flex: 1; min-width: 180px; }

        /* ===== SECTION ===== */
        .section { display: none; }
        .section.active { display: block; }

        /* ===== DROPDOWN ===== */
        .table-selector { display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 16px; }
        .table-selector select { min-width: 200px; }

        /* ===== STATS ===== */
        .stats { display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 24px; }
        .stat-card {
            background: #1e2130; border-radius: 10px; padding: 16px 24px;
            border: 1px solid #2a2d42; flex: 1; min-width: 150px;
        }
        .stat-card .num { font-size: 2rem; font-weight: 700; color: #4f6ef7; }
        .stat-card .lbl { font-size: 0.78rem; color: #666; margin-top: 2px; }

        /* ===== EMPTY STATE ===== */
        .empty { text-align: center; padding: 40px; color: #444; font-size: 0.9rem; }
        .empty span { font-size: 2rem; display: block; margin-bottom: 8px; }
    </style>
</head>
<body>

<header>
    <h1>⚙ EmpDeptDB Manager</h1>
    <span>SQL SERVER</span>
</header>

<div class="container">

    <?php if ($message): ?>
        <div class="msg <?= $message['type'] ?>"><?= htmlspecialchars($message['text']) ?></div>
    <?php endif; ?>

    <!-- ===== STATS ===== -->
    <div class="stats">
        <div class="stat-card">
            <div class="num"><?= count($allEmployees) ?></div>
            <div class="lbl">Total Employees</div>
        </div>
        <div class="stat-card">
            <div class="num"><?= count($allDepts) ?></div>
            <div class="lbl">Departments</div>
        </div>
        <div class="stat-card">
            <div class="num"><?= count($tableNames) ?></div>
            <div class="lbl">Tables in DB</div>
        </div>
    </div>

    <!-- ===== TABS ===== -->
    <?php
    // Determine active tab from URL
    $tab = isset($_GET['tab']) ? $_GET['tab'] : 'employees';
    if ($action === 'add_emp' || $action === 'delete_emp' || $action === 'update_emp' || isset($_GET['edit_empno'])) $tab = 'employees';
    if ($action === 'add_dept' || $action === 'delete_dept') $tab = 'departments';
    if (isset($_GET['search_empno'])) $tab = 'search';
    if (isset($_GET['show_join']))    $tab = 'join';
    if (isset($_GET['table']))        $tab = 'viewer';
    ?>
    <div class="tabs">
        <a href="?tab=employees" class="tab <?= $tab==='employees'?'active':'' ?>">👥 Employees</a>
        <a href="?tab=departments" class="tab <?= $tab==='departments'?'active':'' ?>">🏢 Departments</a>
        <a href="?tab=search" class="tab <?= $tab==='search'?'active':'' ?>">🔍 Search</a>
        <a href="?tab=join" class="tab <?= $tab==='join'?'active':'' ?>">🔗 Full DB View</a>
        <a href="?tab=viewer" class="tab <?= $tab==='viewer'?'active':'' ?>">📋 Table Viewer</a>
    </div>

    <!-- ========================================================
         TAB 1: EMPLOYEES
    ========================================================= -->
    <div class="section <?= $tab==='employees'?'active':'' ?>">

        <!-- ADD EMPLOYEE FORM -->
        <div class="card">
            <h2>➕ Add New Employee</h2>
            <form method="POST" action="?tab=employees">
                <input type="hidden" name="action" value="add_emp">
                <div class="form-grid">
                    <div class="form-group">
                        <label>EMP NO *</label>
                        <input type="number" name="empno" required placeholder="e.g. 7999">
                    </div>
                    <div class="form-group">
                        <label>NAME *</label>
                        <input type="text" name="ename" required placeholder="e.g. SMITH">
                    </div>
                    <div class="form-group">
                        <label>JOB *</label>
                        <input type="text" name="job" required placeholder="e.g. CLERK">
                    </div>
                    <div class="form-group">
                        <label>MANAGER NO</label>
                        <input type="number" name="mgr" placeholder="Leave blank if none">
                    </div>
                    <div class="form-group">
                        <label>HIRE DATE</label>
                        <input type="date" name="hiredate">
                    </div>
                    <div class="form-group">
                        <label>SALARY *</label>
                        <input type="number" step="0.01" name="sal" required placeholder="e.g. 3000">
                    </div>
                    <div class="form-group">
                        <label>COMMISSION</label>
                        <input type="number" step="0.01" name="comm" placeholder="Leave blank if none">
                    </div>
                    <div class="form-group">
                        <label>DEPARTMENT *</label>
                        <select name="deptno" required>
                            <option value="">-- Select --</option>
                            <?php foreach ($allDepts as $d): ?>
                                <option value="<?= $d['DEPTNO'] ?>"><?= htmlspecialchars($d['DEPTNO'] . ' - ' . $d['DNAME']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <br>
                <button type="submit" class="btn btn-primary">Add Employee</button>
            </form>
        </div>

        <!-- UPDATE EMPLOYEE FORM (shown when edit link is clicked) -->
        <?php if (!empty($updateEmp)): ?>
        <div class="card">
            <h2>✏️ Update Employee #<?= $updateEmp['EMPNO'] ?></h2>
            <form method="POST" action="?tab=employees">
                <input type="hidden" name="action" value="update_emp">
                <input type="hidden" name="upd_empno" value="<?= $updateEmp['EMPNO'] ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>NAME</label>
                        <input type="text" name="upd_ename" value="<?= htmlspecialchars($updateEmp['ENAME']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>JOB</label>
                        <input type="text" name="upd_job" value="<?= htmlspecialchars($updateEmp['JOB']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>MANAGER NO</label>
                        <input type="number" name="upd_mgr" value="<?= $updateEmp['MGR'] ?>">
                    </div>
                    <div class="form-group">
                        <label>SALARY</label>
                        <input type="number" step="0.01" name="upd_sal" value="<?= $updateEmp['SAL'] ?>" required>
                    </div>
                    <div class="form-group">
                        <label>COMMISSION</label>
                        <input type="number" step="0.01" name="upd_comm" value="<?= $updateEmp['COMM'] ?>">
                    </div>
                    <div class="form-group">
                        <label>DEPARTMENT</label>
                        <select name="upd_deptno" required>
                            <?php foreach ($allDepts as $d): ?>
                                <option value="<?= $d['DEPTNO'] ?>" <?= $d['DEPTNO']==$updateEmp['DEPTNO']?'selected':'' ?>>
                                    <?= htmlspecialchars($d['DEPTNO'] . ' - ' . $d['DNAME']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <br>
                <button type="submit" class="btn btn-warning">Update Employee</button>
                <a href="?tab=employees" class="btn btn-info" style="margin-left:8px; text-decoration:none;">Cancel</a>
            </form>
        </div>
        <?php endif; ?>

        <!-- EMPLOYEE TABLE -->
        <div class="card">
            <h2>All Employees</h2>
            <?php if (empty($allEmployees)): ?>
                <div class="empty"><span>📭</span>No employees found.</div>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>EmpNo</th><th>Name</th><th>Job</th><th>Mgr</th>
                            <th>HireDate</th><th>Sal</th><th>Comm</th><th>DeptNo</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($allEmployees as $emp): ?>
                        <tr>
                            <td><?= htmlspecialchars($emp['EMPNO']) ?></td>
                            <td><?= htmlspecialchars($emp['ENAME']) ?></td>
                            <td><?= htmlspecialchars($emp['JOB']) ?></td>
                            <td><?= $emp['MGR']      ? htmlspecialchars($emp['MGR'])      : '<span class="badge-null">NULL</span>' ?></td>
                            <td><?= $emp['HIREDATE'] ? htmlspecialchars(is_object($emp['HIREDATE']) ? $emp['HIREDATE']->format('Y-m-d') : $emp['HIREDATE']) : '<span class="badge-null">NULL</span>' ?></td>
                            <td><?= htmlspecialchars($emp['SAL']) ?></td>
                            <td><?= $emp['COMM']     ? htmlspecialchars($emp['COMM'])     : '<span class="badge-null">NULL</span>' ?></td>
                            <td><?= htmlspecialchars($emp['DEPTNO']) ?></td>
                            <td>
                                <a href="?tab=employees&edit_empno=<?= $emp['EMPNO'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                <!-- Delete uses a small inline form -->
                                <form method="POST" action="?tab=employees" style="display:inline" 
                                      onsubmit="return confirm('Delete employee <?= $emp['EMPNO'] ?>?')">
                                    <input type="hidden" name="action" value="delete_emp">
                                    <input type="hidden" name="del_empno" value="<?= $emp['EMPNO'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Del</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ========================================================
         TAB 2: DEPARTMENTS
    ========================================================= -->
<div class="section <?= $tab==='departments'?'active':'' ?>">

        <div class="card">
            <h2>➕ Add New Department</h2>
            <form method="POST" action="?tab=departments">
                <input type="hidden" name="action" value="add_dept">
                <div class="form-grid">
                    <div class="form-group">
                        <label>DEPT NO *</label>
                        <input type="number" name="deptno" required placeholder="e.g. 50">
                    </div>
                    <div class="form-group">
                        <label>DEPT NAME *</label>
                        <input type="text" name="dname" required placeholder="e.g. MARKETING">
                    </div>
                    <div class="form-group">
                        <label>LOCATION *</label>
                        <input type="text" name="loc" required placeholder="e.g. LONDON">
                    </div>
                </div>
                <br>
                <button type="submit" class="btn btn-primary">Add Department</button>
            </form>
        </div>

        <?php if (!empty($updateDept)): ?>
        <div class="card">
            <h2>✏️ Update Department #<?= $updateDept['DEPTNO'] ?></h2>
            <form method="POST" action="?tab=departments">
                <input type="hidden" name="action" value="update_dept">
                <input type="hidden" name="upd_deptno" value="<?= $updateDept['DEPTNO'] ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>DEPT NAME</label>
                        <input type="text" name="upd_dname" value="<?= htmlspecialchars($updateDept['DNAME']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>LOCATION</label>
                        <input type="text" name="upd_loc" value="<?= htmlspecialchars($updateDept['LOC']) ?>" required>
                    </div>
                </div>
                <br>
                <button type="submit" class="btn btn-warning">Update Department</button>
                <a href="?tab=departments" class="btn btn-info" style="margin-left:8px; text-decoration:none;">Cancel</a>
            </form>
        </div>
        <?php endif; ?>

        <div class="card">
            <h2>🏢 Existing Departments</h2>
            <?php 
            // Fetch all departments to display in this table
            $allDepts = $deptObj->get_all(); 
            if (empty($allDepts)): ?>
                <div class="empty"><span>📭</span>No departments found.</div>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Dept No</th>
                            <th>Name</th>
                            <th>Location</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allDepts as $dept): ?>
                        <tr>
                            <td><?= htmlspecialchars($dept['DEPTNO']) ?></td>
                            <td><?= htmlspecialchars($dept['DNAME']) ?></td>
                            <td><?= htmlspecialchars($dept['LOC']) ?></td>
                            
                            <td>
                                <a href="?tab=departments&edit_deptno=<?= $dept['DEPTNO'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                
                                <form method="POST" action="?tab=departments" style="display:inline"
                                      onsubmit="return confirm('Delete department <?= $dept['DEPTNO'] ?>? This may fail if employees exist in it.')">
                                    <input type="hidden" name="action" value="delete_dept">
                                    <input type="hidden" name="del_deptno" value="<?= $dept['DEPTNO'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- ========================================================
         TAB 3: SEARCH
    ========================================================= -->
    <div class="section <?= $tab==='search'?'active':'' ?>">
        <div class="card">
            <h2>🔍 Search Employee by ID</h2>
            <form method="GET" action="">
                <input type="hidden" name="tab" value="search">
                <div class="search-row">
                    <div class="form-group">
                        <label>Employee Number</label>
                        <input type="number" name="search_empno" 
                               value="<?= htmlspecialchars($searchedEmpno) ?>" 
                               placeholder="e.g. 7369" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Search</button>
                    <?php if ($searchedEmpno): ?>
                        <a href="?tab=search" class="btn btn-info">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <?php if ($searchedEmpno !== ''): ?>
        <div class="card">
            <h2>Results for Employee #<?= htmlspecialchars($searchedEmpno) ?></h2>
            <?php if (empty($searchResults)): ?>
                <div class="empty"><span>🔎</span>No employee found with ID <?= htmlspecialchars($searchedEmpno) ?>.</div>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>EmpNo</th><th>Name</th><th>Job</th><th>Mgr</th>
                            <th>HireDate</th><th>Salary</th><th>Comm</th><th>DeptNo</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($searchResults as $emp): ?>
                        <tr>
                            <td><?= htmlspecialchars($emp['EMPNO']) ?></td>
                            <td><?= htmlspecialchars($emp['ENAME']) ?></td>
                            <td><?= htmlspecialchars($emp['JOB']) ?></td>
                            <td><?= $emp['MGR']      ? htmlspecialchars($emp['MGR'])      : '<span class="badge-null">NULL</span>' ?></td>
                            <td><?= $emp['HIREDATE'] ? htmlspecialchars(is_object($emp['HIREDATE']) ? $emp['HIREDATE']->format('Y-m-d') : $emp['HIREDATE']) : '<span class="badge-null">NULL</span>' ?></td>
                            <td><?= htmlspecialchars($emp['SAL']) ?></td>
                            <td><?= $emp['COMM']     ? htmlspecialchars($emp['COMM'])     : '<span class="badge-null">NULL</span>' ?></td>
                            <td><?= htmlspecialchars($emp['DEPTNO']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>



        <div class="card">
            <h2>🏢 Search Department by ID</h2>
            <form method="GET" action="">
                <input type="hidden" name="tab" value="search">
                <div class="search-row">
                    <div class="form-group">
                        <label>Department Number</label>
                        <input type="number" name="search_deptno" 
                               value="<?= htmlspecialchars($searchedDeptno) ?>" 
                               placeholder="e.g. 10" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Search</button>
                    <?php if ($searchedDeptno): ?>
                        <a href="?tab=search" class="btn btn-info">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <?php if ($searchedDeptno !== ''): ?>
        <div class="card">
            <h2>Results for Department #<?= htmlspecialchars($searchedDeptno) ?></h2>
            <?php if (empty($searchDeptResults)): ?>
                <div class="empty"><span>🔎</span>No department found with ID <?= htmlspecialchars($searchedDeptno) ?>.</div>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>DeptNo</th><th>Name</th><th>Location</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($searchDeptResults as $dept): ?>
                        <tr>
                            <td><?= htmlspecialchars($dept['DEPTNO']) ?></td>
                            <td><?= htmlspecialchars($dept['DNAME']) ?></td>
                            <td><?= htmlspecialchars($dept['LOC']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================
         TAB 4: FULL DB VIEW (JOIN)
    ========================================================= -->
    <div class="section <?= $tab==='join'?'active':'' ?>">
        <div class="card">
            <h2>🔗 Full Database View — Employees + Departments (Joined)</h2>
            <p style="color:#666;font-size:0.85rem;margin-bottom:16px;">
                Shows all employee records joined with department information. NULL values are shown gracefully.
            </p>
            <a href="?tab=join&show_join=1" class="btn btn-success">Load Joined Data</a>
        </div>

        <?php if (isset($_GET['show_join'])): ?>
        <div class="card">
            <h2>Results — <?= count($joinedData) ?> records</h2>
            <?php if (empty($joinedData)): ?>
                <div class="empty"><span>📭</span>No data returned.</div>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>EmpNo</th><th>Name</th><th>Job</th><th>Mgr</th>
                            <th>HireDate</th><th>Salary</th><th>Comm</th>
                            <th>Dept Name</th><th>Location</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($joinedData as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['EMPNO']) ?></td>
                            <td><?= htmlspecialchars($row['ENAME']) ?></td>
                            <td><?= htmlspecialchars($row['JOB']) ?></td>
                            <td><?= $row['MGR']      === 'N/A' ? '<span class="badge-null">N/A</span>'  : htmlspecialchars($row['MGR']) ?></td>
                            <td><?= $row['HIREDATE'] === 'N/A' ? '<span class="badge-null">N/A</span>'  : htmlspecialchars($row['HIREDATE']) ?></td>
                            <td><?= htmlspecialchars($row['SAL']) ?></td>
                            <td><?= $row['COMM']     === 'N/A' ? '<span class="badge-null">N/A</span>'  : htmlspecialchars($row['COMM']) ?></td>
                            <td><?= $row['DNAME']    === 'N/A' ? '<span class="badge-null">N/A</span>'  : htmlspecialchars($row['DNAME']) ?></td>
                            <td><?= $row['LOC']      === 'N/A' ? '<span class="badge-null">N/A</span>'  : htmlspecialchars($row['LOC']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================
         TAB 5: TABLE VIEWER
    ========================================================= -->
    <div class="section <?= $tab==='viewer'?'active':'' ?>">
        <div class="card">
            <h2>📋 Table Viewer — Browse Any Table</h2>
            <form method="GET" action="">
                <input type="hidden" name="tab" value="viewer">
                <div class="table-selector">
                    <div class="form-group">
                        <label>Select a Table</label>
                        <select name="table">
                            <option value="">-- Choose Table --</option>
                            <?php foreach ($tableNames as $tbl): ?>
                                <option value="<?= htmlspecialchars($tbl['TABLE_NAME']) ?>"
                                    <?= $activeTable === $tbl['TABLE_NAME'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($tbl['TABLE_NAME']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Load Table</button>
                </div>
            </form>
        </div>

        <?php if ($activeTable && !empty($tableData)): ?>
        <div class="card">
            <h2><?= htmlspecialchars($activeTable) ?> — <?= count($tableData) ?> records</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                        <?php foreach (array_keys($tableData[0]) as $col): ?>
                            <th><?= htmlspecialchars($col) ?></th>
                        <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($tableData as $row): ?>
                        <tr>
                        <?php foreach ($row as $cell): ?>
                            <td>
                            <?php
                            // Handle DateTime objects from sqlsrv driver
                            if ($cell === null) {
                                echo '<span class="badge-null">NULL</span>';
                            } elseif (is_object($cell) && method_exists($cell, 'format')) {
                                echo htmlspecialchars($cell->format('Y-m-d'));
                            } else {
                                echo htmlspecialchars($cell);
                            }
                            ?>
                            </td>
                        <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php elseif ($activeTable && empty($tableData)): ?>
            <div class="card">
                <div class="empty"><span>📭</span>Table "<?= htmlspecialchars($activeTable) ?>" has no records.</div>
            </div>
        <?php endif; ?>
    </div>

</div><!-- /container -->

</body>
</html>