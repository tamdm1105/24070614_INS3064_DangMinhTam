<?php
/* Contact list. Expects: $contacts, $total, $q, $sort, $dir. */
use App\Models\ContactModel;

/** Header link that sorts by $column, toggling direction when it is already the active column. */
$sortLink = static function (string $column, string $label) use ($sort, $dir, $q): string {
    $nextDir = ($column === $sort && $dir === 'asc') ? 'desc' : 'asc';
    $arrow   = $column === $sort ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    $params  = array_filter(['q' => $q, 'sort' => $column, 'dir' => $nextDir], 'strlen');
    return '<a href="' . e(url('/', $params)) . '">' . e($label) . $arrow . '</a>';
};
?>
<h1>Contacts</h1>

<form method="get" action="index.php" class="search">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name or email" aria-label="Search">
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <input type="hidden" name="dir" value="<?= e($dir) ?>">
    <button type="submit" class="btn">Search</button>
    <?php if ($q !== ''): ?><a href="<?= e(url()) ?>" class="btn btn-secondary">Clear</a><?php endif; ?>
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
                <?php foreach (ContactModel::SORTABLE as $column => $label): ?>
                    <th><?= $sortLink($column, $label) ?></th>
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
                        <a href="<?= e(url('/edit', ['id' => $c['id']])) ?>">Edit</a> |
                        <a href="<?= e(url('/delete', ['id' => $c['id']])) ?>" class="danger">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
