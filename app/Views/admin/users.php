<?php
/** @var string $query */
/** @var array $roles */
/** @var string $role */
/** @var array $users */
?>
<h1 class="h4 fw-bold mb-4">Users</h1>
<form class="row g-2 mb-3" method="get" action="<?= e(url('/admin/users')) ?>">
  <div class="col-md-5">
    <label class="visually-hidden" for="q">Search</label>
    <input class="form-control" id="q" name="q" value="<?= e($query) ?>" placeholder="Search name or email">
  </div>
  <div class="col-md-4">
    <label class="visually-hidden" for="role">Role</label>
    <select class="form-select" id="role" name="role">
      <option value="">All roles</option>
      <?php foreach ($roles as $r): ?>
        <option value="<?= e($r) ?>" <?= $role === $r ? 'selected' : '' ?>><?= e(label($r)) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Search</button></div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td><?= e(label($u['role'])) ?></td>
            <td><span class="badge <?= (int) $u['is_active'] === 1 ? 'status-completed' : 'status-cancelled' ?>"><?= (int) $u['is_active'] === 1 ? 'Active' : 'Deactivated' ?></span></td>
            <td class="text-end">
              <div class="d-inline-flex gap-2">
                <form method="post" action="<?= e(url('/admin/users/' . $u['user_id'] . '/reset-link')) ?>">
                  <?= csrf_field() ?>
                  <button class="btn btn-sm btn-outline-primary" type="submit">Reset link</button>
                </form>
                <form method="post" action="<?= e(url('/admin/users/' . $u['user_id'] . '/toggle')) ?>" data-confirm="<?= (int) $u['is_active'] === 1 ? 'Deactivate this account? The person can no longer log in.' : 'Activate this account?' ?>">
                  <?= csrf_field() ?>
                  <button class="btn btn-sm <?= (int) $u['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>" type="submit"><?= (int) $u['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($users === []): ?>
          <tr><td colspan="5" class="text-muted-ep">No users found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
