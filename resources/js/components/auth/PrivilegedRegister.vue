<template>
  <form @submit.prevent="register" class="register-form">
    <h2>Privileged Register</h2>

    <input v-model="form.name" type="text" placeholder="Name" required />
    <input v-model="form.email" type="email" placeholder="Email" required />

    <select v-model="form.role" required>
      <option value="">Select Role</option>
      <option value="1">Admin</option>
      <option value="2">Vendor</option>
    </select>

    <input
      v-model="form.password"
      type="password"
      placeholder="Password"
      required
    />
    <input
      v-model="form.password_confirmation"
      type="password"
      placeholder="Confirm Password"
      required
    />

    <button type="submit">Register</button>
    <p v-if="error" style="color: red">{{ error }}</p>
  </form>
</template>

<script>
import axios from "axios";

export default {
  name: "PrivilegedRegister",
  data() {
    return {
      form: {
        name: "",
        email: "",
        role: "",
        password: "",
        password_confirmation: "",
      },
      error: null,
    };
  },
  mounted() {
    const validSlug = import.meta.env.VITE_PRIVILEGED_REGISTER_SLUG;
    const routeSlug = this.$route.params.slug;

    if (routeSlug !== validSlug) {
      alert("Unauthorized access");
      this.$router.push("/");
    }
  },
  methods: {
    async register() {
      try {
        // 👇 This is the secure, hard-to-guess URL
        const validSlug = import.meta.env.VITE_PRIVILEGED_REGISTER_SLUG;
        await axios.post(`/register/${validSlug}`, this.form);
        alert("Account created!");
        this.$router.push("/login");
      } catch (err) {
        this.error = err.response?.data?.errors
          ? Object.values(err.response.data.errors).flat().join(", ")
          : "Registration failed";
        console.error(err);
      }
    },
  },
};
</script>

<style scoped>
.register-form {
  max-width: 480px;
  margin: 60px auto;
  padding: 32px;
  border-radius: 12px;
  background: #ffffff;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
  transition: box-shadow 0.3s ease;
}

.register-form:hover {
  box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
}

.register-form h2 {
  font-size: 26px;
  font-weight: 600;
  color: #2e2e2e;
  margin-bottom: 24px;
  text-align: center;
}

.register-form input,
.register-form select {
  width: 100%;
  padding: 14px 16px;
  margin: 10px 0;
  font-size: 15px;
  color: #333;
  background-color: #f9f9f9;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  transition: border-color 0.3s ease, background-color 0.3s ease;
  box-sizing: border-box;
}

.register-form input:focus,
.register-form select:focus {
  outline: none;
  border-color: #4f46e5;
  background-color: #fff;
}

.register-form button {
  width: 100%;
  padding: 14px;
  margin-top: 12px;
  background: #4f46e5;
  color: #fff;
  border: none;
  border-radius: 8px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.3s ease;
}

.register-form button:hover {
  background: #3730a3;
}

.register-form p {
  margin-top: 16px;
  font-size: 14px;
  text-align: center;
}

/* ✅ Responsive for Mobile Devices */
@media (max-width: 600px) {
  .register-form {
    padding: 24px;
    margin: 40px 16px;
  }

  .register-form h2 {
    font-size: 22px;
  }

  .register-form input,
  .register-form select {
    padding: 12px;
    font-size: 14px;
  }

  .register-form button {
    padding: 12px;
    font-size: 15px;
  }
}
</style>
