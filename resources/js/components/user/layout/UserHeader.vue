<template>
  <header class="header">
    <div class="container">
      <div class="logo">StayVista</div>

      <nav class="nav-links">
        <RouterLink to="/" exact-active-class="active">Home</RouterLink>
        <router-link to="/about">About</router-link>
        <router-link to="/rooms">Our Room</router-link>
        <router-link to="/gallery">Gallery</router-link>
        <router-link to="/blog">Blog</router-link>
        <router-link to="/contact">Contact Us</router-link>
      </nav>

      <div class="header-buttons">
        <template v-if="isLoggedIn">
          <div class="profile-dropdown" @click="toggleDropdown">
            <span>{{ userName }}</span>
            <i class="arrow-down"></i>
            <div v-if="dropdownOpen" class="dropdown-menu">
              <RouterLink to="/my-bookings">My Bookings</RouterLink>
              <RouterLink to="#" @click.prevent="showBookingModal = true">Third Party Book</RouterLink>
              <RouterLink to="/profile">Profile</RouterLink>
              <a href="#" @click.prevent="handleLogout">Logout</a>
            </div>
            <ThirdPartyBookingModal v-if="showBookingModal" @close="showBookingModal = false" />

          </div>
        </template>
        <template v-else>
          <RouterLink to="/login" class="btn btn-login">Login</RouterLink>
          <RouterLink to="/register" class="btn btn-signup">Signup</RouterLink>
        </template>
      </div>
    </div>
  </header>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import ThirdPartyBookingModal from '../ThirdPartyBookingModal.vue';

const dropdownOpen = ref(false);
const isLoggedIn = ref(false);
const userName = ref("");
const router = useRouter();
const showBookingModal = ref(false)

function toggleDropdown() {
  dropdownOpen.value = !dropdownOpen.value;
}

// ✅ Sync from localStorage once on mount
onMounted(() => {
  syncLoginStatus();
});

// ✅ A function that reads localStorage and updates reactive refs
function syncLoginStatus() {
  const token = localStorage.getItem("token");
  const userData = localStorage.getItem("userData");

   const guestToken = localStorage.getItem("auth_token"); // guest flow
  const guestEmail = localStorage.getItem("guest_email");

  if (token && userData) {
    isLoggedIn.value = true;
    userName.value = JSON.parse(userData).name || "Profile";
  } else if (guestToken && guestEmail) {
    isLoggedIn.value = true;
    userName.value = guestEmail; // For guests, show email
  } else {
    isLoggedIn.value = false;
    userName.value = "";
  }
}

function handleLogout() {
  localStorage.clear();
  isLoggedIn.value = false;
  userName.value = "";
  window.location.href = "/";

  router.push("/login");
}

// ✅ Expose syncLoginStatus for other components (optional)
window.syncHeader = syncLoginStatus;
</script>


<style scoped>
.header {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  z-index: 1000;
  background-color: white;
  border-bottom: 1px solid #eee;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 24px;
  flex-wrap: wrap;
}

.logo {
  font-size: 26px;
  font-weight: 700;
  color: #d70000;
  letter-spacing: 1px;
}

.nav-links {
  display: flex;
  gap: 28px;
  font-size: 17px;
  flex-wrap: wrap;
}

.nav-links a {
  text-decoration: none;
  color: #111;
  font-weight: 500;
}

.nav-links a.router-link-exact-active {
  color: #d70000;
  border-bottom: 2px solid #d70000;
  padding-bottom: 2px;
}

.header-buttons {
  display: flex;
  gap: 10px;
}

.btn {
  padding: 6px 18px;
  font-weight: 600;
  border-radius: 5px;
  font-size: 15px;
  transition: 0.3s ease;
  text-decoration: none;
}

.btn-login {
  background-color: #d70000;
  color: white;
  border: none;
}

.btn-signup {
  background-color: transparent;
  color: #d70000;
  border: 2px solid #d70000;
}

.profile-dropdown {
  position: relative;
  cursor: pointer;
  color: #d70000;
  font-weight: 600;
}

.profile-dropdown span {
  margin-right: 6px;
}

.arrow-down {
  border: solid #d70000;
  border-width: 0 2px 2px 0;
  display: inline-block;
  padding: 3px;
  transform: rotate(45deg);
  margin-top: 2px;
}

.dropdown-menu {
  position: absolute;
  top: 30px;
  right: 0;
  background: white;
  border: 1px solid #ddd;
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
  z-index: 10;
  min-width: 140px;
  padding: 8px 0;
  display: flex;
  flex-direction: column;
}

.dropdown-menu a {
  padding: 8px 16px;
  text-decoration: none;
  color: #333;
  font-size: 14px;
}

.dropdown-menu a:hover {
  background: #f6f6f6;
}
</style>
