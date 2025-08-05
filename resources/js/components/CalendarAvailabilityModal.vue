<template>
  <div class="calendar-modal-overlay" @click.self="close">
    <div class="calendar-modal-content">
      <h3 class="calendar-title">
        📅 Availability for Room #{{ room.room_no }}
      </h3>
      <div class="calendar-grid">
        <div
          v-for="(month, index) in nextFourMonths"
          :key="index"
          class="month-block"
        >
          <h4 class="month-name">{{ month.name }}</h4>
          <div class="dates-grid">
            <div
              v-for="day in month.days"
              :key="day.date"
              class="day-box"
              :class="{
                available: day.available,
                unavailable: !day.available,
              }"
            >
              {{ day.day }}
            </div>
          </div>
        </div>
      </div>

      <button class="close-btn" @click="close">Close</button>
    </div>
  </div>
</template>

<script>
export default {
  name: "CalendarAvailabilityModal",

  props: {
    show: {
      type: Boolean,
      required: true,
    },
    room: {
      type: Object,
      required: true,
    },
    unavailableDates: {
      type: Array,
      default: () => [],
    },
  },

  emits: ["close"],

  computed: {
    nextFourMonths() {
      const today = new Date();
      const result = [];

      for (let i = 0; i < 4; i++) {
        const firstDay = new Date(today.getFullYear(), today.getMonth() + i, 1);
        const daysInMonth = new Date(
          firstDay.getFullYear(),
          firstDay.getMonth() + 1,
          0
        ).getDate();

        const monthName = firstDay.toLocaleString("default", {
          month: "long",
          year: "numeric",
        });

        const days = [];

        for (let d = 1; d <= daysInMonth; d++) {
          const date = new Date(firstDay.getFullYear(), firstDay.getMonth(), d);

          // Use local YYYY-MM-DD (not UTC)
          const formatted = `${date.getFullYear()}-${String(
            date.getMonth() + 1
          ).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;

          const isUnavailable =
            Array.isArray(this.unavailableDates) &&
            this.unavailableDates.includes(formatted);

          days.push({
            day: d,
            date: formatted,
            available: !isUnavailable,
          });
        }

        result.push({
          name: monthName,
          days,
        });
      }

      return result;
    },
  },

  methods: {
    close() {
      this.$emit("close");
    },
  },
};
</script>


<style scoped>
.calendar-modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(20, 20, 20, 0.7);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.calendar-modal-content {
  background: #fff;
  padding: 24px;
  border-radius: 12px;
  width: 90%;
  max-width: 800px;
  max-height: 90vh;
  overflow-y: auto;
  margin-left: 158px;
}

.calendar-title {
  font-size: 20px;
  margin-bottom: 18px;
  text-align: center;
  color: #2c3e50;
}

.calendar-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 20px;
  justify-content: space-between;
}

.month-block {
  width: 45%;
}

.month-name {
  font-weight: 600;
  margin-bottom: 10px;
  color: #34495e;
}

.dates-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.day-box {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 500;
}

.available {
  background-color: #2ecc71;
  color: #fff;
}

.unavailable {
  background-color: #e74c3c;
  color: #fff;
}

.close-btn {
  margin-top: 20px;
  background: #3498db;
  color: white;
  padding: 10px 18px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 15px;
  width: 100%;
}
</style>
