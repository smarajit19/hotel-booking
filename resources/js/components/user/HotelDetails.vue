<template>
  <div class="hotel-details-container" v-if="hotel">
    <section class="hero-section">
      <div class="image-gallery">
        <img
          :src="selectedImage || hotel.cover_image || placeholderImage"
          alt="Hotel main image"
          class="main-image"
        />
        <div class="thumbnail-list">
          <img
            v-for="(img, index) in hotelImages"
            :key="index"
            :src="img"
            :alt="`Hotel image ${index + 1}`"
            :class="{ active: selectedImage === img }"
            @click="selectedImage = img"
            loading="lazy"
          />
        </div>
      </div>
      <div class="hero-info">
        <h1>{{ hotel.name }}</h1>
        <p class="location">{{ hotel.city }}, {{ hotel.state }}</p>
        <div class="rating">
          <span v-for="star in 5" :key="star" class="star">&#9733;</span>
          <span class="reviews">(120 Reviews)</span>
        </div>
        <button class="book-btn-room" @click="openRoomDetails">
          View Room Details
        </button>
      </div>

      <RoomDetailsModal
        :show="showRoomModal"
        :rooms="rooms"
        @close="closeRoomModal"
      />
    </section>

    <section class="details-section">
      <h2>Description</h2>
      <p>{{ hotel.description || "No description available." }}</p>
    </section>

    <section class="amenities-section">
      <h2>Amenities</h2>
      <ul>
        <li
          v-for="(amenity, idx) in hotel.amenities"
          :key="idx"
          class="amenity"
        >
          <svg
            class="check-icon"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            viewBox="0 0 24 24"
            xmlns="http://www.w3.org/2000/svg"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M5 13l4 4L19 7"
            ></path>
          </svg>
          {{ amenity }}
        </li>
      </ul>
    </section>

    <section class="contact-section">
      <h2>Contact Information</h2>
      <p><strong>Host Name:</strong> {{ hotel.host_name }}</p>
      <p>
        <strong>Phone:</strong>
        <a :href="`tel:${hotel.phone}`">{{ hotel.phone }}</a>
      </p>
      <p>
        <strong>Address:</strong> {{ hotel.address }}, {{ hotel.city }},
        {{ hotel.state }}, {{ hotel.pin_code }}
      </p>
    </section>

    <section class="booking-section">
      <button @click="bookNow" class="book-btn">Book Now</button>
    </section>

    <!-- other related hotels in same place -->
    <section class="related-hotels-section">
      <h2>Other Hotels Nearby</h2>
      <div class="related-hotels-slider">
        <div
          v-for="(related, idx) in relatedHotels"
          :key="idx"
          class="hotel-card"
        >
          <!-- ✅ Hotel Image -->
          <img
            :src="randomHotelImages[idx % randomHotelImages.length]"
            alt="Related Hotel Image"
            class="related-hotel-image"
          />

          <h3>{{ related.properties.name }}</h3>
          <p class="hotel-address">{{ related.properties.formatted }}</p>
          <div class="hotel-actions">
            <button @click="openModal(related, idx)">View Details</button>
            <button @click="bookRelated(related)">Book Now</button>
          </div>
        </div>
      </div>
    </section>

    <!-- End -->
  </div>

  <div v-else class="loading">Loading hotel details...</div>

  <!-- modal details -->
  <RelatedHotelModal
    v-if="selectedRelatedHotel"
    :hotel="selectedRelatedHotel"
    :image="selectedRelatedImage"
    @close="selectedRelatedHotel = null"
  />
</template>

<script>
import axios from "axios";
import RelatedHotelModal from "./RelatedHotelModal.vue";
import RoomDetailsModal from "../RoomDetailsModal.vue";

export default {
  name: "HotelDetails",
  components: {
    RelatedHotelModal,
    RoomDetailsModal,
  },
  data() {
    return {
      hotel: null,
      selectedImage: null,
      placeholderImage:
        "https://via.placeholder.com/800x450?text=No+Image+Available",
      relatedHotels: [],
      randomHotelImages: [
        "https://www.hotelprincemandarmoni.com/wp-content/uploads/2023/02/swimingpool.jpg",
        "https://images.luxuryescapes.com/q_auto:best,dpr_2.0/ky8oxwyu4et2iaamy63q",
        "https://www.justahotels.com/wp-content/uploads/2023/07/Best-Hotels-in-Manali-for-Family.jpg",
        "https://www.darjeeling-tourism.com/darj_i000678.jpg",
        "https://jodhpur.indanahotels.com/images/8a90795f4869dc2813568a62f16e3558.jpg",
        "https://kashmironline.net/wp-content/uploads/2022/05/Gulmarg-huts.jpg",
        "https://www.jacadatravel.com/_next/image/?url=https%3A%2F%2Fcdn.jacadatravel.com%2Fwp-content%2Fuploads%2F2016%2F09%2Faccommodation_photos__Udayan_Terrace_3WF.jpg&w=3840&q=100",
        "https://images.trvl-media.com/lodging/5000000/4800000/4791400/4791355/b4745524.jpg?impolicy=resizecrop&rw=575&rh=575&ra=fill",
        "https://images.trvl-media.com/lodging/98000000/97090000/97080400/97080320/dda1e580.jpg?impolicy=resizecrop&rw=575&rh=575&ra=fill",
        "https://assets.simplotel.com/simplotel/image/upload/x_68,y_0,w_1600,h_904,r_0/q_80,w_1600,dpr_1,f_auto,fl_progressive,c_limit/mayfair-spa-resort-casino-gangtok/G4_my5gly",
      ],
      selectedRelatedHotel: null,
      selectedRelatedImage: null,
      showRoomModal: false,
    };
  },

  computed: {
    hotelImages() {
      if (!this.hotel) return [];
      const images =
        this.hotel.rooms
          ?.flatMap((room) => room.images || [])
          .filter(Boolean) || [];

      if (this.hotel.cover_image) {
        images.unshift(this.hotel.cover_image);
      }

      return images.length ? images : [this.placeholderImage];
    },
  },

  async created() {
    const hotelId = this.$route.params.id;

    try {
      const response = await axios.get(`/properties/${hotelId}`);
      this.hotel = response.data;
      this.selectedImage = this.hotel.cover_image || this.placeholderImage;

      // Now load related hotels after current hotel is loaded
      await this.loadRelatedHotels();
    } catch (error) {
      console.error("Error loading hotel details:", error);
    }
  },

  methods: {
    bookNow() {
      if (this.hotel?.id) {
        this.$router.push(`/hotels/${this.hotel.id}/book`);
      }
    },
    async openRoomDetails() {
      try {
        const response = await axios.get(`/room-details/${this.hotel.id}`);
        this.rooms = response.data;
        this.showRoomModal = true;
      } catch (error) {
        console.error("Failed to load room details", error);
      }
    },
    closeRoomModal() {
      this.showRoomModal = false;
    },

    async loadRelatedHotels() {
      let lat = 21.6833;
      let lon = 87.55;

      try {
        const storedPlace = localStorage.getItem("selected_place");
        if (storedPlace) {
          const place = JSON.parse(storedPlace);
          if (place?.lat && place?.lon) {
            lat = Number(place.lat);
            lon = Number(place.lon);
          }
        }

        const geoapifyApi = `https://api.geoapify.com/v2/places?categories=accommodation.hotel&filter=circle:${lon},${lat},10000&limit=10&apiKey=f3dc4caf0cbc4367bad46e35a0f8018a`;
        const res = await axios.get(geoapifyApi, {
          headers: {
            // explicitly remove or exclude Authorization header
            Authorization: undefined,
          },
        });

        const currentHotelName = this.hotel?.name || "";

        this.relatedHotels = res.data.features.filter(
          (h) => h.properties.name !== currentHotelName
        );
      } catch (e) {
        console.error("Failed to load related hotels:", e);
      }
    },

    goToDetails(hotel) {
      this.$router.push({
        name: "HotelDetails",
        params: {
          id: encodeURIComponent(hotel.properties.name),
        },
      });
    },

    bookRelated(hotel) {
      this.$router.push({
        path: `/hotels/related-hotel-book-now`,
        query: {
          name: hotel.properties.name,
          address: hotel.properties.formatted,
          lat: hotel.properties.lat,
          lon: hotel.properties.lon,
        },
      });
    },

    openModal(hotel, idx) {
      this.selectedRelatedHotel = hotel;
      this.selectedRelatedImage =
        this.randomHotelImages[idx % this.randomHotelImages.length];
    },
  },
};
</script>


<style scoped>
.hotel-details-container {
  max-width: 900px;
  margin: 40px auto;
  font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
  color: #333;
  padding: 0 20px;
}

/* Hero Section */
.hero-section {
  display: flex;
  flex-wrap: wrap;
  gap: 30px;
  margin-bottom: 40px;
}

.image-gallery {
  flex: 1 1 400px;
  min-width: 280px;
}

.main-image {
  width: 100%;
  height: 320px;
  object-fit: cover;
  border-radius: 12px;
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
  margin-bottom: 12px;
  transition: transform 0.3s ease;
}
.main-image:hover {
  transform: scale(1.02);
}

.thumbnail-list {
  display: flex;
  gap: 12px;
  overflow-x: auto;
}

.thumbnail-list img {
  width: 70px;
  height: 50px;
  object-fit: cover;
  border-radius: 6px;
  cursor: pointer;
  opacity: 0.7;
  transition: opacity 0.25s ease;
  border: 2px solid transparent;
}
.thumbnail-list img.active,
.thumbnail-list img:hover {
  opacity: 1;
  border-color: #4f46e5;
}

/* Hero Info */
.hero-info {
  flex: 1 1 400px;
  min-width: 280px;
}

.hero-info h1 {
  font-size: 2.8rem;
  margin-bottom: 10px;
  color: #4f46e5;
}

.location {
  font-size: 1.2rem;
  color: #6b7280;
  margin-bottom: 12px;
}

.rating {
  font-size: 1.4rem;
  color: #fbbf24; /* amber-400 */
  display: flex;
  align-items: center;
  gap: 12px;
}

.star {
  color: #fbbf24;
  font-size: 1.8rem;
  user-select: none;
}

.reviews {
  font-size: 1rem;
  color: #6b7280;
}

/* Details Section */
.details-section {
  margin-bottom: 30px;
}

.details-section h2 {
  font-size: 1.8rem;
  color: #4f46e5;
  margin-bottom: 12px;
}

.details-section p {
  line-height: 1.6;
  font-size: 1rem;
  color: #4b5563;
}

/* Amenities Section */
.amenities-section {
  margin-bottom: 30px;
}

.amenities-section h2 {
  font-size: 1.8rem;
  color: #4f46e5;
  margin-bottom: 15px;
}

.amenities-section ul {
  list-style: none;
  padding: 0;
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
}

.amenity {
  background: #e0e7ff;
  color: #3730a3;
  padding: 8px 16px;
  border-radius: 30px;
  font-weight: 600;
  font-size: 0.95rem;
  display: flex;
  align-items: center;
  gap: 6px;
  user-select: none;
}

.check-icon {
  width: 18px;
  height: 18px;
  stroke: #4f46e5;
}

/* Contact Section */
.contact-section {
  margin-bottom: 40px;
}

.contact-section h2 {
  font-size: 1.8rem;
  color: #4f46e5;
  margin-bottom: 12px;
}

.contact-section p {
  font-size: 1rem;
  color: #4b5563;
  margin-bottom: 6px;
}

.contact-section a {
  color: #4f46e5;
  text-decoration: none;
}

.contact-section a:hover {
  text-decoration: underline;
}

/* Booking Section */
.booking-section {
  text-align: center;
  margin-bottom: 60px;
}

.book-btn {
  background-color: #4f46e5;
  color: white;
  font-weight: 700;
  font-size: 1.2rem;
  padding: 16px 48px;
  border: none;
  border-radius: 12px;
  cursor: pointer;
  box-shadow: 0 6px 16px rgba(79, 70, 229, 0.5);
  transition: background-color 0.3s ease;
}

.book-btn:hover {
  background-color: #3730a3;
}

/* Loading */
.loading {
  text-align: center;
  font-size: 1.2rem;
  color: #6b7280;
  margin-top: 60px;
}

/* related hotel css */
.related-hotels-section {
  margin-top: 60px;
}

.related-hotels-section h2 {
  font-size: 1.8rem;
  margin-bottom: 20px;
  color: #4f46e5;
}

.related-hotels-slider {
  display: flex;
  overflow-x: auto;
  gap: 20px;
  padding-bottom: 10px;
}

.hotel-card {
  flex: 0 0 auto;
  background-color: #f3f4f6;
  border-radius: 12px;
  padding: 20px;
  min-width: 260px;
  max-width: 300px;
  box-shadow: 0 6px 14px rgba(0, 0, 0, 0.08);
}

.hotel-card h3 {
  font-size: 1.2rem;
  margin-bottom: 10px;
  color: #111827;
}

.hotel-address {
  font-size: 0.95rem;
  color: #4b5563;
  margin-bottom: 15px;
}

.hotel-actions button {
  background-color: #4f46e5;
  color: white;
  font-size: 0.9rem;
  padding: 10px 14px;
  border: none;
  border-radius: 8px;
  margin-right: 10px;
  cursor: pointer;
  transition: background-color 0.3s ease;
}

.hotel-actions button:hover {
  background-color: #3730a3;
}

.book-btn-room {
  background: #6b73e2;
  color: #0071c2;
  padding: 10px 24px;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  border: 2px solid #fff;
  transition: 0.3s ease;
  color: white;
  margin-top: 14px;
}

.book-btn-room:hover {
  background: #005fa3;
  color: white;
  border-color: #005fa3;
}


.related-hotels-section {
  /* Optional: Set a fixed height for the entire section */
  height: 522px;  /* Adjust the height as per your needs */
  overflow: hidden;
}

.related-hotels-slider {
  display: flex;
  overflow-x: auto;
  gap: 16px; /* Adds some space between hotel cards */
}

.hotel-card {
  width: 250px; /* Fixed width for each hotel card */
  height: 373px; /* Fixed height for each hotel card */
  overflow: hidden; /* Hide overflowed content if any */
  border: 1px solid #ddd; /* Optional: for better card visibility */
  border-radius: 8px; /* Optional: for rounded corners */
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.related-hotel-image {
  width: 100%;
  height: 200px; /* Set a fixed height for the hotel image */
  object-fit: cover; /* Ensures the image covers the area without distortion */
}

.hotel-actions {
  display: flex;
  justify-content: space-between;
  align-items: center; /* Ensures buttons are centered vertically */
  padding: 8px;
  gap: 8px; /* Adds space between buttons */
}

button {
  padding: 8px 16px;
  background-color: #007bff;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 14px; /* Adjust font size */
  text-align: center; /* Center text within button */
  min-width: 100px; /* Ensures the buttons have a minimum width */
  display: inline-block; /* Makes buttons inline-block */
  box-sizing: border-box; /* Ensures padding and width are correctly calculated */
}

button:hover {
  background-color: #0056b3;
}

</style>
