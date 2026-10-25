<script setup>
/**
 * The ranked row-list treatment from the homepage's "Latest Problems"
 * section (Design canvas "Jogaar Homepage Redesign", Main.dc.html
 * `.prow`) — shared with the full /problems listing so both use the
 * same list style, not two different layouts for the same data.
 *
 * Two distinct layouts below, not one stretched to fit both: below `lg`
 * this is the mockup's own mobile `.prow` card (bordered box, rank +
 * single category badge on top, title below, industry/location as a
 * plain muted line — not three stacked badges, which an earlier version
 * of this component did and which a real report called out as cluttered
 * next to the mockup's cleaner mobile card). At `lg`+ it's the single-row
 * list treatment, unchanged.
 */
defineProps({
  problem: { type: Object, required: true },
  rank: { type: Number, required: true },
})
</script>

<template>
  <NuxtLink :to="$localePath(`/problems/${problem.slug}`)" class="block">
    <!-- Mobile/tablet card -->
    <div class="rounded-2xl border border-[#E7E6F0] bg-white p-4 transition hover:border-[#D9D7E6] lg:hidden">
      <div class="flex items-start justify-between gap-3">
        <span class="text-sm font-extrabold text-[#C4C2D2]">{{ String(rank).padStart(2, '0') }}</span>
        <span v-if="problem.category" class="inline-flex shrink-0 rounded-lg bg-secondary/72 px-2.5 py-1.25 text-[11.5px] font-bold tracking-wide text-white uppercase">{{ $ln(problem.category) }}</span>
      </div>
      <p class="mt-2 text-[15px] leading-snug font-bold text-secondary">{{ problem.title }}</p>
      <p v-if="problem.industry || problem.location" class="mt-1.5 text-[13px] text-[#9B99A8]">
        <template v-if="problem.industry">{{ $ln(problem.industry) }}</template>
        <template v-if="problem.industry && problem.location"> &middot; </template>
        <template v-if="problem.location">{{ $ln(problem.location) }}</template>
      </p>
    </div>

    <!-- Desktop single row -->
    <div class="hidden items-center gap-4.5 rounded-[14px] border border-transparent px-5 py-4 transition hover:border-[#E7E6F0] hover:bg-white lg:flex">
      <span class="w-7 shrink-0 text-sm font-extrabold text-[#C4C2D2]">{{ String(rank).padStart(2, '0') }}</span>
      <span class="min-w-0 flex-1 text-[15px] font-semibold text-secondary">{{ problem.title }}</span>
      <div class="ml-auto flex shrink-0 items-center gap-2">
        <span v-if="problem.industry" class="inline-flex rounded-lg bg-secondary/8 px-2.5 py-1.25 text-[11.5px] font-bold tracking-wide text-secondary uppercase">{{ $ln(problem.industry) }}</span>
        <span v-if="problem.location" class="inline-flex rounded-lg bg-secondary/8 px-2.5 py-1.25 text-[11.5px] font-bold tracking-wide text-secondary uppercase">{{ $ln(problem.location) }}</span>
        <span v-if="problem.category" class="inline-flex rounded-lg bg-secondary/72 px-2.5 py-1.25 text-[11.5px] font-bold tracking-wide text-white uppercase">{{ $ln(problem.category) }}</span>
      </div>
    </div>
  </NuxtLink>
</template>
