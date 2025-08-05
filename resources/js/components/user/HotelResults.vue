<template>
  <div class="results-container">
    <h2 class="heading">Search Results for "{{ $route.query.city }}"</h2>

    <!-- Hotel Cards -->
    <section class="results-list">
      <div v-for="hotel in hotels" :key="hotel.id" class="hotel-card">
        <img :src="hotel.cover_image" alt="Hotel Cover" />
        <div class="card-info">
          <h3>{{ hotel.name }}</h3>
          <p class="location">{{ hotel.city }}, {{ hotel.state }}</p>
          <p class="desc">
            {{
              hotel.description
                ? hotel.description.slice(0, 100)
                : "No description available"
            }}...
          </p>

          <router-link :to="`/hotels/${hotel.id}`" class="view-btn">
            View Details
          </router-link>
        </div>
      </div>
    </section>
  </div>
</template>

<script>
import axios from "axios";

export default {
  name: "HotelResults",
  data() {
    return {
      hotels: [],
    };
  },
  async mounted() {
    try {
      const { city, check_in, check_out, guests } = this.$route.query;
      // Retrieve lat/lon from localStorage (if available)
      const storedPlace = JSON.parse(
        localStorage.getItem("selected_place") || "{}"
      );
      const lat = storedPlace.lat;
      const lon = storedPlace.lon;
      console.log(lat, lon, ">>>>");
      const response = await axios.get("/hotels/search", {
        params: { city, check_in, check_out, guests, lat, lon },
      });
      this.hotels = response.data.properties || [];
      console.log(this.hotels,'hotels>>>>>');
    } catch (error) {
      console.error("Error fetching hotels:", error);
    }
  },
};
</script>

<style scoped>
.results-container {
  max-width: 1200px;
  margin: 40px auto;
  padding: 0 20px;
  font-family: "Segoe UI", sans-serif;
}

.heading {
  font-size: 26px;
  margin-bottom: 24px;
  text-align: center;
}

.results-list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
  gap: 20px;
}

.hotel-card {
  background: white;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
  display: flex;
  flex-direction: column;
  transition: transform 0.3s ease;
}

.hotel-card:hover {
  transform: translateY(-6px);
}

.hotel-card img {
  width: 100%;
  height: 200px;
  object-fit: cover;
}

.card-info {
  padding: 16px;
}

.card-info h3 {
  font-size: 20px;
  margin-bottom: 6px;
}

.location {
  font-size: 14px;
  color: #6b7280;
  margin-bottom: 10px;
}

.desc {
  font-size: 15px;
  color: #4b5563;
  margin-bottom: 12px;
  height: 48px;
  overflow: hidden;
}

.view-btn {
  display: inline-block;
  padding: 10px 16px;
  background-color: #4f46e5;
  color: white;
  text-align: center;
  border-radius: 8px;
  font-weight: 600;
  text-decoration: none;
  transition: background-color 0.3s ease;
}

.view-btn:hover {
  background-color: #3730a3;
}
</style>
