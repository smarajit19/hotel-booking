<template>
  <header class="header">
    <div class="title">🏨 Booking Admin</div>
    <button class="dark-toggle" @click="toggleDark">
      {{ darkMode ? '🌞 Light Mode' : '🌙 Dark Mode' }}
    </button>
  </header>
</template>

<script>
export default {
  name: 'Header',
  data() {
    return {
      darkMode: false
    };
  },
  methods: {
    toggleDark() {
      this.darkMode = !this.darkMode;
      document.body.classList.toggle('dark-mode', this.darkMode);

      // Optional: Save mode to localStorage
      localStorage.setItem('darkMode', this.darkMode);
    }
  },
  mounted() {
    // Restore dark mode on refresh
    const savedMode = localStorage.getItem('darkMode') === 'true';
    this.darkMode = savedMode;
    document.body.classList.toggle('dark-mode', savedMode);
  }
};
</script>

<style scoped>
.header {
  background-color: #4f46e5;
  color: #ffffff;
  padding: 16px 32px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-weight: 600;
  font-size: 18px;
  border-bottom: 2px solid #3730a3;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
}

.title {
  font-size: 20px;
  font-weight: 700;
  letter-spacing: 0.5px;
}

.dark-toggle {
  background-color: transparent;
  color: #ffffff;
  border: 2px solid #ffffff;
  padding: 8px 14px;
  border-radius: 6px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
}

.dark-toggle:hover {
  background-color: #ffffff;
  color: #4f46e5;
}

/* Optional global dark mode styling */
:global(body.dark-mode) {
  background-color: #1e1e2f;
  color: #e0e0e0;
}
</style>
