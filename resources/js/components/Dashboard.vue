<template>
  <div class="layout-wrapper">
    <!-- Header -->
    <Header />

    <!-- Navigation -->
    <Nav />

    <!-- Main Dashboard Content -->
    <main class="dashboard-container" v-if="user">
      <h2>Welcome back, {{ user.name }} 👋</h2>
      <p class="welcome-msg">You are now logged in to the booking admin panel.</p>
      <button class="btn-logout" @click="logout">Logout</button>
    </main>

    <div v-else class="loading">Loading user data...</div>

    <!-- Footer -->
    <Footer />
  </div>
</template>

<script>
import axios from 'axios';
import Header from '@/components/layout/Header.vue';
import Nav from '@/components/layout/Nav.vue';
import Footer from '@/components/layout/Footer.vue';

export default {
  name: 'Dashboard',
  components: {
    Header,
    Nav,
    Footer,
  },
  data() {
    return {
      user: null,
    };
  },
  async mounted() {
    try {
      const token = localStorage.getItem('token');
      if (token) {
        axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
        const res = await axios.get('/user');
        this.user = res.data;
      } else {
        this.$router.push('/login');
      }
    } catch (error) {
      this.$router.push('/login');
    }
  },
  methods: {
    async logout() {
      try {
        await axios.post('/logout');
      } catch (_) {
        // Optional: handle logout errors
      }
      localStorage.removeItem('token');
      delete axios.defaults.headers.common['Authorization'];
      this.$router.push('/login');
    },
  },
};
</script>

<style scoped>
.layout-wrapper {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

.dashboard-container {
  flex: 1;
  max-width: 600px;
  margin: 60px auto;
  background: #ffffff;
  padding: 40px 30px;
  border-radius: 10px;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  text-align: center;
}

h2 {
  font-size: 28px;
  font-weight: 700;
  margin-bottom: 20px;
  color: #2c3e50;
}

.welcome-msg {
  font-size: 18px;
  margin-bottom: 30px;
  color: #555;
}

.btn-logout {
  background-color: #e53e3e;
  color: white;
  padding: 12px 30px;
  font-size: 16px;
  font-weight: 600;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  transition: background-color 0.3s ease;
}
.btn-logout:hover {
  background-color: #c53030;
}

.loading {
  text-align: center;
  margin-top: 80px;
  font-size: 18px;
  color: #999;
}
</style>
