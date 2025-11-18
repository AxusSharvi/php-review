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
        $name = $_POST['name'];
        $head = $_POST['head'];
        $tele = $_POST['tele'];

        $stmt = mysqli_prepare($conn, "INSERT INTO department (depName, depHead, depTelNo) VALUES(?,?,?)");
        mysqli_stmt_bind_param($stmt, "sss", $name, $head, $tele);
        if (mysqli_stmt_execute($stmt)) {
            success("ADDED DEPARTMENT");
        } else {
            error("ERROR ADDING DEPARTMENT");
        };

    }
    function get_departments($conn, $search = '')
    {
        $sql = "SELECT depCode, depName, depHead, depTelNo FROM department WHERE isDeleted = 0";
        $params = [];
        $types = '';

        if (!empty($search)) {
            $sql .= " AND (depCode LIKE ? OR depName LIKE?)";
            $params = ["%$search%", "%$search%"];
            $types = "ss";
        }
        $stmt = mysqli_prepare($conn, $sql);

        if (!empty($params)) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $departments = mysqli_fetch_all($result, MYSQLI_ASSOC);

        return $departments;
    }
    $search = $_GET['search'] ?? '';
    $departments = get_departments($conn, $search);

    if(isset($_GET['delete_id'])){
        $deleteid = (int) $_GET['delete_id'];
        $stmt = mysqli_prepare($conn, "UPDATE department set isDeleted = 1  WHERE depCode = ?");
        mysqli_stmt_bind_param($stmt, "i", $deleteid);

        if(mysqli_execute($stmt)){
            success("Deleted Successfuly");
        }else{
            error("Deletion error". mysqli_error($conn));
        }
    }

    if(isset($_GET['edit_id'])){
        $editid = (int) $_GET['edit_id'];
        $stmt = mysqli_prepare($conn, "SELECT depCode, depName, depHead, depTelNo FROM department WHERE depcode = ?");
        mysqli_stmt_bind_param($stmt, 'i', $editid);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $isEditing = mysqli_fetch_assoc($result);
    }

    if(isset($_POST['update'])){
        $newCode = (int) $_POST['depCode'];
        $newName = $_POST['name'];
        $newHead = $_POST['head'];
        $newTele = $_POST['tele'];
        
        $stmt = mysqli_prepare($conn, "UPDATE department set depName = ?, depHead = ? , depTelno = ? WHERE depCode = ?");
        mysqli_stmt_bind_param($stmt, "sssi", $newName, $newHead, $newTele, $newCode);
        if (mysqli_stmt_execute($stmt)) {
            success("UPDATED DEPARTMENT");
        } else {
            error("ERROR UPDATING DEPARTMENT");
        };
    }
    ?>

    <title>DEPARTMENT</title>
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
            <input type="hidden" name="depCode" value="<?= $isEditing['depCode'] ?>" >

            <input name="name" type="text" placeholder="Name" value="<?= htmlspecialchars($isEditing['depName'] ?? '') ?>">
            <input name="head" type="text" placeholder="Head" value="<?= htmlspecialchars($isEditing['depHead'] ?? '') ?>">
            <input name="tele" type="text" placeholder="Tel. No" value="<?= htmlspecialchars($isEditing['depTelNo'] ?? '') ?>">

            <?php if(isset($isEditing)): ?>
                <button name="update" type="submit">Update</button>
                <a href="<?= $_SERVER['PHP_SELF'] ?>">Cancel</a>

            <?php else: ?>
                <button name="add" type="submit">Add</button>
            <?php endif; ?>
        </form>

        <form action="" method="GET">
            <input name="search" type="text" placeholder="search">

            <button type="submit">Search</button>
        </form>
        <div class="table">

            <?php if ($departments): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Head</th>
                            <th>Tel. No</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($departments as $department): ?>
                        <tr>
                            <td><?= htmlspecialchars($department['depCode']) ?></td>
                            <td><?= htmlspecialchars($department['depName']) ?></td>
                            <td><?= htmlspecialchars($department['depHead']) ?></td>
                            <td><?= htmlspecialchars($department['depTelNo']) ?></td>
                            <td>
                                <a href="?edit_id=<?= $department['depCode'] ?>">Edit</a>
                                <a href="?delete_id=<?= $department['depCode']?>
                                " onclick="return confirm('SURE?')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>no deparatment found</p>
            <?php endif; ?>
        </div>
        <div>
            <a href="./dashboard.php">Back to December</a>
        </div>
    </body>