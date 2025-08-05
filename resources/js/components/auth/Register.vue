<template>
  <form @submit.prevent="register" class="register-form">
    <h2>Register</h2>
    <input v-model="form.name" type="text" placeholder="Name" required />
    <input v-model="form.email" type="email" placeholder="Email" required />
    <input v-model="form.password" type="password" placeholder="Password" required />
    <input v-model="form.password_confirmation" type="password" placeholder="Confirm Password" required />
    <button type="submit">Register</button>
    <p v-if="error" style="color: red;">{{ error }}</p>
  </form>
</template>

<script>
import axios from 'axios';

export default {
  data() {
    return {
      form: {
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
      },
      error: null,
    };
  },
  methods: {
    async register() {
      try {
        await axios.post('/register', this.form);
        this.$router.push('/login');
      } catch (error) {
        this.error = error.response?.data?.errors
          ? Object.values(error.response.data.errors).flat().join(', ')
          : 'Registration failed';
        console.error(error);
      }
    },
  },
};
</script>

<style scoped>
/* [style unchanged from your original post] */
body {
  font-family: 'Arial', sans-serif;
  background: #f4f7fb;
  display: flex;
  justify-content: center;
  align-items: center;
  height: 100vh;
  margin: 0;
}

.register-form[data-v-3a3fbbcf] {
    background: #ffffff;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    width: 100%;
    max-width: 400px;
    text-align: center;
    box-sizing: border-box;
    position: relative;
    left: 50%;
    transform: translateX(-50%);
}

.register-form h2 {
  font-size: 28px;
  color: #333;
  margin-bottom: 20px;
  font-weight: 600;
}

.register-form input {
  width: 320px;
  padding: 12px 15px;
  margin: 12px 0;
  border-radius: 6px;
  border: 1px solid #ddd;
  background-color: #fafafa;
  font-size: 16px;
  color: #555;
  transition: all 0.3s ease;
}

.register-form input:focus {
  border-color: #5c6bc0;
  background-color: #fff;
  outline: none;
}

.register-form button {
  width: 100%;
  padding: 14px;
  background-color: #5c6bc0;
  color: #fff;
  border: none;
  border-radius: 6px;
  font-size: 16px;
  cursor: pointer;
  transition: background-color 0.3s ease;
}

.register-form button:hover {
  background-color: #3f4b8d;
}

.register-form input::placeholder {
  color: #bbb;
}

.register-form input:focus::placeholder {
  color: transparent;
}

/* Responsive Design */
@media (max-width: 480px) {
  .register-form {
    padding: 20px;
  }
  .register-form h2 {
    font-size: 24px;
  }
  .register-form button {
    padding: 12px;
  }
}
</style>
