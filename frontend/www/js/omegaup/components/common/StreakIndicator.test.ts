import { shallowMount } from '@vue/test-utils';
import T from '../../lang';
import * as ui from '../../ui';
import StreakIndicator from './StreakIndicator.vue';

describe('StreakIndicator.vue', () => {
  it.each([
    [0, '❄️'],
    [1, '🌱'],
    [3, '🌱'],
    [6, '🌱'],
    [7, '✨'],
    [10, '✨'],
    [14, '✨'],
    [15, '⚡'],
    [20, '⚡'],
    [29, '⚡'],
    [30, '🔥'],
    [45, '🔥'],
  ])('renders %i days with emoji %s', (days, expectedEmoji) => {
    const wrapper = shallowMount(StreakIndicator, {
      propsData: { currentStreak: days },
    });

    const root = wrapper.find('[data-streak-indicator]');
    const emoji = wrapper.find('.streak-emoji');
    const count = wrapper.find('.streak-count');

    expect(emoji.text()).toBe(expectedEmoji);
    expect(emoji.attributes('aria-hidden')).toBe('true');
    expect(count.text()).toBe(String(days));

    const expectedTooltip =
      days === 1
        ? T.navbarStreakTooltipSingular
        : ui.formatString(T.navbarStreakTooltipPlural, { days });
    expect(root.attributes('title')).toBe(expectedTooltip);
    expect(root.attributes('aria-label')).toBe(expectedTooltip);
  });

  it('defaults to 0 for omitted, negative, or non-finite values', () => {
    for (const propsData of [
      {},
      { currentStreak: -5 },
      { currentStreak: Number.NaN },
    ]) {
      const wrapper = shallowMount(StreakIndicator, { propsData });
      expect(wrapper.find('.streak-emoji').text()).toBe('❄️');
      expect(wrapper.find('.streak-count').text()).toBe('0');
      expect(wrapper.find('[data-streak-indicator]').attributes('title')).toBe(
        ui.formatString(T.navbarStreakTooltipPlural, { days: 0 }),
      );
    }
  });
});
