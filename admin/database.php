<?php
// admin/database.php - Master Database Management Hub & SQL Console
require_once __DIR__ . '/../includes/config.php';
require_auth();

$active_tab = 'database';
$msg = "";
$error = "";
$query_result = null;
$query_time = null;
$executed_sql = "";
$affected_rows = null;

// 1. Export / Backup Database
if (isset($_GET['action']) && $_GET['action'] === 'export') {
    try {
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $dump = "-- NYTIL Database Backup\n";
        $dump .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
        $dump .= "-- Database: " . DB_NAME . "\n";
        $dump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $tbl) {
            $create = $pdo->query("SHOW CREATE TABLE `{$tbl}`")->fetch();
            $dump .= "DROP TABLE IF EXISTS `{$tbl}`;\n";
            $dump .= $create['Create Table'] . ";\n\n";

            $rows = $pdo->query("SELECT * FROM `{$tbl}`")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $dump .= "INSERT INTO `{$tbl}` VALUES\n";
                $rowStrings = [];
                foreach ($rows as $r) {
                    $escaped = array_map(function ($val) use ($pdo) {
                        return $val === null ? 'NULL' : $pdo->quote($val);
                    }, array_values($r));
                    $rowStrings[] = "(" . implode(', ', $escaped) . ")";
                }
                $dump .= implode(",\n", $rowStrings) . ";\n\n";
            }
        }
        $dump .= "SET FOREIGN_KEY_CHECKS=1;\n";

        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . DB_NAME . '_backup_' . date('Ymd_His') . '.sql"');
        echo $dump;
        exit;
    } catch (Exception $e) {
        $error = "Export failed: " . $e->getMessage();
    }
}

// 2. Execute SQL Query
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'execute_sql') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF security check failed.";
    } else {
        $sql = trim($_POST['sql_query'] ?? '');
        $executed_sql = $sql;
        if (empty($sql)) {
            $error = "Please enter an SQL query to execute.";
        } else {
            $startTime = microtime(true);
            try {
                $trimmed = strtoupper(ltrim($sql));
                $isSelect = str_starts_with($trimmed, 'SELECT') || str_starts_with($trimmed, 'SHOW') || str_starts_with($trimmed, 'DESCRIBE') || str_starts_with($trimmed, 'EXPLAIN');

                if ($isSelect) {
                    $stmt = $pdo->query($sql);
                    $query_result = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $query_time = round((microtime(true) - $startTime) * 1000, 2);
                    $msg = "Query executed successfully. " . count($query_result) . " row(s) returned in {$query_time} ms.";
                } else {
                    $affected_rows = $pdo->exec($sql);
                    $query_time = round((microtime(true) - $startTime) * 1000, 2);
                    $msg = "Query executed successfully. {$affected_rows} row(s) affected in {$query_time} ms.";
                }
            } catch (Exception $e) {
                $error = "SQL Execution Error: " . $e->getMessage();
            }
        }
    }
}

// 3. Table Action: Truncate or Optimize (POST with CSRF Protection)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'table_action') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF security check failed.";
    } else {
        $targetTbl = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['table'] ?? '');
        $tblAction = $_POST['tbl_action'] ?? '';
        try {
            if ($tblAction === 'optimize') {
                $pdo->query("OPTIMIZE TABLE `{$targetTbl}`");
                $msg = "Table '{$targetTbl}' optimized successfully.";
            } elseif ($tblAction === 'truncate') {
                $pdo->exec("SET FOREIGN_KEY_CHECKS=0; TRUNCATE TABLE `{$targetTbl}`; SET FOREIGN_KEY_CHECKS=1;");
                $msg = "Table '{$targetTbl}' emptied (truncated) successfully.";
            }
        } catch (Exception $e) {
            $error = "Table action error: " . $e->getMessage();
        }
    }
}
elseif (isset($_GET['tbl_action']) && isset($_GET['table'])) {
    if (!verify_csrf($_GET['csrf_token'] ?? '')) {
        $error = "Security Error: Missing or invalid CSRF token.";
    } else {
        $targetTbl = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['table']);
        $tblAction = $_GET['tbl_action'];
        try {
            if ($tblAction === 'optimize') {
                $pdo->query("OPTIMIZE TABLE `{$targetTbl}`");
                $msg = "Table '{$targetTbl}' optimized successfully.";
            } elseif ($tblAction === 'truncate') {
                $pdo->exec("SET FOREIGN_KEY_CHECKS=0; TRUNCATE TABLE `{$targetTbl}`; SET FOREIGN_KEY_CHECKS=1;");
                $msg = "Table '{$targetTbl}' emptied (truncated) successfully.";
            }
        } catch (Exception $e) {
            $error = "Table action error: " . $e->getMessage();
        }
    }
}

// 4. Fetch Table Status & Database Info
$dbInfo = [];
$totalSize = 0;
$totalRows = 0;
try {
    $dbInfo = $pdo->query("SHOW TABLE STATUS")->fetchAll();
    foreach ($dbInfo as $t) {
        $totalRows += $t['Rows'] ?? 0;
        $totalSize += ($t['Data_length'] ?? 0) + ($t['Index_length'] ?? 0);
    }
} catch (Exception $e) {
    $error = "Failed to fetch table status: " . $e->getMessage();
}

// 5. Browse Specific Table
$browseTable = isset($_GET['browse']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['browse']) : null;
$browseData = null;
$browseColumns = [];
$browseTotal = 0;
$page = max(1, intval($_GET['p'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

if ($browseTable) {
    try {
        $browseTotal = $pdo->query("SELECT COUNT(*) FROM `{$browseTable}`")->fetchColumn();
        $stmt = $pdo->query("SELECT * FROM `{$browseTable}` LIMIT {$limit} OFFSET {$offset}");
        $browseData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($browseData)) {
            $browseColumns = array_keys($browseData[0]);
        } else {
            $colStmt = $pdo->query("DESCRIBE `{$browseTable}`");
            $browseColumns = $colStmt->fetchAll(PDO::FETCH_COLUMN);
        }
    } catch (Exception $e) {
        $error = "Error browsing table '{$browseTable}': " . $e->getMessage();
    }
}

// 6. View Schema of Specific Table
$schemaTable = isset($_GET['schema']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['schema']) : null;
$schemaData = null;
if ($schemaTable) {
    try {
        $schemaData = $pdo->query("DESCRIBE `{$schemaTable}`")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $error = "Error viewing schema: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Control Center - NYTIL Operations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>/images/nytil-logo.png">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', system-ui, sans-serif; }
        .sidebar { min-height: 100vh; background-color: #0f2b48; color: #fff; }
        .sidebar .nav-link { color: #adb5bd; padding: 12px 20px; font-weight: 500; border-radius: 6px; margin: 2px 10px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { color: #fff; background-color: rgba(255,255,255,0.1); }
        .sidebar .nav-link.active { background-color: #d9232d; }
        .sql-editor { font-family: 'Consolas', 'Courier New', monospace; font-size: 14px; background-color: #1e1e1e; color: #d4d4d4; }
        .sql-editor:focus { background-color: #1e1e1e; color: #fff; border-color: #d9232d; box-shadow: 0 0 0 0.25rem rgba(217,35,45,0.25); }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- SIDEBAR -->
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <div class="col-md-9 col-lg-10 p-4">
            <!-- TOP NAVBAR -->
            <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
                <div>
                    <h3 class="fw-bold text-dark mb-0"><i class="fas fa-database text-danger me-2"></i>Database Control Center</h3>
                    <small class="text-muted">Direct SQL Console, Table Operations, Schema Inspector, and One-Click Backup</small>
                </div>
                <div>
                    <a href="database.php?action=export" class="btn btn-success fw-bold shadow-sm me-2">
                        <i class="fas fa-download me-1"></i> Backup Database (.sql)
                    </a>
                    <a href="<?php echo SITE_URL; ?>/index.php" target="_blank" class="btn btn-outline-secondary">
                        <i class="fas fa-globe me-1"></i> Live Site
                    </a>
                </div>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i> <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- STATS ROW -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
                        <div class="text-muted small fw-semibold">DATABASE NAME</div>
                        <h4 class="fw-bold text-dark mb-0"><?php echo e(DB_NAME); ?></h4>
                        <small class="text-success"><i class="fas fa-check-circle me-1"></i> Native MySQL (InnoDB)</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
                        <div class="text-muted small fw-semibold">TOTAL TABLES</div>
                        <h4 class="fw-bold text-primary mb-0"><?php echo count($dbInfo); ?> Tables</h4>
                        <small class="text-muted">Relational schemas mapped</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
                        <div class="text-muted small fw-semibold">TOTAL RECORDS</div>
                        <h4 class="fw-bold text-danger mb-0"><?php echo number_format($totalRows); ?></h4>
                        <small class="text-muted">Live content & logs</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
                        <div class="text-muted small fw-semibold">TOTAL STORAGE</div>
                        <h4 class="fw-bold text-success mb-0"><?php echo round($totalSize / 1024, 2); ?> KB</h4>
                        <small class="text-muted"><?php echo round($totalSize / (1024 * 1024), 2); ?> MB on disk</small>
                    </div>
                </div>
            </div>

            <!-- SQL CONSOLE -->
            <div class="card border-0 shadow-sm mb-4 rounded-3">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-3">
                    <span class="fw-bold"><i class="fas fa-terminal me-2 text-warning"></i>Interactive SQL Query Console</span>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-light" onclick="setQuery('SELECT * FROM page_sections ORDER BY id DESC LIMIT 20;')">Page Sections</button>
                        <button type="button" class="btn btn-outline-light" onclick="setQuery('SELECT * FROM products ORDER BY id DESC LIMIT 20;')">Products</button>
                        <button type="button" class="btn btn-outline-light" onclick="setQuery('SELECT * FROM gallery_items ORDER BY id DESC LIMIT 20;')">Gallery</button>
                        <button type="button" class="btn btn-outline-light" onclick="setQuery('SELECT * FROM quotes ORDER BY id DESC LIMIT 20;')">Quotes</button>
                        <button type="button" class="btn btn-outline-light" onclick="setQuery('SHOW TABLE STATUS;')">Table Status</button>
                    </div>
                </div>
                <div class="card-body p-3">
                    <form action="database.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="action" value="execute_sql">
                        <div class="mb-3">
                            <textarea name="sql_query" id="sql_query" rows="4" class="form-control sql-editor p-3" placeholder="Enter any valid SQL query (e.g. SELECT * FROM page_sections; UPDATE ...; INSERT INTO ...;)" required><?php echo e($executed_sql); ?></textarea>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted"><i class="fas fa-shield-alt text-success me-1"></i>Supports all DDL, DML, and diagnostic SQL statements.</small>
                            <button type="submit" class="btn btn-danger fw-bold px-4">
                                <i class="fas fa-play me-1"></i> Execute Query
                            </button>
                        </div>
                    </form>

                    <!-- QUERY RESULTS -->
                    <?php if ($query_result !== null): ?>
                        <div class="mt-4 pt-3 border-top">
                            <h6 class="fw-bold text-dark mb-3"><i class="fas fa-table me-2 text-primary"></i>Query Results (<?php echo count($query_result); ?> records)</h6>
                            <?php if (empty($query_result)): ?>
                                <div class="alert alert-info py-2 small">Query returned 0 rows.</div>
                            <?php else: ?>
                                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                    <table class="table table-bordered table-hover table-sm align-middle small bg-white">
                                        <thead class="table-dark sticky-top">
                                            <tr>
                                                <?php foreach (array_keys($query_result[0]) as $col): ?>
                                                    <th><?php echo e($col); ?></th>
                                                <?php endforeach; ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($query_result as $row): ?>
                                                <tr>
                                                    <?php foreach ($row as $val): ?>
                                                        <td><?php echo $val === null ? '<em class="text-muted">NULL</em>' : e(mb_strimwidth($val, 0, 100, '...')); ?></td>
                                                    <?php endforeach; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TABLE BROWSER (IF REQUESTED) -->
            <?php if ($browseTable): ?>
                <div class="card border-0 shadow-sm mb-4 rounded-3 border-start border-4 border-primary">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-eye me-2"></i>Browsing Table: <code><?php echo e($browseTable); ?></code></h5>
                            <small class="text-muted"><?php echo number_format($browseTotal); ?> total records | Page <?php echo $page; ?> of <?php echo max(1, ceil($browseTotal / $limit)); ?></small>
                        </div>
                        <a href="database.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-times me-1"></i> Close View</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0 align-middle small">
                                <thead class="table-light">
                                    <tr>
                                        <?php foreach ($browseColumns as $col): ?>
                                            <th><?php echo e($col); ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($browseData)): ?>
                                        <tr><td colspan="<?php echo count($browseColumns); ?>" class="text-center py-4 text-muted">Table is empty.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($browseData as $row): ?>
                                            <tr>
                                                <?php foreach ($browseColumns as $col): ?>
                                                    <td><?php echo isset($row[$col]) ? e(mb_strimwidth($row[$col], 0, 80, '...')) : '<em class="text-muted">NULL</em>'; ?></td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php if ($browseTotal > $limit): ?>
                        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2">
                            <div>
                                <?php if ($page > 1): ?>
                                    <a href="database.php?browse=<?php echo $browseTable; ?>&p=<?php echo $page - 1; ?>" class="btn btn-sm btn-outline-primary">&laquo; Previous</a>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?php if ($offset + $limit < $browseTotal): ?>
                                    <a href="database.php?browse=<?php echo $browseTable; ?>&p=<?php echo $page + 1; ?>" class="btn btn-sm btn-outline-primary">Next &raquo;</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- SCHEMA INSPECTOR (IF REQUESTED) -->
            <?php if ($schemaTable && $schemaData): ?>
                <div class="card border-0 shadow-sm mb-4 rounded-3 border-start border-4 border-info">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold mb-0 text-info"><i class="fas fa-sitemap me-2"></i>Schema / Columns: <code><?php echo e($schemaTable); ?></code></h5>
                            <small class="text-muted">Data types, constraints, keys and default values</small>
                        </div>
                        <a href="database.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-times me-1"></i> Close Schema</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0 align-middle small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Field</th>
                                        <th>Type</th>
                                        <th>Null</th>
                                        <th>Key</th>
                                        <th>Default</th>
                                        <th>Extra</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($schemaData as $col): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo e($col['Field']); ?></td>
                                            <td><code><?php echo e($col['Type']); ?></code></td>
                                            <td><?php echo e($col['Null']); ?></td>
                                            <td><span class="badge bg-<?php echo $col['Key'] === 'PRI' ? 'danger' : ($col['Key'] ? 'secondary' : 'light text-dark'); ?>"><?php echo e($col['Key']); ?></span></td>
                                            <td><?php echo $col['Default'] === null ? '<em class="text-muted">NULL</em>' : e($col['Default']); ?></td>
                                            <td><?php echo e($col['Extra']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- TABLES OVERVIEW LIST -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="fas fa-list me-2 text-danger"></i>All Database Tables</h5>
                    <span class="badge bg-secondary"><?php echo count($dbInfo); ?> Tables in <?php echo e(DB_NAME); ?></span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Table Name</th>
                                    <th>Engine</th>
                                    <th>Rows</th>
                                    <th>Data Size</th>
                                    <th>Index Size</th>
                                    <th>Collation</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dbInfo as $tbl): ?>
                                    <tr>
                                        <td class="fw-bold">
                                            <i class="fas fa-table text-muted me-2"></i>
                                            <a href="database.php?browse=<?php echo urlencode($tbl['Name']); ?>" class="text-dark text-decoration-none hover-primary">
                                                <?php echo e($tbl['Name']); ?>
                                            </a>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo e($tbl['Engine']); ?></span></td>
                                        <td class="fw-semibold"><?php echo number_format($tbl['Rows'] ?? 0); ?></td>
                                        <td><?php echo round(($tbl['Data_length'] ?? 0) / 1024, 2); ?> KB</td>
                                        <td><?php echo round(($tbl['Index_length'] ?? 0) / 1024, 2); ?> KB</td>
                                        <td class="small text-muted"><?php echo e($tbl['Collation']); ?></td>
                                        <td class="text-end">
                                            <a href="database.php?browse=<?php echo urlencode($tbl['Name']); ?>" class="btn btn-sm btn-outline-primary py-1 px-2" title="Browse Records">
                                                <i class="fas fa-eye"></i> Browse
                                            </a>
                                            <a href="database.php?schema=<?php echo urlencode($tbl['Name']); ?>" class="btn btn-sm btn-outline-info py-1 px-2" title="View Schema">
                                                <i class="fas fa-sitemap"></i> Schema
                                            </a>
                                            <form method="POST" action="database.php" class="d-inline">
                                                <input type="hidden" name="action" value="table_action">
                                                <input type="hidden" name="tbl_action" value="optimize">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="table" value="<?php echo e($tbl['Name']); ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Optimize Table">
                                                    <i class="fas fa-magic"></i>
                                                </button>
                                            </form>
                                            <form method="POST" action="database.php" class="d-inline" onsubmit="return confirm('WARNING: Are you sure you want to empty/truncate table <?php echo e($tbl['Name']); ?>? All rows will be deleted!');">
                                                <input type="hidden" name="action" value="table_action">
                                                <input type="hidden" name="tbl_action" value="truncate">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="table" value="<?php echo e($tbl['Name']); ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Empty Table">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function setQuery(sql) {
    document.getElementById('sql_query').value = sql;
}
</script>
</body>
</html>
