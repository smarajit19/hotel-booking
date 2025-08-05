<template>
  <div class="layout-wrapper">
    <!-- Header -->
    <Header />

    <!-- Sidebar Navigation -->
    <Nav />

    <!-- Main Content -->
    <main class="content-area">
      <div class="property-list">
        <h2>All Properties</h2>
        <div v-if="properties.length" class="grid">
          <div
            v-for="property in properties"
            :key="property.id"
            class="property-card"
          >
            <img
              :src="
                property.cover_image
                  ? property.cover_image
                  : 'https://via.placeholder.com/300x200?text=No+Image'
              "
              alt="Property Image"
            />
            <h3>{{ property.name }}</h3>
            <p class="city">{{ property.city }}</p>
            <p class="price">₹{{ Number(property.average_price).toFixed(2) }} / Night</p>
            <router-link :to="`/properties/${property.id}`" class="details-link"
              >View Details</router-link
            >
            <!-- Approve Button (conditionally shown) -->
            <button
              v-if="showApproveButton(property)"
              class="approve-btn"
              @click="approveProperty(property)"
            >
              Approve
            </button>
          </div>
        </div>
        <div v-else class="no-properties">
          <p>No properties found.</p>
        </div>
      </div>
    </main>

    <!-- Footer -->
    <Footer />
  </div>
</template>

<script>
import axios from "axios";
import Header from "@/components/layout/Header.vue";
import Nav from "@/components/layout/Nav.vue";
import Footer from "@/components/layout/Footer.vue";

axios.defaults.baseURL = "http://localhost:8000/api";

export default {
  name: "AllProperties",
  components: {
    Header,
    Nav,
    Footer,
  },
  data() {
    return {
      properties: [],
      userRole: null,
    };
  },
  mounted() {
    this.userRole = parseInt(localStorage.getItem("userRole")); // get user role
    this.fetchProperties();
  },
  methods: {
    async fetchProperties() {
      try {
        const response = await axios.get("/properties");
        this.properties = response.data;
      } catch (error) {
        console.error("Failed to fetch properties:", error);
      }
    },
    showApproveButton(property) {
      return (
        (this.userRole === 1 || this.userRole === 4) &&
        property.is_approved !== 1
      );
    },
    async approveProperty(property) {
      try {
        await axios.post(`/properties/${property.id}/approve`);
        property.is_approved = 1; // update local UI without reload
      } catch (error) {
        console.error("Approval failed:", error);
      }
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
.content-area {
  margin-left: 250px; /* equal to nav width */
  flex: 1;
  max-width: calc(100% - 250px);
  background: #fff;
  padding: 0px 30px;
  margin-top: 2px; /* header height */
  border-radius: 10px;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
  font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
}

/* Property List Styles */
.property-list {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 20px;
  font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
}
.property-list h2 {
  font-size: 2rem;
  margin-bottom: 24px;
  color: #2c3e50;
  text-align: center;
}

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 24px;
}
.property-card {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 4px 15px rgb(0 0 0 / 0.1);
  padding: 16px;
  transition: box-shadow 0.3s ease;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}
.property-card:hover {
  box-shadow: 0 8px 25px rgb(0 0 0 / 0.15);
}
.property-card img {
  width: 100%;
  height: 180px;
  object-fit: cover;
  border-radius: 10px;
  margin-bottom: 12px;
  user-select: none;
}
.property-card h3 {
  font-size: 1.25rem;
  margin: 8px 0 4px;
  color: #34495e;
  font-weight: 600;
}
.property-card .city {
  font-size: 1rem;
  color: #7f8c8d;
  margin-bottom: 4px;
}
.property-card .price {
  font-weight: 700;
  font-size: 1.1rem;
  color: #27ae60;
  margin-bottom: 12px;
}
.details-link {
  padding: 8px 18px;
  background-color: #3498db;
  color: white;
  border-radius: 6px;
  text-decoration: none;
  font-weight: 600;
  transition: background-color 0.3s ease;
}
.details-link:hover {
  background-color: #2980b9;
}
.no-properties {
  text-align: center;
  font-size: 1.2rem;
  color: #bdc3c7;
  margin-top: 40px;
}

.approve-btn {
  margin-top: 10px;
  background-color: #2ecc71;
  border: none;
  padding: 8px 14px;
  color: white;
  font-weight: bold;
  border-radius: 6px;
  cursor: pointer;
  transition: background-color 0.3s ease;
}
.approve-btn:hover {
  background-color: #27ae60;
}

</style>
