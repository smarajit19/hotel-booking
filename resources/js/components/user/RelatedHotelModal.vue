<template>
  <div class="modal-overlay" @click.self="close">
    <div class="modal-content">
      <button class="close-button" @click="close">×</button>

      <img
        v-if="image"
        :src="image"
        alt="Hotel Image"
        class="hotel-modal-image"
      />

      <h2 class="hotel-name">{{ hotel.properties.name }}</h2>

      <p class="hotel-address">{{ hotel.properties.formatted }}</p>

      <div class="features">
        <div class="feature"><i class="icon">📶</i> Free Wi-Fi</div>
        <div class="feature">
          <i class="icon">🍳</i> Complimentary Breakfast
        </div>
        <div class="feature"><i class="icon">🛏️</i> Comfortable Bedding</div>
        <div class="feature"><i class="icon">📍</i> Great Location</div>
      </div>

      <div class="details">
        <p><strong>City:</strong> {{ hotel.properties.city || "N/A" }}</p>
        <p><strong>State:</strong> {{ hotel.properties.state || "N/A" }}</p>
        <p><strong>Country:</strong> {{ hotel.properties.country || "N/A" }}</p>
        <p><strong>Street:</strong> {{ hotel.properties.street || "N/A" }}</p>
        <p>
          <strong>Postal Code:</strong> {{ hotel.properties.postcode || "N/A" }}
        </p>
        <p><strong>Latitude:</strong> {{ hotel.properties.lat }}</p>
        <p><strong>Longitude:</strong> {{ hotel.properties.lon }}</p>
      </div>

      <a
        v-if="hotel.properties.datasource?.url"
        :href="hotel.properties.datasource.url"
        target="_blank"
        class="osm-link"
        >🌐 View on OpenStreetMap</a
      >
    </div>
  </div>
</template>

<script>
export default {
  name: "RelatedHotelModal",
  props: {
    hotel: Object,
    image: String,
  },
  emits: ["close"],
  methods: {
    close() {
      this.$emit("close");
    },
  },
};
</script>

<style scoped>
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(17, 24, 39, 0.7);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 10000;
}

.modal-content {
  background: #ffffff;
  padding: 30px;
  width: 90%;
  max-width: 550px;
  border-radius: 14px;
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
  position: relative;
  max-height: 85vh;
  overflow-y: auto;
  font-family: "Segoe UI", sans-serif;
}

.hotel-modal-image {
  width: 100%;
  height: 200px;
  object-fit: cover;
  border-radius: 12px;
  margin-bottom: 20px;
}

.close-button {
  position: absolute;
  top: 14px;
  right: 18px;
  font-size: 1.7rem;
  background: none;
  border: none;
  color: #6b7280;
  cursor: pointer;
  transition: color 0.3s ease;
}

.close-button:hover {
  color: #111827;
}

.hotel-name {
  font-size: 1.8rem;
  color: #1f2937;
  margin-bottom: 5px;
  font-weight: 600;
}

.hotel-address {
  color: #4b5563;
  margin-bottom: 18px;
  font-size: 0.95rem;
}

.features {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 20px;
}

.feature {
  background-color: #f3f4f6;
  padding: 8px 14px;
  border-radius: 9999px;
  font-size: 0.88rem;
  color: #1f2937;
  display: flex;
  align-items: center;
  gap: 6px;
}

.icon {
  font-size: 1rem;
}

.details p {
  margin: 6px 0;
  font-size: 0.92rem;
  color: #374151;
}

.osm-link {
  display: inline-block;
  margin-top: 16px;
  color: #2563eb;
  text-decoration: underline;
  font-weight: 500;
}
</style>
