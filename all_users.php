<?php
require_once 'core/dbConfig.php';

if (!isset($_SESSION['user']) || !$_SESSION['user']['is_super']) {
  header('Location: index.php');
  exit;
}

$currentUser = $_SESSION['user'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-light" x-data="userManagement()" x-init="loadUsers()">

<!-- Header -->
<div class="bg-dark text-white shadow">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center py-4">
      <div>
        <h4 class="mb-0 fw-bold">
          <i class="bi bi-people-fill me-2"></i>User Management
        </h4>
        <small class="text-secondary">Super Administrator Panel</small>
      </div>
      <div class="text-end">
        <div class="badge bg-white text-dark px-3 py-2 fs-6">
          <i class="bi bi-calendar3 me-1"></i><?= date('M d, Y') ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Main -->
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-10 col-xl-9">

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3">
          <h5 class="fw-bold mb-0"><i class="bi bi-person-gear text-dark me-2"></i>Manage Users</h5>
          <div>
            <a href="index.php" class="btn btn-outline-dark me-2">
              <i class="bi bi-arrow-left"></i> Back
            </a>
            <button class="btn btn-dark" @click="openModal(false)">
              <i class="bi bi-plus-circle me-1"></i> Add New User
            </button>
          </div>
        </div>

        <div class="card-body p-4">
          <input type="text" placeholder="Search users..." class="form-control mb-3 shadow-sm" x-model="searchTerm" @input.debounce.300ms="loadUsers(searchTerm)">
          <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
              <thead class="table-dark">
                <tr>
                  <th>Username</th>
                  <th>Full Name</th>
                  <th>Admin</th>
                  <th>Super</th>
                  <th>Status</th>
                  <th>Date Added</th>
                  <th class="text-center">Action</th>
                </tr>
              </thead>
              <tbody>
                <template x-if="users.length === 0">
                  <tr>
                    <td colspan="7" class="text-center py-4" x-text="loading ? 'Loading...' : 'No users found'"></td>
                  </tr>
                </template>
                <template x-for="user in users" :key="user.id">
                  <tr>
                    <td x-text="user.username"></td>
                    <td x-text="user.firstname + ' ' + user.lastname"></td>
                    <td>
                      <span :class="user.is_admin ? 'badge bg-dark' : 'badge bg-secondary'" x-text="user.is_admin ? 'Yes' : 'No'"></span>
                    </td>
                    <td>
                      <span :class="user.is_super ? 'badge bg-dark' : 'badge bg-secondary'" x-text="user.is_super ? 'Yes' : 'No'"></span>
                    </td>
                    <td>
                      <span :class="user.suspended ? 'badge bg-secondary' : 'badge bg-dark'" x-text="user.suspended ? 'Suspended' : 'Active'"></span>
                    </td>
                    <td x-text="user.date_added"></td>
                    <td class="text-center">
                      <button class="btn btn-sm btn-warning me-1" @click="openModal(true, user)"><i class="bi bi-pencil"></i></button>
                      <button class="btn btn-sm me-1" 
                              :class="user.suspended ? 'btn-success' : 'btn-danger'"
                              @click="user.suspended ? unsuspendUser(user.id) : suspendUser(user.id)">
                        <i :class="user.suspended ? 'bi bi-unlock' : 'bi bi-lock'"></i>
                      </button>
                      <button class="btn btn-sm btn-outline-danger" @click="deleteUser(user.id, user.username)">
                        <i class="bi bi-trash"></i>
                      </button>
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="text-center text-muted small mt-4">
        <i class="bi bi-shield-lock me-1"></i>Super Administrator Access Only
      </div>

    </div>
  </div>
</div>

<!-- User Modal -->
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true" x-ref="userModal">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content shadow-lg" @submit.prevent="saveUser()">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" x-text="modalTitle">Add New User</h5>
        <button type="button" class="btn-close btn-close-white" @click="closeModal()"></button>
      </div>
      <div class="modal-body p-4">
        <input type="hidden" x-model="form.id">
        <div class="mb-2">
          <input type="text" class="form-control" placeholder="Username" x-model="form.username" required>
        </div>
        <div class="d-flex gap-2 mb-2">
          <input type="text" class="form-control" placeholder="First name" x-model="form.firstname" required>
          <input type="text" class="form-control" placeholder="Last name" x-model="form.lastname" required>
        </div>
        <input type="password" class="form-control mb-2" placeholder="Password (leave blank to keep same)" x-model="form.password">
        <div class="form-check mt-3">
          <input type="checkbox" class="form-check-input" id="is_admin" x-model="form.is_admin">
          <label class="form-check-label" for="is_admin">Administrator (Cashier)</label>
        </div>
        <div class="form-check mt-1">
          <input type="checkbox" class="form-check-input" id="is_super" x-model="form.is_super">
          <label class="form-check-label" for="is_super">Super Administrator</label>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" @click="closeModal()">Cancel</button>
        <button class="btn btn-dark" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
function userManagement() {
  return {
    users: [],
    searchTerm: '',
    loading: true,
    isEditMode: false,
    modalTitle: 'Add New User',
    form: { id: '', username: '', firstname: '', lastname: '', password: '', is_admin: 0, is_super: 0 },
    userModalInstance: null,

    loadUsers(search = '') {
      this.loading = true;
      fetch('api/api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'get_users', search })
      })
      .then(res => res.json())
      .then(res => {
        this.loading = false;
        if (res.success) {
          this.users = res.data;
        } else {
          this.users = [];
        }
      });
    },

    openModal(edit = false, user = null) {
      this.isEditMode = edit;
      this.modalTitle = edit ? 'Edit User' : 'Add New User';
      if (edit && user) {
        this.form = { ...user, password: '' };
      } else {
        this.form = { id: '', username: '', firstname: '', lastname: '', password: '', is_admin: 0, is_super: 0 };
      }
      if (!this.userModalInstance) {
        this.userModalInstance = new bootstrap.Modal(this.$refs.userModal);
      }
      this.userModalInstance.show();
    },

    closeModal() {
      if (this.userModalInstance) this.userModalInstance.hide();
    },

    saveUser() {
      const payload = { ...this.form, is_admin: this.form.is_admin ? 1 : 0, is_super: this.form.is_super ? 1 : 0, action: this.isEditMode ? 'edit_user' : 'add_user' };
      fetch('api/api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      })
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          Swal.fire('Success', this.isEditMode ? 'User updated' : 'User added', 'success');
          this.closeModal();
          this.loadUsers(this.searchTerm);
        } else {
          Swal.fire('Error', res.message || 'Failed to save user', 'error');
        }
      });
    },

    suspendUser(userId) {
      Swal.fire({ title: 'Suspend user?', icon: 'warning', showCancelButton: true }).then(r => {
        if (!r.isConfirmed) return;
        fetch('api/api.php', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'suspend_user', id: userId })
        })
        .then(res => res.json())
        .then(res => {
          if (res.success) {
            Swal.fire('Suspended', 'User suspended successfully.', 'success');
            this.loadUsers(this.searchTerm);
          } else Swal.fire('Error', res.message || 'Failed to suspend user', 'error');
        });
      });
    },

    unsuspendUser(userId) {
      Swal.fire({ title: 'Unsuspend user?', icon: 'question', showCancelButton: true }).then(r => {
        if (!r.isConfirmed) return;
        fetch('api/api.php', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'unsuspend_user', id: userId })
        })
        .then(res => res.json())
        .then(res => {
          if (res.success) {
            Swal.fire('Activated', 'User unsuspended successfully.', 'success');
            this.loadUsers(this.searchTerm);
          } else Swal.fire('Error', res.message || 'Failed to unsuspend user', 'error');
        });
      });
    },

    deleteUser(userId, username) {
      Swal.fire({
        title: `Delete user "${username}"?`,
        text: "This action cannot be undone.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Yes, delete it",
        confirmButtonColor: "#d33",
      }).then(r => {
        if (!r.isConfirmed) return;
        fetch('api/api.php', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'delete_user', id: userId })
        })
        .then(res => res.json())
        .then(res => {
          if (res.success) {
            Swal.fire('Deleted', 'User has been removed.', 'success');
            this.loadUsers(this.searchTerm);
          } else Swal.fire('Error', res.message || 'Failed to delete user', 'error');
        });
      });
    }
  }
}
</script>

</body>
</html>
