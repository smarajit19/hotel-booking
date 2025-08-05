<template>
  <div class="layout-wrapper">
    <Nav />
    <div class="main-content-area">
      <Header />
      <main class="content">
        <div class="hotel-form-container">
          <h2>Add Room Images</h2>

          <form @submit.prevent="submitHotel" class="hotel-form">
            <label>
              Name:
              <input v-model="form.name" required placeholder="Hotel name" />
            </label>

            <label>
              Bed Type:
              <select v-model="form.bedType" required>
                <option value="">Select</option>
                <option value="SG">Single</option>
                <option value="DB">Double</option>
                <option value="DX">Delux</option>
                <option value="KC">Kitchen</option>
                <option value="DR">Dormetory</option>
              </select>
            </label>

            <label>
              Images:
              <input type="file" multiple @change="handleImageUpload" />
            </label>

            <div class="preview-container">
              <div v-for="(img, i) in previews" :key="i" class="img-preview">
                <img :src="img" />
              </div>
            </div>

            <button type="submit">Submit Hotel</button>
          </form>
        </div>
      </main>
      <Footer />
    </div>
  </div>
</template>

<script>
import axios from "axios";
import Nav from "@/components/layout/Nav.vue";
import Header from "@/components/layout/Header.vue";
import Footer from "@/components/layout/Footer.vue";

axios.defaults.baseURL = "http://localhost:8000/api";

export default {
  name: "AddHotel",
  components: { Nav, Header, Footer },
  data() {
    return {
      form: {
        name: "",
        bedType: "",
      },
      images: [],
      previews: [],
    };
  },
  methods: {
    handleImageUpload(event) {
      this.images = Array.from(event.target.files);
      this.previews = this.images.map((file) => URL.createObjectURL(file));
    },
    async submitHotel() {
      const token = localStorage.getItem("token");
      if (!token) {
        alert("Please login");
        return this.$router.push("/login");
      }

      const formData = new FormData();
      formData.append("name", this.form.name);
      formData.append("bed_type", this.form.bedType);
      this.images.forEach((img, i) => {
        formData.append("images[]", img);
      });

      try {
        await axios.post("/room/images", formData, {
          headers: {
            Authorization: `Bearer ${token}`,
            "Content-Type": "multipart/form-data",
          },
        });
        alert("Images added successfully");
        this.$router.push("/hotels");
      } catch (err) {
        console.error(err.response?.data || err.message);
        alert("Failed to upload hotel");
      }
    },
  },
};
</script>

<style scoped>
.hotel-form-container {
  max-width: 600px;
  margin: auto;
  background: #fff;
  padding: 30px;
  border-radius: 10px;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
}

.hotel-form label {
  display: flex;
  flex-direction: column;
  margin-bottom: 16px;
  font-weight: 500;
}

.hotel-form input,
.hotel-form select {
  padding: 10px;
  border-radius: 6px;
  border: 1px solid #ccc;
}

.preview-container {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  margin-top: 10px;
}

.img-preview img {
  height: 80px;
  width: 80px;
  object-fit: cover;
  border-radius: 6px;
  border: 1px solid #ddd;
}
</style>
