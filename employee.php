<?php
session_start();

include 'db_connect.php';

function success($message)
{
    $_SESSION['success'] = $message;
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
function error($message)
{
    $_SESSION['error'] = $message;
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

if (isset($_POST['add'])) {
    $lname = $_POST['lname'];
    $fname = $_POST['fname'];
    $rph = (int) $_POST['RPH'];
    $depcode = !empty($_POST['depcode']) ? $_POST['depcode'] : NULL;

    $stmt = mysqli_prepare($conn, "INSERT INTO employees (empLName, empFName, empRPH, depCode) VALUES(?,?,?,?)");
    mysqli_stmt_bind_param($stmt, "ssii", $lname, $fname, $rph, $depcode);
    if (mysqli_stmt_execute($stmt)) {
        success("ADDED EMPLOYEE");
    } else {
        error("ERROR ADDING EMPLOYEE");
    }
    ;

}
function get_employees($conn, $search = '')
{
    $sql = "SELECT empID, depCode, empLName, empFName, empRPH FROM employees WHERE isDeleted = 0";
    $params = [];
    $types = '';

    if (!empty($search)) {
        $sql .= " AND (empID LIKE ? OR empLName LIKE?)";
        $params = ["%$search%", "%$search%"];
        $types = "ss";
    }
    $stmt = mysqli_prepare($conn, $sql);

    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $employees = mysqli_fetch_all($result, MYSQLI_ASSOC);

    return $employees;
}
$search = $_GET['search'] ?? '';
$employees = get_employees($conn, $search);

if (isset($_GET['delete_id'])) {
    $deleteid = (int) $_GET['delete_id'];
    $stmt = mysqli_prepare($conn, "UPDATE employees set isDeleted = 1  WHERE empID = ?");
    mysqli_stmt_bind_param($stmt, "i", $deleteid);

    if (mysqli_execute($stmt)) {
        success("Deleted Successfuly");
    } else {
        error("Deletion error" . mysqli_error($conn));
    }
}

if (isset($_GET['edit_id'])) {
    $editid = (int) $_GET['edit_id'];
    $stmt = mysqli_prepare($conn, "SELECT empID, depCode, empFName, empLName, empRPH FROM employees WHERE empID = ?");
    mysqli_stmt_bind_param($stmt, 'i', $editid);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $isEditing = mysqli_fetch_assoc($result);
}

if (isset($_POST['update'])) {
    $newempID = (int) $_POST['empID'];
    $newLname = $_POST['lname'];
    $newFname = $_POST['fname'];
    $newrph = (int) $_POST['RPH'];
    $depcode = !empty($_POST['depcode']) ? $_POST['depcode'] : NULL;

    $stmt = mysqli_prepare($conn, "UPDATE employees set empLName = ?, depCode = ?, empFName = ? , empRPH = ? WHERE empID = ?");
    mysqli_stmt_bind_param($stmt, "sisii", $newLname, $depcode, $newFname, $newrph, $newempID);
    if (mysqli_stmt_execute($stmt)) {
        success("UPDATED EMPLOYEE");
    } else {
        error("ERROR UPDATING EMPLOYEE");
    }
    ;
}

function get_department_codes($conn)
{
    $stmt = mysqli_prepare($conn, "SELECT depCode, depName FROM department WHERE isDeleted = 0");
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $depCodes = mysqli_fetch_all($result, MYSQLI_ASSOC);

    return $depCodes;

}
$depCodes = get_department_codes($conn);
?>
<title>EMPLOYEE</title>
<link rel="stylesheet" href="./styles.css">

<body>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="success">
            <?= htmlspecialchars($_SESSION['success']);
            unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>


    <?php if (isset($_SESSION['error'])): ?>
        <div class="error">
            <?= htmlspecialchars($_SESSION['error']);
            unset($_SESSION['error']);
            ?>
        </div>
    <?php endif; ?>

    <h1>Add Department</h1>
    <form action="" method="POST">

        <input type="hidden" name="empID" value="<?= htmlspecialchars($isEditing['empID'] ?? '') ?>">

        <input name="lname" type="text" placeholder="lname"
            value="<?= htmlspecialchars($isEditing['empLName'] ?? '') ?>">

        <select name="depcode" id="selection">
            <?php foreach ($depCodes as $codes): ?>
                <option value="<?= htmlspecialchars($codes['depCode']) ?>" 
                <?php
                   if (isset($isEditing) && $isEditing['depCode'] == $codes['depCode']) {
                       echo 'selected';
                   }
                   ?>>
                    <?= $codes['depName'] ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input name="fname" type="text" placeholder="fname"
            value="<?= htmlspecialchars($isEditing['empFName'] ?? '') ?>">

        <input name="RPH" type="number" placeholder="rph" 
            value="<?= htmlspecialchars($isEditing['empRPH'] ?? '') ?>">

        <?php if (isset($isEditing)): ?>
            <button name="update" type="submit">Update</button>
            <a href="<?= $_SERVER['PHP_SELF'] ?>">Cancel</a>

        <?php else: ?>
            <button name="add" type="submit">Add</button>

        <?php endif; ?>
    </form>

    <form action="" method="GET">
        <input name="search" type="text" placeholder="search">

        <button type="submit">Search</button>
        <a href="<?= $_SERVER['PHP_SELF'] ?>">Clear</a>

    </form>
    <div class="table">

        <?php if ($employees): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>CODE</th>
                        <th>LNAME</th>
                        <th>FNAME</th>
                        <th>RPH</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $employee): ?>
                        <tr>
                            <td><?= htmlspecialchars($employee['empID']) ?></td>
                            <td><?= htmlspecialchars($employee['depCode']) ?></td>
                            <td><?= htmlspecialchars($employee['empLName']) ?></td>
                            <td><?= htmlspecialchars($employee['empFName']) ?></td>
                            <td><?= htmlspecialchars($employee['empRPH']) ?></td>
                            <td>
                                <a href="?edit_id=<?= $employee['empID'] ?>">Edit</a>
                                <a href="?delete_id=<?= $employee['empID'] ?>
                                " onclick="return confirm('SURE?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>no employee found</p>
        <?php endif; ?>
    </div>
    <div>
        <a href="./dashboard.php">Back to December</a>
    </div>
</body>