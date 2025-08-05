<template>
  <div v-if="show" class="modal-overlay" @click.self="close">
    <div class="modal-content">
      <h2 class="modal-title">🛏️ Room Details</h2>

      <div v-if="rooms.length" class="room-list">
        <div class="room-card" v-for="room in rooms" :key="room.id">
          <div class="room-header">
            <span class="room-no">Room #{{ room.room_no }}</span>
            <span
              class="availability"
              :class="{
                available: room.is_available,
                booked: !room.is_available,
              }"
            >
              {{ room.is_available ? "Available" : "Booked" }}
            </span>
          </div>
          <div class="room-info">
            <p>
              <strong>🛌 Bed Type:</strong> {{ getBedLabel(room.bed_type) }}
            </p>
            <p><strong>👥 Max Guests:</strong> {{ room.max_guest }}</p>
          </div>

          <!-- 📅 Check Availability Button -->
          <div class="room-actions">
            <button class="availability-btn" @click="checkAvailability(room)">
              📅 Check Availability
            </button>
          </div>
        </div>
      </div>

      <div v-else class="no-data">
        <p>No room details found for this property.</p>
      </div>

      <button class="close-btn" @click="close">Close</button>

      <!-- Calendar Modal -->
      <CalendarAvailabilityModal
        v-if="showCalendarModal"
        :show="showCalendarModal"
        :room="selectedRoom"
        :unavailableDates="unavailableDates"
        @close="closeCalendarModal"
      />
    </div>
  </div>
</template>

<script>
import CalendarAvailabilityModal from "./CalendarAvailabilityModal.vue";
import axios from "axios";

export default {
  name: "RoomDetailsModal",
  components: { CalendarAvailabilityModal },
  props: {
    show: Boolean,
    rooms: Array,
  },
  emits: ["close"],
  data() {
    return {
      selectedRoom: null,
      showCalendarModal: false,
      unavailableDates: [],
    };
  },
  methods: {
    close() {
      this.$emit("close");
    },
    getBedLabel(code) {
      const types = {
        SG: "Single Bed",
        DB: "Double Bed",
        DX: "Deluxe Bed",
        K: "King Size",
        Q: "Queen Size",
      };
      return types[code] || code;
    },
    async checkAvailability(room) {
      this.selectedRoom = room;
      this.showCalendarModal = true;

      try {
        const response = await axios.get(`/rooms/${room.id}/availability`);
        console.log(response.data)
        this.unavailableDates = response.data.unavailable_dates || [];
      } catch (error) {
        console.error("Error fetching availability:", error);
        this.unavailableDates = [];
      }
    },
    closeCalendarModal() {
      this.showCalendarModal = false;
      this.selectedRoom = null;
      this.unavailableDates = [];
    },
  },
};
</script>

<style scoped>
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.6);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 999;
}

.modal-content {
  background: #ffffff;
  padding: 25px;
  width: 520px;
  max-width: 95%;
  border-radius: 14px;
  box-shadow: 0 6px 24px rgba(0, 0, 0, 0.25);
  animation: fadeIn 0.3s ease-in-out;
}

.modal-title {
  font-size: 22px;
  margin-bottom: 20px;
  text-align: center;
  font-weight: 600;
  color: #2c3e50;
}

.room-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.room-card {
  padding: 15px;
  border-radius: 10px;
  border: 1px solid #e0e0e0;
  background: #f9f9f9;
}

.room-header {
  display: flex;
  justify-content: space-between;
  margin-bottom: 8px;
}

.room-no {
  font-weight: 600;
  color: #34495e;
}

.availability {
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 500;
}

.available {
  background-color: #2ecc71;
  color: white;
}

.booked {
  background-color: #e74c3c;
  color: white;
}

.room-info p {
  margin: 4px 0;
  color: #555;
}

.room-actions {
  margin-top: 10px;
  text-align: right;
}

.availability-btn {
  background: #27ae60;
  color: #fff;
  border: none;
  padding: 8px 14px;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 500;
  font-size: 14px;
}

.availability-btn:hover {
  background-color: #1e8449;
}

.no-data {
  text-align: center;
  color: #888;
  font-size: 15px;
  margin: 20px 0;
}

.close-btn {
  margin-top: 25px;
  background: #3498db;
  color: white;
  padding: 10px 18px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  width: 100%;
  font-size: 16px;
  font-weight: 600;
}

.close-btn:hover {
  background-color: #2980b9;
}

@keyframes fadeIn {
  from {
    transform: scale(0.95);
    opacity: 0;
  }
  to {
    transform: scale(1);
    opacity: 1;
  }
}
</style>
