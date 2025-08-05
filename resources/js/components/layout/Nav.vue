<template>
  <nav :class="['sidebar', { open: isOpen }]">
    <button class="toggle-btn" @click="toggleSidebar">☰</button>

    <ul v-show="shouldShowMenu">
      <li><router-link to="/dashboard">🏠 Dashboard</router-link></li>
      <li><router-link to="/properties">🏘️ Properties</router-link></li>
      <li>
        <router-link to="/properties/create">➕ Add Property</router-link>
      </li>
      <li><router-link to="/room/create">➕ Add Rooms</router-link></li>
      <li v-if="userRole !== 2">
        <router-link to="/users">👥 Users</router-link>
      </li>
      <li><router-link to="/profile">🧑 Profile</router-link></li>
      <li><router-link to="/settings">⚙️ Settings</router-link></li>
      <li v-if="userRole !== 2">
        <router-link to="/third-party-booking"
          >🏘️ Third Party Booking List</router-link
        >
      </li>
    </ul>
  </nav>
</template>

<script>
export default {
  name: "Nav",
  data() {
    return {
      isOpen: window.innerWidth > 768,
      windowWidth: window.innerWidth,
      userRole: Number(localStorage.getItem("userRole")) || 0, // convert to number
    };
  },
  mounted() {
    window.addEventListener("resize", this.handleResize);
  },
  beforeUnmount() {
    // Vue 3 lifecycle hook
    window.removeEventListener("resize", this.handleResize);
  },
  methods: {
    toggleSidebar() {
      this.isOpen = !this.isOpen;
    },
    handleResize() {
      this.windowWidth = window.innerWidth;
      this.isOpen = this.windowWidth > 768;
    },
  },
  computed: {
    shouldShowMenu() {
      return this.isOpen || this.windowWidth > 768;
    },
  },
};
</script>

<style scoped>
.sidebar {
  background: #1f2937;
  color: #fff;
  width: 220px;
  height: 100vh;
  position: fixed;
  top: 0;
  left: 0;
  padding: 20px 16px;
  box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1);
  overflow-y: auto;
  transition: transform 0.3s ease-in-out;
  z-index: 1000;
}

.sidebar ul {
  list-style: none;
  padding: 0;
  margin-top: 20px;
}

.sidebar li {
  margin-bottom: 16px;
}

.sidebar a {
  color: white;
  text-decoration: none;
  font-weight: 500;
}

.sidebar a.router-link-exact-active {
  font-weight: bold;
  color: #60a5fa;
}

.toggle-btn {
  background: transparent;
  color: #fff;
  font-size: 24px;
  border: none;
  cursor: pointer;
  display: none;
}

@media (max-width: 768px) {
  .sidebar {
    width: 100%;
    height: auto;
    position: relative;
    padding: 10px 16px;
  }

  .toggle-btn {
    display: block;
  }

  .sidebar ul {
    margin-top: 10px;
  }
}
</style>
