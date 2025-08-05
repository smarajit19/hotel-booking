<template>
  <div>
    <!-- Show user header only if role is 3 or no role (guest) -->
    <UserHeader v-if="showUserHeader" />

    <!-- The page content -->
    <router-view />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import UserHeader from './user/layout/UserHeader.vue';

// 1️⃣ reactive role ref
const role = ref(null);

// 2️⃣ load it once on mount
onMounted(() => {
  role.value = Number(localStorage.getItem('userRole')) || null;
});

// 3️⃣ keep it in‑sync when login/logout changes localStorage
window.addEventListener('storage', (ev) => {
  if (ev.key === 'userRole') {
    role.value = Number(ev.newValue) || null;
  }
});

// 4️⃣ expose a manual helper so login() can trigger sync immediately
window.setUserRole = (newRole) => {
  role.value = Number(newRole) || null;
};

// 5️⃣ computed flag
const showUserHeader = computed(() => role.value !== 1 && role.value !== 2 && role.value !== 4);
</script>
