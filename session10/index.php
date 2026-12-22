<?php
/*
 * Dang Minh Tam (24070614) - Homework 10 - 2026-11-15
 * Contact list: search by name/email, sortable columns, total count.
 */
require __DIR__ . '/config.php';

// Column names can't be bound as parameters, so ORDER BY only ever uses this whitelist.
const SORTABLE = ['name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'group_name' => 'Group', 'created_at' => 'Created At'];

$q    = trim((string) filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW));
$sort = (string) filter_input(INPUT_GET, 'sort', FILTER_UNSAFE_RAW);
$sort = array_key_exists($sort, SORTABLE) ? $sort : 'name';
$dir  = filter_input(INPUT_GET, 'dir', FILTER_UNSAFE_RAW) === 'desc' ? 'desc' : 'asc';

$sql    = 'SELECT id, name, email, phone, group_name, created_at FROM contacts';
$params = [];
if ($q !== '') {
    $like   = '%' . addcslashes($q, '%_\\') . '%';   // treat % and _ typed by the user literally
    $sql   .= ' WHERE name LIKE ? OR email LIKE ?';
    $params = [$like, $like];
}
$sql .= " ORDER BY $sort $dir, id ASC";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$contacts = $stmt->fetchAll();

$countStmt = db()->prepare('SELECT COUNT(*) FROM contacts');
$countStmt->execute();
$total = (int) $countStmt->fetchColumn();

/** Header link that sorts by $column, toggling direction when it is already the active column. */
function sortLink(string $column, string $label, string $sort, string $dir, string $q): string
{
    $nextDir = ($column === $sort && $dir === 'asc') ? 'desc' : 'asc';
    $arrow   = $column === $sort ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    $query   = http_build_query(array_filter(['q' => $q, 'sort' => $column, 'dir' => $nextDir], 'strlen'));
    return '<a href="index.php?' . e($query) . '">' . e($label) . $arrow . '</a>';
}

$pageTitle = 'Contacts';
require __DIR__ . '/header.php';
?>
<h1>Contacts</h1>

<form method="get" action="index.php" class="search">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name or email" aria-label="Search">
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <input type="hidden" name="dir" value="<?= e($dir) ?>">
    <button type="submit" class="btn">Search</button>
    <?php if ($q !== ''): ?><a href="index.php" class="btn btn-secondary">Clear</a><?php endif; ?>
</form>

<p class="count">
    <?php if ($q !== ''): ?>
        Found <strong><?= count($contacts) ?></strong> of <?= $total ?> contacts matching "<?= e($q) ?>".
    <?php else: ?>
        Total: <strong><?= $total ?></strong> contacts.
    <?php endif; ?>
</p>

<?php if ($contacts === []): ?>
    <div class="card empty"><?= $q !== '' ? 'No contacts match your search.' : 'No contacts yet — add the first one!' ?></div>
<?php else: ?>
    <div class="table-wrap">
        <table class="contacts">
            <thead>
            <tr>
                <?php foreach (SORTABLE as $column => $label): ?>
                    <th><?= sortLink($column, $label, $sort, $dir, $q) ?></th>
                <?php endforeach; ?>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($contacts as $c): ?>
                <tr>
                    <td><?= e($c['name']) ?></td>
                    <td><?= e($c['email']) ?></td>
                    <td><?= e($c['phone']) ?></td>
                    <td><span class="tag"><?= e($c['group_name']) ?></span></td>
                    <td><?= e(date('Y-m-d H:i', strtotime($c['created_at']))) ?></td>
                    <td class="row-actions">
                        <a href="edit.php?id=<?= (int) $c['id'] ?>">Edit</a> |
                        <a href="delete.php?id=<?= (int) $c['id'] ?>" class="danger">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
