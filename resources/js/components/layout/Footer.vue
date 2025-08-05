<template>
  <footer class="footer">
    <p>&copy; {{ new Date().getFullYear() }} Booking Portal. All rights reserved.</p>
  </footer>
</template>

<script>
export default {
  name: 'Footer'
};
</script>

<style scoped>
.footer {
  background-color: #f3f4f6;
  color: #4b5563;
  padding: 16px;
  text-align: center;
  font-size: 14px;
  border-top: 1px solid #e5e7eb;
}
</style>
