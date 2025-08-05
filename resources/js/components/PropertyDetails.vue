<template>
  <div class="layout-wrapper">
    <!-- Header -->
    <Header />

    <!-- Sidebar Navigation -->
    <Nav />
    <!-- Main Content -->
    <main class="content-area">
      <div v-if="property" class="property-container">
        <!-- Cover Image -->
        <img
          :src="
            property.cover_image && property.cover_image.length
              ? property.cover_image
              : 'https://via.placeholder.com/1000x500?text=No+Image+Available'
          "
          alt="Cover"
          class="cover-img"
        />

        <!-- Property Title -->
        <div class="section">
          <h1>{{ property.name || "Luxury Hotel Stay" }}</h1>
          <p class="location">
            <i class="fas fa-map-marker-alt"></i>
            {{ property.city || "Unknown City" }}, {{ property.state }}
          </p>
        </div>

        <!-- Property Info Box -->
        <div class="info-grid">
          <div class="info-item">
            <strong>🏨 Property Type:</strong>
            {{ property.property_type || "Hotel" }}
          </div>
          <div class="info-item">
            <strong>👤 Host:</strong> {{ property.host_name || "N/A" }}
          </div>
          <div class="info-item">
            <strong>📍 Address:</strong> {{ property.address }},
            {{ property.city }}, {{ property.state }} - {{ property.pin_code }}
          </div>
          <div class="info-item">
            <strong>📞 Phone:</strong> {{ property.phone || "N/A" }}
          </div>
          <div class="info-item">
            <strong>👥 Max Guests:</strong> {{ property.max_guests || 2 }}
          </div>
          <div class="info-item">
            <strong>🕒 Check-In:</strong>
            {{ property.check_in_time || "12:00 PM" }}
          </div>
          <div class="info-item">
            <strong>🕕 Check-Out:</strong>
            {{ property.check_out_time || "11:00 AM" }}
          </div>
          <div class="info-item">
            <strong>🍽️ Meals:</strong>
            {{ property.meals_provided || "Breakfast Only" }}
          </div>
          <div class="info-item">
            <strong>🧭 Nearby:</strong>
            {{ property.nearby_landmarks || "Beach, Market" }}
          </div>
          <div class="info-item">
            <strong>📍 Lat/Lon:</strong> {{ property.lat }}, {{ property.lon }}
          </div>
        </div>

        <div class="tag-wrapper">
          <div class="tag-section">
            <p class="tag-title">💳 Payment Options:</p>
            <div class="tag-container">
              <span
                class="tag"
                v-for="option in property.payment_options"
                :key="option"
                >{{ option }}</span
              >
            </div>
          </div>

          <div class="tag-section">
            <p class="tag-title">🚖 Transport Options:</p>
            <div class="tag-container">
              <span
                class="tag"
                v-for="option in property.transport_options"
                :key="option"
                >{{ option }}</span
              >
            </div>
          </div>
        </div>

        <!-- Amenities -->
        <div class="section">
          <h3>Amenities</h3>
          <ul class="amenities">
            <li
              v-for="(item, index) in property.amenities || [
                'WiFi',
                'Parking',
                'Pool',
              ]"
              :key="index"
            >
              ✅ {{ item }}
            </li>
          </ul>
        </div>

        <!-- Highlights -->
        <div class="highlights">
          <h3>Top Features</h3>
          <ul>
            <li>✔️ Free WiFi</li>
            <li>✔️ Swimming Pool</li>
            <li>✔️ Breakfast Included</li>
            <li>✔️ Family Rooms</li>
            <li>✔️ Sea View</li>
          </ul>
        </div>

        <!-- Description -->
        <div class="section">
          <h3>About This Property</h3>
          <p>
            {{
              property.description ||
              "Comfortable and centrally located property perfect for a relaxed vacation or business stay."
            }}
          </p>
        </div>

        <!-- Booking -->
        <div class="booking-bar">
          <span
            ><strong>Price:</strong> ₹{{
              Number(property.average_price).toFixed(2) || "0.00"
            }}/night</span
          >
          <button class="book-btn" @click="openRoomDetails">
            View Room Details
          </button>
        </div>

        <!-- Modal Component -->
        <RoomDetailsModal
          :show="showRoomModal"
          :rooms="rooms"
          @close="closeRoomModal"
        />

        <!-- Back Button -->
        <router-link to="/properties" class="back-link"
          >← Back to Listings</router-link
        >
      </div>
    </main>
    <!-- Footer -->
    <Footer />
  </div>
</template>

<script>
import axios from "axios";
import Header from "@/components/layout/Header.vue";
import RoomDetailsModal from "./RoomDetailsModal.vue";
import Nav from "@/components/layout/Nav.vue";
import Footer from "@/components/layout/Footer.vue";

axios.defaults.baseURL = "http://localhost:8000/api";

export default {
  components: {
    Header,
    Nav,
    Footer,
    RoomDetailsModal,
  },
  data() {
    return {
      property: null,
      showRoomModal: false,
      rooms: [],
    };
  },
  async mounted() {
    try {
      const id = this.$route.params.id;
      const response = await axios.get(`/properties/${id}`);
      this.property = response.data;
    } catch (error) {
      console.error("Failed to fetch property:", error);
    }
  },
  methods: {
    async openRoomDetails() {
      try {
        const response = await axios.get(`/room-details/${this.property.id}`);
        this.rooms = response.data;
        this.showRoomModal = true;
      } catch (error) {
        console.error("Failed to load room details", error);
      }
    },
    closeRoomModal() {
      this.showRoomModal = false;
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

.property-container {
  max-width: 1100px;
  margin: 40px auto;
  padding: 20px;
  font-family: "Segoe UI", sans-serif;
  color: #333;
  background: #fdfdfd;
  border-radius: 12px;
  box-shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
}

.cover-img {
  width: 100%;
  height: 450px;
  object-fit: cover;
  border-radius: 10px;
  margin-bottom: 24px;
}

.section {
  margin-bottom: 24px;
}

.section h1 {
  font-size: 2.2rem;
  margin-bottom: 10px;
  color: #1a1a1a;
}

.location {
  color: #666;
  font-size: 1rem;
  margin-bottom: 8px;
}

.info-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(270px, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.info-item {
  background: #f4f6fa;
  padding: 12px 18px;
  border-radius: 8px;
  border: 1px solid #e0e4ec;
  font-size: 0.95rem;
}

.amenities {
  list-style: none;
  padding: 0;
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.amenities li {
  background: #e6f2ff;
  padding: 6px 12px;
  border-radius: 6px;
  font-size: 0.9rem;
  color: #004080;
}

.booking-bar {
  background: #0071c2;
  color: white;
  padding: 16px;
  border-radius: 8px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 1.1rem;
  margin-bottom: 24px;
}

.book-btn {
  background: #fff;
  color: #0071c2;
  padding: 10px 24px;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  border: 2px solid #fff;
  transition: 0.3s ease;
}

.book-btn:hover {
  background: #005fa3;
  color: white;
  border-color: #005fa3;
}

.back-link {
  display: inline-block;
  color: #0071c2;
  font-weight: bold;
  text-decoration: none;
  margin-top: 10px;
}

.back-link:hover {
  text-decoration: underline;
}

.highlights {
  background: linear-gradient(135deg, #f0f4ff, #ffffff);
  padding: 20px 24px;
  border-radius: 12px;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.06);
  margin-bottom: 30px;
  border-left: 5px solid #0071c2;
  transition: all 0.3s ease;
}

.highlights:hover {
  transform: scale(1.01);
}

.highlights h3 {
  font-size: 1.5rem;
  color: #0071c2;
  margin-bottom: 12px;
  font-weight: 600;
  border-bottom: 2px dashed #0071c2;
  padding-bottom: 6px;
}

.highlights ul {
  list-style: none;
  padding: 0;
  margin: 0;
}

.highlights ul li {
  font-size: 1.1rem;
  padding: 10px 0;
  color: #333;
  border-bottom: 1px dashed #e1e1e1;
  display: flex;
  align-items: center;
  gap: 10px;
  transition: color 0.3s ease;
}

.highlights ul li:last-child {
  border-bottom: none;
}

.highlights ul li::before {
  content: "🌟";
  font-size: 1.2rem;
  color: #0071c2;
}

.tag-section {
  margin: 20px 0;
}

.tag-title {
  font-weight: 600;
  color: #2c3e50;
  margin-bottom: 8px;
}

.tag-container {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.tag {
  background-color: #0071c2;
  color: white;
  padding: 6px 12px;
  border-radius: 16px;
  font-size: 0.95rem;
  text-transform: capitalize;
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

.tag-wrapper {
  display: flex;
  justify-content: space-between;
  gap: 40px;
  flex-wrap: wrap;
  margin: 20px 0;
}

.tag-section {
  flex: 1;
  min-width: 250px;
}

.tag-title {
  font-weight: 600;
  color: #2c3e50;
  margin-bottom: 8px;
}

.tag-container {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.tag {
  background-color: #0071c2;
  color: white;
  padding: 6px 12px;
  border-radius: 16px;
  font-size: 0.95rem;
  text-transform: capitalize;
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

.layout-wrapper {
  display: flex;
  min-height: 100vh;
}

/* Sidebar Nav */
nav {
  width: 250px;
  background-color: #1f2937;
  min-height: 100vh;
  padding-top: 20px;
  color: white;
  position: fixed;
  top: 0;
  left: 0;
  z-index: 10;
}
</style>
