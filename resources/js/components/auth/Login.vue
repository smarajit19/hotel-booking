<template>
  <form @submit.prevent="login" class="login-form">
    <h2>Login</h2>
    <input v-model="form.email" type="email" placeholder="Email" required />
    <input
      v-model="form.password"
      type="password"
      placeholder="Password"
      required
    />
    <button type="submit">Login</button>
  </form>
</template>

<script>
import axios from "axios";
export default {
  data() {
    return {
      form: {
        email: "",
        password: "",
      },
      error: null,
    };
  },
  mounted() {
    const savedEmail = localStorage.getItem("loginRedirectEmail");
    if (savedEmail) {
      this.form.email = savedEmail;
      localStorage.removeItem("loginRedirectEmail"); // optional cleanup
    }
  },
  methods: {
    async login() {
      try {
        /* 1️⃣  Credentials → token */
        const {
          data: { token },
        } = await axios.post("/login", this.form);

        /* 2️⃣  Persist token + axios header */
        localStorage.setItem("token", token);
        axios.defaults.headers.common.Authorization = `Bearer ${token}`;

        /* 3️⃣  Get user object */
        const { data: user } = await axios.get("/user");
        const role = user.role;

        /* 4️⃣  Save user + role */
        localStorage.setItem("userData", JSON.stringify(user));
        localStorage.setItem("userRole", role);

        /* 5️⃣  Notify header / other tabs */
        window.setUserRole?.(role); // 🔄 reactive update
        window.dispatchEvent(
          new StorageEvent("storage", {
            // optional cross‑tab sync
            key: "userRole",
            newValue: String(role),
          })
        );

        if (typeof window.syncHeader === "function") {
          window.syncHeader();
        }

        /* 6️⃣  Booking‑flow redirect */
        const redirectPath = localStorage.getItem("postLoginRedirect");
        if (redirectPath) {
          localStorage.removeItem("postLoginRedirect");
          return this.$router.push(redirectPath);
        }

        /* 7️⃣  Default redirect by role */
        const ROLE_USER = 3;
        this.$router.push(role === ROLE_USER ? "/" : "/dashboard");
      } catch (error) {
        this.error = error.response?.data?.message || "Login failed";
        console.error("Login error:", error);
      }
    },
  },
};
</script>

<style scoped>
.login-form {
  max-width: 350px;
  margin: 60px auto;
  padding: 30px 25px;
  border: 1px solid #ddd;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
}

.login-form h2 {
  text-align: center;
  margin-bottom: 20px;
  color: #333;
}

.login-form input {
  width: 100%;
  padding: 12px 15px;
  margin-bottom: 15px;
  border: 1px solid #ccc;
  border-radius: 4px;
  font-size: 16px;
  box-sizing: border-box;
  transition: border-color 0.3s ease;
}

.login-form input:focus {
  outline: none;
  border-color: #4a90e2;
  box-shadow: 0 0 5px rgba(74, 144, 226, 0.5);
}

.login-form button {
  width: 100%;
  padding: 12px;
  background-color: #4a90e2;
  color: white;
  font-size: 16px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  transition: background-color 0.3s ease;
}

.login-form button:hover {
  background-color: #357abd;
}

.error-msg {
  color: #e53e3e;
  text-align: center;
  margin-top: 10px;
}
</style>
