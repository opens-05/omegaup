<template>
  <span
    class="streak-indicator d-inline-flex align-items-center px-2 py-1"
    :title="tooltipText"
    :aria-label="tooltipText"
    data-streak-indicator
  >
    <span class="streak-emoji mr-1" aria-hidden="true">{{ streakEmoji }}</span>
    <span class="streak-count">{{ normalizedStreak }}</span>
  </span>
</template>

<script lang="ts">
import { defineComponent } from 'vue';
import T from '../../lang';
import * as ui from '../../ui';

export default defineComponent({
  name: 'StreakIndicator',
  props: {
    currentStreak: {
      type: Number,
      default: 0,
    },
  },
  computed: {
    normalizedStreak(): number {
      if (!Number.isFinite(this.currentStreak)) {
        return 0;
      }
      return Math.max(0, Math.floor(this.currentStreak));
    },
    streakEmoji(): string {
      const days = this.normalizedStreak;
      if (days === 0) return '❄️';
      if (days <= 6) return '🌱';
      if (days <= 14) return '✨';
      if (days <= 29) return '⚡';
      return '🔥';
    },
    tooltipText(): string {
      if (this.normalizedStreak === 1) {
        return T.navbarStreakTooltipSingular;
      }
      return ui.formatString(T.navbarStreakTooltipPlural, {
        days: this.normalizedStreak,
      });
    },
  },
});
</script>

<style lang="scss" scoped>
.streak-indicator {
  font-weight: 600;
  line-height: 1;
  white-space: nowrap;
  cursor: default;
  user-select: none;
  color: inherit;
}
</style>
