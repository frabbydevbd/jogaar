<script setup>
defineProps({
  problem: { type: Object, required: true },
  // Optional trailing note shown above the title — e.g. Problem Pulse's
  // "12 validations this week" / "3 builders this week" — kept generic
  // (plain string, caller formats it) so this stays the one Problem card
  // instead of a Pulse-specific duplicate.
  badge: { type: String, default: null },
})
</script>

<template>
  <NuxtLink
    :to="$localePath(`/problems/${problem.slug}`)"
    class="block rounded-[20px] border border-[#E7E6F0] bg-white p-[26px] transition-transform duration-200 hover:-translate-y-1.5 hover:border-[#D9D7E6] hover:shadow-[0_28px_52px_-28px_rgba(19,78,108,0.22)] focus:outline-none focus:ring-2 focus:ring-secondary"
  >
    <span v-if="badge" class="mb-2 inline-flex w-fit rounded-full bg-primary/15 px-2.5 py-[3px] text-[11px] font-bold tracking-wide text-secondary uppercase">{{ badge }}</span>
    <h3 class="text-base leading-snug font-bold text-secondary">{{ problem.title }}</h3>
    <p v-if="problem.description" class="mt-2 line-clamp-2 text-[13px] leading-relaxed text-[#6B697A]">{{ problem.description }}</p>
    <div class="mt-3.5 flex flex-wrap gap-2 text-xs">
      <span v-if="problem.category" class="inline-flex w-fit rounded-full bg-secondary/8 px-3 py-[5px] text-[11.5px] font-bold tracking-wide text-secondary">{{ $ln(problem.category) }}</span>
      <span v-if="problem.industry" class="inline-flex w-fit rounded-full bg-secondary/8 px-3 py-[5px] text-[11.5px] font-bold tracking-wide text-secondary">{{ $ln(problem.industry) }}</span>
      <span v-if="problem.location" class="inline-flex w-fit rounded-full bg-secondary/8 px-3 py-[5px] text-[11.5px] font-bold tracking-wide text-secondary">{{ $ln(problem.location) }}</span>
    </div>
  </NuxtLink>
</template>
