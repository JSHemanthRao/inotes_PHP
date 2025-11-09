<?php
// ==== DB CONNECT ====
$server = "localhost";
$username = "root";
$password = "";
$db_name = "inotes";
$connect = mysqli_connect($server, $username, $password, $db_name);

// ==== BASIC FLASH MESSAGE ====
$flash = "";

// ==== HANDLE CREATE ====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if ($title !== "" && $description !== "") {
        $title = mysqli_real_escape_string($connect, $title);
        $description = mysqli_real_escape_string($connect, $description);
        $sql = "INSERT INTO `notes` (`title`, `description`) VALUES ('$title','$description')";
        if (mysqli_query($connect, $sql)) {
            $flash = "Note added successfully.";
        } else {
            $flash = "Error adding note.";
        }
    } else {
        $flash = "Both Title and Description are required.";
    }
}

// ==== HANDLE UPDATE ====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $id = intval($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if ($id > 0 && $title !== "" && $description !== "") {
        $title = mysqli_real_escape_string($connect, $title);
        $description = mysqli_real_escape_string($connect, $description);
        $sql = "UPDATE `notes` SET `title`='$title', `description`='$description' WHERE `sno`=$id";
        if (mysqli_query($connect, $sql)) {
            $flash = "Note updated successfully.";
        } else {
            $flash = "Error updating note.";
        }
    } else {
        $flash = "Both Title and Description are required.";
    }
}

// ==== HANDLE DELETE ====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $sql = "DELETE FROM `notes` WHERE `sno`=$id";
        if (mysqli_query($connect, $sql)) {
            $flash = "Note deleted.";
        } else {
            $flash = "Error deleting note.";
        }
    }
}

// ==== EDIT MODE (LOAD DATA) ====
$editNote = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    if ($editId > 0) {
        $res = mysqli_query($connect, "SELECT * FROM `notes` WHERE `sno`=$editId");
        if ($res && mysqli_num_rows($res) === 1) {
            $editNote = mysqli_fetch_assoc($res);
        }
    }
}

// ==== PAGINATION ====
$perPage = 10; // as requested
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// Count total rows
$countRes = mysqli_query($connect, "SELECT COUNT(*) AS cnt FROM `notes`");
$totalRows = 0;
if ($countRes) {
    $row = mysqli_fetch_assoc($countRes);
    $totalRows = intval($row['cnt']);
}
$totalPages = max(1, ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

// Fetch page rows
$listSql = "SELECT * FROM `notes` ORDER BY `sno` DESC LIMIT $offset, $perPage";
$reslt = mysqli_query($connect, $listSql);
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/css/bootstrap.min.css"
          integrity="sha384-Vkoo8x4CGsO3+Hhxv8T/Q5PaXtkKtu6ug5TOeNV6gBiFeWPGFN9MuhOf23Q9Ifjh"
          crossorigin="anonymous">
    <title>PHP CRUD</title>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <a class="navbar-brand" href="index.php">iNOTES</a>
    <button class="navbar-toggler" type="button" data-toggle="collapse"
            data-target="#navbarSupportedContent"
            aria-controls="navbarSupportedContent" aria-expanded="false"
            aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>
</nav>

<!-- FLASH -->
<?php if ($flash): ?>
<div class="container" style="max-width:700px; margin:auto;">
    <div class="alert alert-info mt-3 mb-0 py-2" role="alert">
        <?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?>
    </div>
</div>
<?php endif; ?>

<!-- FORM (Add or Edit) -->
<div class="continare mx-auto mt-3 mb-4" style="max-width:700px;">
    <h3><?php echo $editNote ? "Edit note #".$editNote['sno'] : "Add a note"; ?></h3>

    <?php if ($editNote): ?>
        <form action="index.php<?php echo $page ? '?page='.$page : ''; ?>" method="post">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?php echo intval($editNote['sno']); ?>">
            <div class="form-group">
                <label for="title">Note Title</label>
                <input type="text" class="form-control" id="title" name="title" required
                       value="<?php echo htmlspecialchars($editNote['title'], ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-group">
                <label for="description">Note Description</label>
                <textarea class="form-control" id="description" name="description" rows="3" required><?php
                    echo htmlspecialchars($editNote['description'], ENT_QUOTES, 'UTF-8');
                ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Update Note</button>
            <a href="index.php<?php echo $page ? '?page='.$page : ''; ?>" class="btn btn-secondary">Cancel</a>
        </form>
    <?php else: ?>
        <form action="index.php<?php echo $page ? '?page='.$page : ''; ?>" method="post">
            <input type="hidden" name="action" value="create">
            <div class="form-group">
                <label for="title">Note Title</label>
                <input type="text" class="form-control" id="title" name="title" required>
            </div>
            <div class="form-group">
                <label for="description">Note Description</label>
                <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Add Note</button>
        </form>
    <?php endif; ?>
</div>

<!-- TABLE -->
<div class="container" style="max-width:700px; margin:auto;">
    <table class="table">
        <thead>
        <tr>
            <th scope="col">S.No</th>
            <th scope="col">Title</th>
            <th scope="col">Description</th>
            <th scope="col" style="width:160px;">Action</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($reslt && mysqli_num_rows($reslt) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($reslt)): ?>
                <tr>
                    <th scope="row"><?php echo intval($row['sno']); ?></th>
                    <td><?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <a href="index.php?edit=<?php echo intval($row['sno']); ?><?php echo $page ? '&page='.$page : ''; ?>"
                           class="btn btn-sm btn-outline-primary">Edit</a>

                        <form action="index.php<?php echo $page ? '?page='.$page : ''; ?>" method="post" style="display:inline;"
                              onsubmit="return confirm('Delete this note?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo intval($row['sno']); ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="4" class="text-center text-muted">No notes found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- PAGINATION -->
    <?php if ($totalPages > 1): ?>
        <nav aria-label="Notes pages">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                    <a class="page-link" href="index.php?page=<?php echo max(1, $page-1); ?>">Previous</a>
                </li>

                <?php
                // Show up to 5 page numbers around current page
                $start = max(1, $page - 2);
                $end   = min($totalPages, $page + 2);
                if ($start > 1) {
                    echo '<li class="page-item"><a class="page-link" href="index.php?page=1">1</a></li>';
                    if ($start > 2) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                }
                for ($p = $start; $p <= $end; $p++) {
                    $active = ($p == $page) ? ' active' : '';
                    echo '<li class="page-item'.$active.'"><a class="page-link" href="index.php?page='.$p.'">'.$p.'</a></li>';
                }
                if ($end < $totalPages) {
                    if ($end < $totalPages - 1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                    echo '<li class="page-item"><a class="page-link" href="index.php?page='.$totalPages.'">'.$totalPages.'</a></li>';
                }
                ?>

                <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                    <a class="page-link" href="index.php?page=<?php echo min($totalPages, $page+1); ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.4.1.slim.min.js"
        integrity="sha384-J6qa4849blE2+poT4WnyKhv5vZF5SrPo0iEjwBvKU7imGFAV0wwj1yYfoRSJoZ+n"
        crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.0/dist/umd/popper.min.js"
        integrity="sha384-Q6E9RHvbIyZFJoft+2mJbHaEWldlvI9IOYy5n3zV9zzTtmI3UksdQRVvoxMfooAo"
        crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/js/bootstrap.min.js"
        integrity="sha384-wfSDF2E50Y2D1uUdj0O3uMBJnjuUD4Ih7YwaYd1iqfktj0Uod8GCExl3Og8ifwB6"
        crossorigin="anonymous"></script>
</body>
</html>
