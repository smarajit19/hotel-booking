<template>
  <div class="layout-wrapper">
    <!-- Sidebar -->
    <Nav />

    <!-- Main area -->
    <div class="main-content">
      <!-- Header -->
      <Header />

      <!-- Page content -->
      <main class="content-area">
        <div class="user-list">
          <h2>All Users</h2>

          <table v-if="users.length">
            <thead>
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th v-if="isSuperadmin">Actions</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="u in users" :key="u.id">
                <td>{{ u.name }}</td>
                <td>{{ u.email }}</td>
                <td>{{ roleLabel(u.role) }}</td>
                <td>
                  <span :class="u.is_approved ? 'badge approved' : 'badge pending'">
                    {{ u.is_approved ? 'Approved' : 'Pending' }}
                  </span>
                </td>

                <!-- Buttons ONLY for superadmin & pending admin/vendor -->
                <td v-if="isSuperadmin">
                  <template v-if="showButtonsFor(u)">
                    <button class="btn-approve" @click="updateStatus(u, true)">Approve</button>
                    <!-- <button class="btn-decline" @click="updateStatus(u, false)">Decline</button> -->
                  </template>
                </td>
              </tr>
            </tbody>
          </table>

          <p v-else class="empty">No users found.</p>
        </div>
      </main>

      <!-- Footer -->
      <Footer />
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import Nav from '@/components/layout/Nav.vue';
import Header from '@/components/layout/Header.vue';
import Footer from '@/components/layout/Footer.vue';

export default {
  name: 'UserList',
  components: { Nav, Header, Footer },

  data() {
    return {
      users: [],
      isSuperadmin: +localStorage.getItem('userRole') === 4
    };
  },
  created() {
    this.fetchUsers();
  },
  methods: {
    /* ---------- Helpers ---------- */
    roleLabel(r) {
      return { 1: 'Admin', 2: 'Vendor', 3: 'User', 4: 'Superadmin' }[+r] || 'Unknown';
    },
    showButtonsFor(user) {
      return (user.role === 1 || user.role === 2) && !user.is_approved;
    },

    /* ---------- API ---------- */
    async fetchUsers() {
      try {
        const res = await axios.get('/users');
        this.users = res.data;
      } catch (err) {
        console.error('Failed to load users', err);
      }
    },
    async updateStatus(user, approve) {
      try {
        await axios.patch(`/users/${user.id}/${approve ? 'approve' : 'decline'}`);
        user.is_approved = approve; // reactive update
      } catch (err) {
        console.error('Status change failed', err);
        alert('Could not update user status.');
      }
    }
  }
};
</script>

<style scoped>
/* ---------- Layout ----------- */
.layout-wrapper {
  display: flex;
  min-height: 100vh;
}

.main-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  margin-left: 220px;           /* width of sidebar */
  width: calc(100% - 220px);
}
@media (max-width: 768px) {
  .main-content {
    margin-left: 0;
    width: 100%;
  }
}

.content-area {
  flex: 1;
  padding: 24px;
}

/* ---------- Table section ----------- */
.user-list {
  max-width: 900px;
  margin: 0 auto;
}
h2 {
  font-size: 28px;
  font-weight: 600;
  margin-bottom: 24px;
}
table {
  width: 100%;
  border-collapse: collapse;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}
th, td {
  padding: 14px 16px;
  border-bottom: 1px solid #e5e7eb;
}
th {
  background: #f9fafb;
  font-weight: 600;
  font-size: 15px;
}
.badge {
  padding: 4px 12px;
  border-radius: 9999px;
  font-size: 13px;
  font-weight: 600;
}
.badge.approved  { background: #dcfce7; color: #16a34a; }
.badge.pending   { background: #fef9c3; color: #ca8a04; }

/* ---------- Buttons ---------- */
.btn-approve, .btn-decline {
  padding: 6px 14px;
  border: none;
  border-radius: 6px;
  font-size: 14px;
  cursor: pointer;
  margin-right: 6px;
}
.btn-approve { background: #4f46e5; color: #fff; }
.btn-decline { background: #dc2626; color: #fff; }
.btn-approve:hover { background: #3730a3; }
.btn-decline:hover { background: #b91c1c; }

.empty { text-align: center; color: #666; margin-top: 40px; }

@media (max-width: 640px) {
  th:nth-child(3), td:nth-child(3) {
    display: none; /* hide Role column on small screens */
  }
}
</style>
