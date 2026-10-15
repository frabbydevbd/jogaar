<script setup>
defineProps({
  variant: {
    type: String,
    default: "primary",
    validator: (v) => ["primary", "dark", "outline"].includes(v),
  },
  size: {
    type: String,
    default: "sm",
    validator: (v) => ["sm", "lg"].includes(v),
  },
  to: {
    type: [String, Object],
    default: null,
  },
  href: {
    type: String,
    default: null,
  },
  type: {
    type: String,
    default: "button",
  },
});
</script>

<template>
  <!-- NuxtLink -->
  <NuxtLink
    v-if="to"
    :to="to"
    class="inline-flex items-center justify-center gap-2 rounded-full p-1 transition-transform hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
    :class="[
      variant === 'primary'
        ? 'bg-gradient-to-br from-[#A6E3EC] to-primary'
        : variant === 'dark'
          ? 'bg-secondary'
          : 'border border-[#E7E6F0] bg-white',
      size === 'lg' ? 'pl-6' : 'pl-5',
    ]"
  >
    <span
      class="whitespace-nowrap font-semibold leading-none"
      :class="[
        variant === 'outline' ? 'text-secondary' : 'text-white',
        size === 'lg' ? 'px-0 py-3 text-[15.5px]' : 'px-0 py-2 text-sm',
      ]"
    >
      <slot />
    </span>

    <span
      class="flex shrink-0 items-center justify-center rounded-full"
      :class="[
        variant === 'outline'
          ? 'bg-secondary text-white'
          : 'bg-white text-secondary',
        size === 'lg' ? 'h-11 w-11' : 'h-8 w-8',
      ]"
    >
      <svg
        :width="size === 'lg' ? 15 : 14"
        :height="size === 'lg' ? 15 : 14"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2.6"
        stroke-linecap="round"
        stroke-linejoin="round"
        class="-translate-x-px translate-y-px"
      >
        <line x1="7" y1="17" x2="17" y2="7" />
        <polyline points="7 7 17 7 17 17" />
      </svg>
    </span>
  </NuxtLink>

  <!-- Anchor -->
  <a
    v-else-if="href"
    :href="href"
    class="inline-flex items-center justify-center gap-2 rounded-full p-1 transition-transform hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
    :class="[
      variant === 'primary'
        ? 'bg-gradient-to-br from-[#A6E3EC] to-primary'
        : variant === 'dark'
          ? 'bg-secondary'
          : 'border border-[#E7E6F0] bg-white',
      size === 'lg' ? 'pl-6' : 'pl-5',
    ]"
  >
    <span
      class="whitespace-nowrap font-semibold leading-none"
      :class="[
        variant === 'outline' ? 'text-secondary' : 'text-white',
        size === 'lg' ? 'px-0 py-3 text-[15.5px]' : 'px-0 py-2 text-sm',
      ]"
    >
      <slot />
    </span>

    <span
      class="flex shrink-0 items-center justify-center rounded-full"
      :class="[
        variant === 'outline'
          ? 'bg-secondary text-white'
          : 'bg-white text-secondary',
        size === 'lg' ? 'h-11 w-11' : 'h-8 w-8',
      ]"
    >
      <svg
        :width="size === 'lg' ? 15 : 14"
        :height="size === 'lg' ? 15 : 14"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2.6"
        stroke-linecap="round"
        stroke-linejoin="round"
        class="-translate-x-px translate-y-px"
      >
        <line x1="7" y1="17" x2="17" y2="7" />
        <polyline points="7 7 17 7 17 17" />
      </svg>
    </span>
  </a>

  <!-- Button -->
  <button
    v-else
    :type="type"
    class="inline-flex items-center justify-center gap-2 rounded-full p-1 transition-transform hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
    :class="[
      variant === 'primary'
        ? 'bg-gradient-to-br from-[#A6E3EC] to-primary'
        : variant === 'dark'
          ? 'bg-secondary'
          : 'border border-[#E7E6F0] bg-white',
      size === 'lg' ? 'pl-6' : 'pl-5',
    ]"
  >
    <span
      class="whitespace-nowrap font-semibold leading-none"
      :class="[
        variant === 'outline' ? 'text-secondary' : 'text-white',
        size === 'lg' ? 'px-0 py-3 text-[15.5px]' : 'px-0 py-2 text-sm',
      ]"
    >
      <slot />
    </span>

    <span
      class="flex shrink-0 items-center justify-center rounded-full"
      :class="[
        variant === 'outline'
          ? 'bg-secondary text-white'
          : 'bg-white text-secondary',
        size === 'lg' ? 'h-11 w-11' : 'h-8 w-8',
      ]"
    >
      <svg
        :width="size === 'lg' ? 15 : 14"
        :height="size === 'lg' ? 15 : 14"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2.6"
        stroke-linecap="round"
        stroke-linejoin="round"
        class="-translate-x-px translate-y-px"
      >
        <line x1="7" y1="17" x2="17" y2="7" />
        <polyline points="7 7 17 7 17 17" />
      </svg>
    </span>
  </button>
</template>
